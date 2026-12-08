<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Thin controller: validate (FormRequest), authorize (Policy), delegate (Service), format (Resource).
 * Method-ലെ type-hint ചെയ്ത classes എല്ലാം Service Container inject ചെയ്യുന്നു.
 */
class OrderController extends Controller
{
    public function index(Request $request, OrderRepository $orders)
    {
        Gate::authorize('viewAny', Order::class);

        $user = $request->user();
        $page = $user->is_admin ? $orders->paginateAll() : $orders->paginateForUser($user->id);

        return OrderResource::collection($page);
    }

    public function store(StoreOrderRequest $request, OrderService $service)
    {
        $order = $service->place(
            $request->user(),
            $request->validated('items'),
            $request->validated('payment_token'),
        );

        return (new OrderResource($order->load('items.product')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);   // മറ്റൊരാളുടെ order ആണെങ്കിൽ 403

        return new OrderResource($order->load('items.product'));
    }

    public function cancel(Order $order, OrderService $service)
    {
        Gate::authorize('cancel', $order);

        return new OrderResource($service->cancel($order->load('items.product')));
    }
}
