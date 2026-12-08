<?php

namespace App\Http\Middleware;

use App\Contracts\PaymentGateway;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Support\FlowTrace;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitting;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Http\Request;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Learning middleware. Framework hooks ഉപയോഗിച്ച് flow നിരീക്ഷിക്കുന്നു:
 *  - app()->afterResolving(): Container ഏത് class ഉണ്ടാക്കി
 *  - DB::listen(): ഓരോ SQL query
 *  - Event::listen('*'): ഓരോ event (transaction, നമ്മുടെ events, JobQueued)
 * ഇത് തന്നെ ഒരു പാഠമാണ്: Laravel-ന്റെ ഉള്ളിൽ എല്ലാം events ആണ്.
 */
class TraceFlow
{
    public function handle(Request $request, Closure $next): Response
    {
        $trace = new FlowTrace;
        app()->instance(FlowTrace::class, $trace);

        $trace->add('http', "{$request->method()} /{$request->path()}", 'Request middleware വഴി controller-ലേക്ക്');

        foreach ([OrderService::class, OrderRepository::class, PaymentGateway::class] as $abstract) {
            app()->afterResolving($abstract, function ($object) use ($trace, $abstract) {
                $trace->add('container', 'Resolved '.class_basename($abstract), class_basename($abstract).' ചോദിച്ചു, Container കൊടുത്തത്: '.get_class($object));
            });
        }

        DB::listen(function (QueryExecuted $q) use ($trace) {
            if (Str::contains($q->sql, ['"sessions"', '"cache', 'personal_access_tokens'])) {
                return; // framework noise ഒഴിവാക്കുന്നു
            }
            $trace->add('sql', 'SQL ('.$q->time.' ms)', Str::limit($q->toRawSql(), 260));
        });

        $this->traceAppEventsFirst($trace);

        Event::listen('*', function (string $name, array $payload) use ($trace) {
            $event = $payload[0] ?? null;

            match (true) {
                $event instanceof TransactionBeginning => $trace->add('tx', 'DB::transaction BEGIN'),
                // TransactionCommitted അല്ല: അത് after-commit callbacks-ന് (നമ്മുടെ event) ശേഷമാണ് fire ആകുന്നത്.
                // Committing ആണ് pdo->commit()-ന് തൊട്ടുമുമ്പ് വരുന്നത്. (ManagesTransactions::commit() വായിക്കുക)
                $event instanceof TransactionCommitting => $trace->add('tx', 'COMMIT', 'ഇപ്പോൾ data DB-യിൽ സ്ഥിരമാകുന്നു'),
                $event instanceof TransactionRolledBack => $trace->add('tx', 'ROLLBACK', 'Exception വന്നു, transaction-ലെ എല്ലാ മാറ്റങ്ങളും പഴയതുപോലെ'),
                $event instanceof JobQueued => $trace->add('queue', 'Job pushed: '.$this->jobName($event->job), "connection: {$event->connectionName}. php artisan queue:work ഓടിക്കുമ്പോൾ ഇത് run ആകും"),
                default => null,
            };
        });

        $response = $next($request);

        $trace->add('http', 'Response '.$response->getStatusCode());
        session()->flash('flow_trace', $trace->steps());

        return $response;
    }

    /**
     * Wildcard ('*') listeners Laravel ഓടിക്കുന്നത് സാധാരണ listeners-ന് ശേഷമാണ്. അങ്ങനെയെങ്കിൽ
     * "Event dispatched" അതിന്റെ listeners ചെയ്ത കാര്യങ്ങൾക്ക് ശേഷം കാണിക്കും, അത് തെറ്റിദ്ധരിപ്പിക്കും.
     * അതുകൊണ്ട് ഓരോ App event-നും tracer-നെ ആദ്യ listener ആക്കുന്നു: forget, tracer ചേർക്കുക, originals വീണ്ടും ചേർക്കുക.
     * Learning tool മാത്രം. Octane പോലുള്ള long-lived process-ൽ ഇങ്ങനെ ചെയ്യരുത്.
     */
    private function traceAppEventsFirst(FlowTrace $trace): void
    {
        foreach (Event::getRawListeners() as $name => $listeners) {
            if (! str_starts_with($name, 'App\\Events\\')) {
                continue;
            }

            $names = $this->listenerNames($name);
            Event::forget($name);
            Event::listen($name, fn () => $trace->add('event', 'Event dispatched: '.class_basename($name), 'Listeners (ഈ ക്രമത്തിൽ ഓടും): '.implode(', ', $names)));
            foreach ($listeners as $listener) {
                Event::listen($name, $listener);
            }
        }
    }

    private function jobName(mixed $job): string
    {
        if ($job instanceof CallQueuedListener) {
            return class_basename($job->class).' (queued listener)';
        }

        return is_object($job) ? class_basename($job) : (string) $job;
    }

    private function listenerNames(string $event): array
    {
        $names = [];
        foreach (Event::getRawListeners()[$event] ?? [] as $listener) {
            $names[] = is_string($listener) ? class_basename(Str::before($listener, '@')) : 'closure';
        }

        return $names ?: ['(none)'];
    }
}
