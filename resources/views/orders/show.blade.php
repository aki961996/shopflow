@extends('layouts.app')
@section('title', 'Order #'.$order->id)
@section('content')
<div class="card">
  <div class="row"><h1 style="margin:0">Order #{{ $order->id }}</h1> <span class="badge {{ $order->status }}">{{ $order->status }}</span></div>
  <p class="muted">Customer: {{ $order->user->name }} &middot; {{ $order->created_at->format('d M Y H:i') }}
    @if (auth()->user()->is_admin) &middot; txn: <code>{{ $order->transaction_id }}</code> @endif
  </p>
  <table>
    <thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr></thead>
    <tbody>
    @foreach ($order->items as $item)
      <tr>
        <td>{{ $item->product->name }}</td>
        <td>{{ number_format($item->price / 100, 2) }}</td>
        <td>{{ $item->qty }}</td>
        <td>{{ number_format($item->price * $item->qty / 100, 2) }}</td>
      </tr>
    @endforeach
      <tr><td colspan="3"><b>Total</b></td><td><b>{{ number_format($order->total / 100, 2) }}</b></td></tr>
    </tbody>
  </table>

  @can('cancel', $order)
    <form method="post" action="{{ route('orders.cancel', $order) }}" style="margin-top:14px">
      @csrf <button class="danger">Cancel order (stock തിരികെ കൂടും)</button>
    </form>
  @else
    <p class="hint">Cancel button കാണുന്നില്ല, കാരണം <code>OrderPolicy::cancel()</code> false തന്നു (status <code>paid</code> അല്ല).</p>
  @endcan

  <p class="hint">
    Policy പരീക്ഷണം: customer ആയി login ചെയ്തിട്ട് URL-ൽ മറ്റൊരാളുടെ order id ഇടുക. <b>403</b> കിട്ടും (IDOR protection).
    Admin ആയി login ചെയ്താൽ എല്ലാ orders-ഉം കാണാം, transaction id-യും കാണാം.
  </p>
</div>
@endsection
