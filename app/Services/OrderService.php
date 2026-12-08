<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Events\OrderPlaced;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

/**
 * Concept 3: Service Layer. Business logic ഇവിടെ; Controller ചെറുതായി ഇരിക്കും.
 * Constructor-ലെ രണ്ട് interface-ഉം Service Container inject ചെയ്യുന്നു.
 */
class OrderService
{
    public function __construct(
        private OrderRepository $orders,
        private PaymentGateway $payments,
    ) {}

    /**
     * @param  array<int, array{product_id:int, qty:int}>  $items
     */
    public function place(User $user, array $items, string $paymentToken): Order
    {
        // dd($user, $items, $paymentToken);
        return DB::transaction(function () use ($user, $items, $paymentToken) {
            // 1. Products lock ചെയ്ത് എടുക്കുക. രണ്ട് പേർ ഒരേ സമയം അവസാന stock വാങ്ങുന്നത് തടയാൻ.
            $products = Product::whereIn('id', array_column($items, 'product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            //  dd($products);

            // 2. Price എപ്പോഴും DB-യിൽ നിന്ന്. Client അയക്കുന്ന price വിശ്വസിക്കരുത്.
            $lines = [];
            $total = 0;
            foreach ($items as $item) {
                $product = $products[$item['product_id']];
              
                if ($product->stock < $item['qty']) {
                    throw new InsufficientStockException("Not enough stock for {$product->name}.");
                }
                $lines[] = ['product_id' => $product->id, 'qty' => $item['qty'], 'price' => $product->price];
                $total += $product->price * $item['qty'];
            }
            //dd($lines, $total);

            // 3. Charge. Exception വന്നാൽ transaction rollback ആകും.
            //    Trade-off: external API call transaction-ന് ഉള്ളിൽ ഇരിക്കുന്നത് lock സമയം കൂട്ടും.
            //    Production-ൽ "pending order -> commit -> charge -> mark paid" എന്നതാണ് നല്ലത്.
            $txn = $this->payments->charge($total, $paymentToken);
            dd($txn);

            // 4. Order, items save ചെയ്യുക, stock കുറയ്ക്കുക. Transaction-ന് ഉള്ളിൽ തന്നെ, consistency-ക്ക്.
            $order = $this->orders->create([
                'user_id' => $user->id,
                'total' => $total,
                'status' => Order::STATUS_PAID,
                'transaction_id' => $txn,
            ]);
            $order->items()->createMany($lines);

            foreach ($lines as $line) {
                $products[$line['product_id']]->decrement('stock', $line['qty']);
            }

            // 5. Event. OrderPlaced ShouldDispatchAfterCommit ആയതിനാൽ commit കഴിഞ്ഞേ listeners ഓടൂ.
            OrderPlaced::dispatch($order);

            return $order;
        });
    }

    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product()->increment('stock', $item->qty);
            }
            $order->update(['status' => Order::STATUS_CANCELLED]);

            // TODO (exercise): PaymentGateway-ൽ refund() ചേർത്ത് ഇവിടെ വിളിക്കുക.
            return $order;
        });
    }
}
