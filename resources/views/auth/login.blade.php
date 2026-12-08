@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto">
  <h1>Login</h1>
  <form method="post" action="{{ url('/login') }}">
    @csrf
    <p><label>Email<br><input name="email" type="email" value="{{ old('email', 'customer@example.com') }}" style="width:100%"></label></p>
    <p><label>Password<br><input name="password" type="password" value="password" style="width:100%"></label></p>
    <button>Login</button>
  </form>
  <p class="hint">
    Seeder ഉണ്ടാക്കിയ users (password: <code>password</code>):<br>
    <code>customer@example.com</code> (സാധാരണ user)<br>
    <code>admin@example.com</code> (Policy-യിലെ <code>before()</code> admin bypass പരീക്ഷിക്കാൻ)
  </p>
</div>
@endsection
