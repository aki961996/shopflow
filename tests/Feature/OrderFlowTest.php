<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Events\OrderPlaced;
use App\Jobs\SendOrderConfirmation;
use App\Listeners\NotifyLowStock;
use App\Listeners\QueueOrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Mail\OrderConfirmed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private FakeGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        // Concept 1 in tests: container-ലെ binding Fake ആക്കി മാറ്റുന്നു
        $this->gateway = new FakeGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    public function test_customer_can_place_order_and_price_comes_from_db(): void
    {
        Event::fake([OrderPlaced::class]);
        $product = Product::factory()->create(['price' => 2500, 'stock' => 10]);
        Sanctum::actingAs($user = User::factory()->create());

        $res = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 2, 'price' => 1]], // fake price ignored
            'payment_token' => 'tok_ok',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.total', '50.00')
            ->assertJsonMissingPath('data.transaction_id'); // customer-ന് കാണിക്കില്ല

        $this->assertSame([5000], $this->gateway->charges);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total' => 5000, 'status' => 'paid']);
        Event::assertDispatched(OrderPlaced::class);
    }

    public function test_listeners_are_wired_to_order_placed(): void
    {
        Event::fake();
        Event::assertListening(OrderPlaced::class, QueueOrderConfirmation::class);
        Event::assertListening(OrderPlaced::class, NotifyLowStock::class);
    }

    public function test_confirmation_job_is_queued(): void
    {
        Queue::fake();
        $product = Product::factory()->create(['stock' => 10]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payment_token' => 'tok_ok',
        ])->assertCreated();

        Queue::assertPushed(SendOrderConfirmation::class);
    }

    public function test_full_flow_runs_job_and_sends_email(): void
    {
        // Queue sync ആണ് (phpunit.xml), അതുകൊണ്ട് event -> listener -> job -> mail എല്ലാം ശരിക്കും ഓടും
        Mail::fake();
        $product = Product::factory()->create(['stock' => 10]);
        Sanctum::actingAs($user = User::factory()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payment_token' => 'tok_ok',
        ])->assertCreated();

        Mail::assertSent(OrderConfirmed::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_failed_payment_rolls_back_everything(): void
    {
        Event::fake([OrderPlaced::class]);
        $product = Product::factory()->create(['stock' => 10]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payment_token' => 'tok_fail',
        ])->assertStatus(402);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock);
        Event::assertNotDispatched(OrderPlaced::class);
    }

    public function test_cannot_order_more_than_stock(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 2]],
            'payment_token' => 'tok_ok',
        ])->assertStatus(422);

        $this->assertSame([], $this->gateway->charges);
    }

    public function test_user_cannot_view_someone_elses_order(): void
    {
        $order = Order::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/orders/{$order->id}")->assertForbidden();
    }

    public function test_admin_can_view_any_order_and_sees_transaction_id(): void
    {
        $order = Order::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Sanctum::actingAs($admin);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.transaction_id', 'txn_test');
    }

    public function test_index_only_lists_own_orders(): void
    {
        $user = User::factory()->create();
        Order::factory()->count(2)->create(['user_id' => $user->id]);
        Order::factory()->count(3)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_cancel_restores_stock_and_cannot_cancel_twice(): void
    {
        Event::fake([OrderPlaced::class]);
        $product = Product::factory()->create(['stock' => 10]);
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'qty' => 3]],
            'payment_token' => 'tok_ok',
        ])->json('data.id');

        $this->postJson("/api/orders/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(10, $product->fresh()->stock);

        $this->postJson("/api/orders/{$id}/cancel")->assertForbidden();
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
    }
}
