<?php

namespace Tests\Feature;

use App\Events\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class WebFlowTest extends TestCase
{
    // DatabaseMigrations (RefreshDatabase അല്ല): test-നെ transaction-ൽ പൊതിയുന്നില്ല,
    // അതുകൊണ്ട് COMMIT / after-commit behaviour real app പോലെ തന്നെ.
    use DatabaseMigrations;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/shop')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('customer@example.com');
    }

    public function test_login_with_seeded_password(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/shop');
        $this->assertAuthenticatedAs($user);
    }

    public function test_place_order_from_web_shows_flow_trace(): void
    {
        config(['queue.default' => 'database']); // real app പോലെ; sync queue JobQueued fire ചെയ്യില്ല
        $product = Product::factory()->create(['price' => 1000, 'stock' => 10]);
        $user = User::factory()->create();

        $res = $this->actingAs($user)->post('/shop/order', [
            'qty' => [$product->id => 3],
            'payment_token' => 'tok_ok',
        ]);

        $order = Order::first();
        $res->assertRedirect("/orders/{$order->id}");
        $this->assertSame(3000, $order->total);

        $types = array_column(session('flow_trace'), 'label');
        $joined = implode(' | ', $types);
        $this->assertStringContainsString('Resolved OrderService', $joined);
        $this->assertStringContainsString('Resolved PaymentGateway', $joined);
        $this->assertStringContainsString('BEGIN', $joined);
        $this->assertStringContainsString('Event dispatched: OrderPlaced', $joined);
        // Event must come after COMMIT
        $this->assertLessThan(
            array_search('Event dispatched: OrderPlaced', $types),
            array_search('COMMIT', $types),
        );

        // Event must come before the jobs its listeners push, and show real listener names
        $eventAt = array_search('Event dispatched: OrderPlaced', $types);
        $this->assertLessThan(array_search('Job pushed: SendOrderConfirmation', $types), $eventAt);
        $this->assertContains('Job pushed: NotifyLowStock (queued listener)', $types);

        $this->get("/orders/{$order->id}")->assertOk()->assertSee('Flow Inspector')->assertSee('30.00');
    }

    public function test_failed_payment_shows_rollback_and_error(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $user = User::factory()->create();

        $this->actingAs($user)->from('/shop')->post('/shop/order', [
            'qty' => [$product->id => 1],
            'payment_token' => 'tok_fail',
        ])->assertRedirect('/shop')->assertSessionHasErrors('order');

        $labels = array_column(session('flow_trace'), 'label');
        $this->assertContains('ROLLBACK', $labels);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_empty_cart_is_rejected(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create())->from('/shop')
            ->post('/shop/order', ['qty' => [$product->id => 0], 'payment_token' => 'tok_ok'])
            ->assertSessionHasErrors('qty');
    }

    public function test_customer_gets_403_on_other_order_admin_does_not(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(User::factory()->create())->get("/orders/{$order->id}")->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get("/orders/{$order->id}")->assertOk()->assertSee('txn_test');
    }

    public function test_pages_render(): void
    {
        Product::factory()->count(3)->create();
        $user = User::factory()->create();
        Order::factory()->create(['user_id' => $user->id])->items()->create(['product_id' => Product::first()->id, 'qty' => 1, 'price' => 100]);

        $this->actingAs($user)->get('/shop')->assertOk();
        $this->actingAs($user)->get('/orders')->assertOk();
        $this->actingAs($user)->get('/learn')->assertOk()->assertSee('FakeGateway')->assertSee('QueueOrderConfirmation');
    }

    public function test_dd_lab_claim_listener_runs_after_commit(): void
    {
        // dd() Lab #5: listener-ന്റെ ഉള്ളിൽ transactionLevel 0 ആണ്
        $level = null;
        Event::listen(OrderPlaced::class, function () use (&$level) { $level = DB::transactionLevel(); });

        $product = Product::factory()->create(['stock' => 10]);
        $this->actingAs(User::factory()->create())->post('/shop/order', ['qty' => [$product->id => 1], 'payment_token' => 'tok_ok']);

        $this->assertSame(0, $level);
    }
}
