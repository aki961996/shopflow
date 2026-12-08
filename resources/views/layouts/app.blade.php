<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'ShopFlow')</title>
<style>
  :root { --bg:#f6f7f9; --card:#fff; --text:#1b1f27; --muted:#667085; --line:#e4e7ec; --accent:#2563eb; --ok:#16a34a; --bad:#dc2626; --warn:#d97706; --code:#f1f3f6; }
  @media (prefers-color-scheme: dark) { :root { --bg:#0f1218; --card:#171b23; --text:#e6e8ec; --muted:#98a2b3; --line:#2a303b; --accent:#60a5fa; --ok:#4ade80; --bad:#f87171; --warn:#fbbf24; --code:#11151c; } }
  * { box-sizing:border-box }
  body { margin:0; font:15px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--bg); color:var(--text) }
  a { color:var(--accent); text-decoration:none } a:hover { text-decoration:underline }
  nav { display:flex; gap:18px; align-items:center; padding:12px 20px; background:var(--card); border-bottom:1px solid var(--line); flex-wrap:wrap }
  nav .brand { font-weight:700; margin-right:auto }
  main { max-width:1000px; margin:24px auto; padding:0 16px }
  .card { background:var(--card); border:1px solid var(--line); border-radius:10px; padding:18px; margin-bottom:18px }
  h1 { font-size:22px; margin:0 0 14px } h2 { font-size:17px; margin:0 0 10px }
  table { width:100%; border-collapse:collapse } th, td { text-align:left; padding:8px 6px; border-bottom:1px solid var(--line); vertical-align:top }
  th { font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--muted) }
  input[type=number] { width:70px } input, select, button { font:inherit; padding:7px 10px; border:1px solid var(--line); border-radius:7px; background:var(--card); color:var(--text) }
  button { background:var(--accent); color:#fff; border:0; cursor:pointer } button.danger { background:var(--bad) } button.link { background:none; color:var(--accent); padding:0 }
  .flash { padding:10px 14px; border-radius:8px; margin-bottom:16px; border:1px solid }
  .flash.ok { border-color:var(--ok); color:var(--ok) } .flash.bad { border-color:var(--bad); color:var(--bad) }
  .badge { font-size:12px; padding:2px 8px; border-radius:99px; border:1px solid var(--line) }
  .badge.paid { color:var(--ok); border-color:var(--ok) } .badge.cancelled { color:var(--bad); border-color:var(--bad) }
  .muted { color:var(--muted) } .hint { font-size:14px; color:var(--muted); border-left:3px solid var(--accent); padding-left:10px; margin:10px 0 }
  code, pre { font-family:ui-monospace, Menlo, Consolas, monospace; font-size:13px; background:var(--code); border-radius:5px }
  code { padding:1px 5px } pre { padding:10px; overflow-x:auto; white-space:pre-wrap; word-break:break-word; margin:6px 0 }
  .row { display:flex; gap:12px; align-items:center; flex-wrap:wrap }
  .trace { list-style:none; margin:0; padding:0 } .trace li { display:grid; grid-template-columns:56px 90px 1fr; gap:10px; padding:7px 0; border-bottom:1px dashed var(--line) }
  .t-type { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em }
  .t-http{color:var(--muted)} .t-container{color:#8b5cf6} .t-sql{color:var(--accent)} .t-tx{color:var(--warn)} .t-event{color:var(--ok)} .t-queue{color:#db2777}
  @media (max-width:640px) { .trace li { grid-template-columns:1fr } }
</style>
</head>
<body>
<nav>
  <span class="brand">ShopFlow</span>
  @auth
    <a href="{{ route('shop') }}">Shop</a>
    <a href="{{ route('orders.index') }}">My orders</a>
    <a href="{{ route('learn') }}">Learn</a>
    <span class="muted">{{ auth()->user()->name }}@if(auth()->user()->is_admin) (admin)@endif</span>
    <form method="post" action="{{ route('logout') }}">@csrf <button class="link">Logout</button></form>
  @endauth
</nav>
<main>
  @if (session('status')) <div class="flash ok">{{ session('status') }}</div> @endif
  @if ($errors->any()) <div class="flash bad">@foreach ($errors->all() as $e) {{ $e }}<br> @endforeach</div> @endif

  @include('partials.trace')

  @yield('content')
</main>
</body>
</html>
