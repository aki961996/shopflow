<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\PaymentFailedException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index()
    {
       //products-നെ name അനുസരിച്ച് order ചെയ്യുന്നു. (id അനുസരിച്ച് അല്ല)  "id" => 1
        // "name" => "accusamus quidem"
        // "price" => 21140
        // "stock" => 50
        // "created_at" => "2026-12-01 17:02:42"
        // "updated_at" => "2026-12-01 17:06:06"
        return view('shop.index', ['products' => Product::orderBy('name')->get()]);
    }

    /**
     * API controller ഉപയോഗിക്കുന്ന അതേ OrderService. Business logic ഒരിടത്ത് മാത്രം.
     */
    public function placeOrder(Request $request, OrderService $service)
    {
       //d($request->user());  ethiluser kitum
       
        $data = $request->validate([
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'payment_token' => ['required', 'in:tok_ok,tok_fail'],
        ]);
        

        // Form-ൽ നിന്ന് വരുന്നത് qty[product_id] => n. Service-ന് വേണ്ട format-ലേക്ക് മാറ്റുന്നു.
        $items = collect($data['qty'])
            ->filter(fn ($qty) => (int) $qty > 0)
            ->map(fn ($qty, $productId) => ['product_id' => (int) $productId, 'qty' => (int) $qty])
            ->values()
            ->all();
        // dd($items);

        if ($items === [] || Product::whereIn('id', array_column($items, 'product_id'))->count() !== count($items)) {
            return back()->withErrors(['qty' => 'Select at least one valid product.'])->withInput();
        }
       

        // dd() Lab: ഇവിടെ dd($items); ഇട്ട് നോക്കുക

        try {
            $order = $service->place($request->user(), $items, $data['payment_token']);
            // dd($order);
        } catch (PaymentFailedException|InsufficientStockException $e) {
            return back()->withErrors(['order' => $e->getMessage()])->withInput();
        }

        return redirect()->route('orders.show', $order)->with('status', "Order #{$order->id} placed.");
    }
}
