<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Repositories\EloquentOrderRepository;
use App\Repositories\OrderRepository;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\StripeGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Concept 1: Service Container bindings. Interface -> Implementation.
     */
    public function register(): void
    {
        // bind: ഓരോ തവണ ചോദിക്കുമ്പോഴും പുതിയ object
        $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);

        // singleton: app മുഴുവൻ ഒരേ object. Config-ൽ നിന്ന് driver തീരുമാനിക്കുന്നു.
        $this->app->singleton(PaymentGateway::class, function () {
            return match (config('services.payment.driver')) {
                'stripe' => new StripeGateway(config('services.stripe.secret')),
                default => new FakeGateway,
            };
        });
    }

    public function boot(): void
    {
        // Local-ൽ lazy loading ഉണ്ടായാൽ exception. N+1 bugs ഉടനെ പിടികിട്ടും.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
