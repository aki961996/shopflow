@extends('layouts.app')
@section('title', 'Orders')
@section('content')
<div class="card">
  <h1>{{ auth()->user()->is_admin ? 'All orders (admin)' : 'My orders' }}</h1>
  <p class="hint">
    ഈ list <code>OrderRepository::paginateForUser()</code>-ൽ നിന്നാണ്. Admin-ന് <code>paginateAll()</code>.
    <code>with('items.product')</code> ഇല്ലെങ്കിൽ <code>preventLazyLoading</code> കാരണം ഈ page crash ആകും. Repository-ൽ നിന്ന് അത് മാറ്റി പരീക്ഷിക്കുക.
  </p>
  <table>
    <thead><tr><th>#</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
      <tr>
        <td><a href="{{ route('orders.show', $o) }}">#{{ $o->id }}</a></td>
        <td>{{ $o->items->map(fn ($i) => $i->product->name.' x'.$i->qty)->join(', ') }}</td>
        <td>{{ number_format($o->total / 100, 2) }}</td>
        <td><span class="badge {{ $o->status }}">{{ $o->status }}</span></td>
        <td class="muted">{{ $o->created_at->format('d M Y H:i') }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted">No orders yet. <a href="{{ route('shop') }}">Go to shop</a>.</td></tr>
    @endforelse
    </tbody>
  </table>
  @if ($orders->hasPages())
    <div class="row" style="margin-top:12px">
      @if ($orders->previousPageUrl()) <a href="{{ $orders->previousPageUrl() }}">&larr; Prev</a> @endif
      <span class="muted">Page {{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
      @if ($orders->nextPageUrl()) <a href="{{ $orders->nextPageUrl() }}">Next &rarr;</a> @endif
    </div>
  @endif
</div>
@endsection
