@extends('layouts.app')
@section('title', 'Learn')
@section('content')

<div class="card">
  <h1>Learn: ഇപ്പോൾ app-ന്റെ ഉള്ളിലെ live state</h1>
  <p class="hint">ഈ page-ലെ data എല്ലാം live ആണ്, hard-coded അല്ല. <code>app/Http/Controllers/Web/LearnController.php</code> വായിക്കുക.</p>
</div>

<div class="card">
  <h2>1. Service Container bindings</h2>
  <table>
    <thead><tr><th>Interface (ചോദിക്കുന്നത്)</th><th>കിട്ടുന്ന class</th><th>Type</th></tr></thead>
    <tbody>
    @foreach ($bindings as $b)
      <tr><td><code>{{ class_basename($b['abstract']) }}</code></td><td><code>{{ $b['concrete'] }}</code></td><td>{{ $b['shared'] ? 'singleton' : 'bind (പുതിയ object ഓരോ തവണയും)' }}</td></tr>
    @endforeach
    </tbody>
  </table>
  <p class="hint"><code>.env</code>-ൽ <code>PAYMENT_DRIVER=stripe</code> ആക്കി <code>php artisan config:clear</code> ചെയ്ത് reload ചെയ്യുക. Class മാറും, code മാറ്റാതെ തന്നെ. (Stripe stub ആയതിനാൽ order fail ആകും, അത് പ്രതീക്ഷിച്ചതാണ്.)</p>
</div>

<div class="card">
  <h2>4. Events and their listeners (auto-discovered)</h2>
  @foreach ($listeners as $event => $handlers)
    <p><code>{{ $event }}</code></p>
    <ul>@foreach ($handlers as $h) <li><code>{{ $h }}</code></li> @endforeach</ul>
  @endforeach
</div>

<div class="card">
  <h2>5. Queue: <code>jobs</code> table ({{ $jobs->count() }} waiting)</h2>
  @if ($jobs->isEmpty())
    <p class="muted">Queue empty. Order ഇട്ടിട്ട് ഈ page reload ചെയ്യുക. Worker ഓടുന്നില്ലെങ്കിൽ jobs ഇവിടെ കാത്തിരിക്കും.</p>
  @else
    <table>
      <thead><tr><th>ID</th><th>Job</th><th>Queue</th><th>Attempts</th></tr></thead>
      <tbody>@foreach ($jobs as $j)<tr><td>{{ $j['id'] }}</td><td><code>{{ $j['name'] }}</code></td><td>{{ $j['queue'] }}</td><td>{{ $j['attempts'] }}</td></tr>@endforeach</tbody>
    </table>
  @endif
  <p class="hint">
    Terminal-ൽ <code>php artisan queue:work</code> ഓടിക്കുക, പിന്നെ reload ചെയ്യുക. Jobs ഇല്ലാതാകും.
    Email <code>storage/logs/laravel.log</code>-ൽ കാണാം.
  </p>

  <h2 style="margin-top:18px">Failed jobs ({{ $failed->count() }})</h2>
  @if ($failed->isEmpty())
    <p class="muted">ഒന്നുമില്ല. Fail ചെയ്യിക്കാൻ dd() Lab-ലെ experiment 7 ചെയ്യുക.</p>
  @else
    <table>
      <thead><tr><th>ID</th><th>Job</th><th>Error</th><th>When</th></tr></thead>
      <tbody>@foreach ($failed as $f)<tr><td>{{ $f['id'] }}</td><td><code>{{ $f['name'] }}</code></td><td><pre>{{ $f['error'] }}</pre></td><td class="muted">{{ $f['failed_at'] }}</td></tr>@endforeach</tbody>
    </table>
    <p class="hint">Retry: <code>php artisan queue:retry all</code></p>
  @endif
</div>

