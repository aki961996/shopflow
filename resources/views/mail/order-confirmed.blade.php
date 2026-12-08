<p>Hi {{ $order->user->name }},</p>
<p>Your order #{{ $order->id }} is confirmed.</p>
<ul>
@foreach ($order->items as $item)
    <li>{{ $item->product->name }} x {{ $item->qty }}</li>
@endforeach
</ul>
<p>Total: {{ number_format($order->total / 100, 2) }}</p>
