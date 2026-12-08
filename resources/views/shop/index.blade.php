@extends('layouts.app')
@section('title', 'Shop')
@section('content')
<div class="card">
  <h1>Products</h1>
  <p class="hint">
    Quantity ഇട്ട് order ചെയ്യുക. ഇത് <code>ShopController@placeOrder</code> വഴി, API ഉപയോഗിക്കുന്ന അതേ <code>OrderService::place()</code>-ലേക്കാണ് പോകുന്നത്.
    Payment "fail" തിരഞ്ഞെടുത്താൽ Flow Inspector-ൽ <b>ROLLBACK</b> കാണാം, event പോകുന്നില്ല.
  </p>
  <form method="post" action="{{ route('shop.order') }}">
    @csrf
    <table>
      <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Qty</th></tr></thead>
      <tbody>
      @foreach ($products as $p)
        <tr>
          <td>{{ $p->name }} <span class="muted">#{{ $p->id }}</span></td>
          <td>{{ number_format($p->price / 100, 2) }}</td>
          <td @if($p->stock <= 5) style="color:var(--warn)" @endif>{{ $p->stock }}</td>
          <td><input type="number" name="qty[{{ $p->id }}]" min="0" max="100" value="{{ old("qty.$p->id", 0) }}"></td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <div class="row" style="margin-top:14px">
      <label>Payment
        <select name="payment_token">
          <option value="tok_ok">Card works (tok_ok)</option>
          <option value="tok_fail" @selected(old('payment_token') === 'tok_fail')>Card declined (tok_fail)</option>
        </select>
      </label>
      <button>Place order</button>
    </div>
  </form>
  <p class="hint">Stock-നേക്കാൾ കൂടുതൽ qty ഇട്ട് നോക്കുക: <code>InsufficientStockException</code>, payment charge ആകുന്നില്ല. Stock 5-ൽ താഴെ ആയാൽ <code>NotifyLowStock</code> listener log എഴുതും.</p>
</div>
@endsection