<div class="card">
  <h2>dd() Lab: എവിടെ dd() ഇടണം, എന്ത് കാണും</h2>
  <p class="hint">
    ഓരോ experiment-ഉം: code ചേർക്കുക, page-ൽ action ചെയ്യുക, output കാണുക, <b>പിന്നെ dd() മാറ്റുക</b>.
    <code>dd()</code> = dump ചെയ്ത് അവിടെ നിർത്തും. <code>dump()</code> = dump ചെയ്യും, പക്ഷേ തുടർന്ന് ഓടും.
  </p>

  <table>
    <thead><tr><th>#</th><th>File, എവിടെ</th><th>ഇടേണ്ടത്</th><th>എന്ത് പഠിക്കും</th></tr></thead>
    <tbody>
      <tr>
        <td>1</td>
        <td><code>Web/ShopController.php</code><br>placeOrder(), <code>$items</code> ഉണ്ടാക്കിയതിന് ശേഷം</td>
        <td><pre>dd($request->all(), $items);</pre></td>
        <td>Form അയക്കുന്ന raw data എങ്ങനെയാണ്, Service-ന് വേണ്ട shape-ലേക്ക് എങ്ങനെ മാറുന്നു.</td>
      </tr>
      <tr>
        <td>2</td>
        <td>അതേ സ്ഥലം</td>
        <td><pre>dd(
  app(\App\Contracts\PaymentGateway::class),
  app(\App\Contracts\PaymentGateway::class)
    === app(\App\Contracts\PaymentGateway::class)
);</pre></td>
        <td><b>Container.</b> <code>true</code> കിട്ടും (singleton). <code>AppServiceProvider</code>-ൽ <code>singleton</code> എന്നത് <code>bind</code> ആക്കിയാൽ <code>false</code> ആകും.</td>
      </tr>
      <tr>
        <td>3</td>
        <td><code>Services/OrderService.php</code><br><code>$this->payments->charge(...)</code>-ന് തൊട്ടുമുമ്പ്</td>
        <td><pre>dd($lines, $total, $this->payments);</pre></td>
        <td>Price DB-യിൽ നിന്നാണ് (client-ൽ നിന്നല്ല). Total cents-ലാണ്. Inject ചെയ്ത gateway ഏതാണ്.</td>
      </tr>
      <tr>
        <td>4</td>
        <td>OrderService, <code>lockForUpdate()</code> query</td>
        <td><pre>dd(Product::whereIn('id', [1,2])
  ->lockForUpdate()->toRawSql());</pre></td>
        <td>Eloquent ഉണ്ടാക്കുന്ന SQL. (SQLite <code>FOR UPDATE</code> ഇടില്ല. MySQL-ൽ മാറ്റി നോക്കുക.)</td>
      </tr>
      <tr>
        <td>5</td>
        <td><code>Listeners/QueueOrderConfirmation.php</code><br>handle() ആദ്യ വരി</td>
        <td><pre>dd($event->order->id, \DB::transactionLevel());</pre></td>
        <td><b>Events.</b> transactionLevel <code>0</code> ആണ്, commit കഴിഞ്ഞു എന്നർത്ഥം. dd() കഴിഞ്ഞ് Orders page നോക്കുക: order save ആയിട്ടുണ്ട്. Event-ൽ നിന്ന് <code>ShouldDispatchAfterCommit</code> മാറ്റിയിട്ട് വീണ്ടും നോക്കുക: level <code>1</code> ആകും.</td>
      </tr>
      <tr>
        <td>6</td>
        <td><code>Jobs/SendOrderConfirmation.php</code><br>handle() ആദ്യ വരി</td>
        <td><pre>dd('job running', $this->order->id);</pre></td>
        <td><b>Queue, ഏറ്റവും പ്രധാന പാഠം.</b> Browser-ൽ ഒന്നും കാണില്ല! Job web request-ൽ ഓടുന്നില്ല. Output <code>queue:work</code> ഓടുന്ന terminal-ലാണ് വരുന്നത്.</td>
      </tr>
      <tr>
        <td>7</td>
        <td>അതേ job, handle()</td>
        <td><pre>throw new \Exception('boom');</pre></td>
        <td><b>Retry.</b> Worker 3 തവണ ശ്രമിക്കും (<code>$tries</code>), ഇടയിൽ 10s, 60s കാത്തിരിക്കും (<code>$backoff</code>). പിന്നെ ഈ page-ലെ Failed jobs-ൽ വരും. <code>failed()</code> log എഴുതും.</td>
      </tr>
      <tr>
        <td>8</td>
        <td><code>Policies/OrderPolicy.php</code><br>view() ആദ്യ വരി</td>
        <td><pre>dd($user->id, $order->user_id);</pre></td>
        <td><b>Policy.</b> Customer ആയി order തുറക്കുക: dd കാണും. Admin ആയി തുറക്കുക: dd കാണില്ല! കാരണം <code>before()</code> true തന്നു, view() വിളിക്കപ്പെട്ടതേയില്ല.</td>
      </tr>
      <tr>
        <td>9</td>
        <td><code>Http/Resources/OrderResource.php</code><br>toArray() ആദ്യ വരി</td>
        <td><pre>dd(parent::toArray($request));</pre></td>
        <td><b>API Resource.</b> Raw model data (cents, എല്ലാ columns) vs നമ്മൾ return ചെയ്യുന്ന clean shape. API-യിലൂടെ മാത്രം: <code>GET /api/orders/1</code></td>
      </tr>
      <tr>
        <td>10</td>
        <td><code>Repositories/EloquentOrderRepository.php</code></td>
        <td><code>with('items.product')</code> മാറ്റുക</td>
        <td><b>N+1.</b> Orders page crash ആകും: <code>LazyLoadingViolationException</code>. Production-ൽ ഇത് crash അല്ല, നൂറുകണക്കിന് queries ആയിരിക്കും.</td>
      </tr>
    </tbody>
  </table>
  <p class="hint">
    dd() കൊണ്ട് മതിയാകാതെ വരുമ്പോൾ: <code>composer require barryvdh/laravel-debugbar --dev</code> (ഓരോ page-ലും queries, timeline)
    അല്ലെങ്കിൽ <code>laravel/telescope</code> (requests, jobs, events, mails എല്ലാം ഒരു dashboard-ൽ). Xdebug breakpoints ആണ് അടുത്ത level.
  </p>
</div>
@endsection
