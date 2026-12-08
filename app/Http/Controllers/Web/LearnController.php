<?php

namespace App\Http\Controllers\Web;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

class LearnController extends Controller
{
    public function index()
    {
        $bindings = [];
        foreach ([PaymentGateway::class, OrderRepository::class] as $abstract) {
            $bindings[] = [
                'abstract' => $abstract,
                'concrete' => get_class(app($abstract)),
                'shared' => app()->isShared($abstract),
            ];
        }

        $listeners = [];
        foreach (Event::getRawListeners() as $event => $handlers) {
            if (str_starts_with($event, 'App\\')) {
                $listeners[$event] = array_map(fn ($h) => is_string($h) ? $h : 'closure', $handlers);
            }
        }

        $jobs = DB::table('jobs')->latest('id')->limit(20)->get()->map(fn ($j) => [
            'id' => $j->id,
            'queue' => $j->queue,
            'name' => json_decode($j->payload, true)['displayName'] ?? '?',
            'attempts' => $j->attempts,
        ]);

        $failed = DB::table('failed_jobs')->latest('id')->limit(10)->get()->map(fn ($j) => [
            'id' => $j->id,
            'name' => json_decode($j->payload, true)['displayName'] ?? '?',
            'error' => strtok($j->exception, "\n"),
            'failed_at' => $j->failed_at,
        ]);

        return view('learn.index', compact('bindings', 'listeners', 'jobs', 'failed'));
    }
}
