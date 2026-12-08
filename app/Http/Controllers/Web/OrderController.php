<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request, OrderRepository $orders)
    {
        $user = $request->user();

        return view('orders.index', [
            'orders' => $user->is_admin ? $orders->paginateAll() : $orders->paginateForUser($user->id),
        ]);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);   // മറ്റൊരാളുടെ order URL മാറ്റി തുറന്നാൽ 403

        return view('orders.show', ['order' => $order->load('items.product', 'user')]);
    }

    public function cancel(Order $order, OrderService $service)
    {
        Gate::authorize('cancel', $order);

        $service->cancel($order->load('items.product'));

        return redirect()->route('orders.show', $order)->with('status', "Order #{$order->id} cancelled, stock restored.");
    }
}
