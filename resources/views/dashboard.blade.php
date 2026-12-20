<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Player dashboard · {{ config('app.name', 'Gameply') }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -15%,#29435d 0,#101c2c 48%,#070c14 100%);color:#f4f0e7;font:15px/1.5 system-ui,sans-serif}.wrap{max-width:960px;margin:auto;padding:36px 18px}.bar{display:flex;justify-content:space-between;align-items:center;gap:16px}.brand{font:22px Georgia,serif;letter-spacing:.15em;color:#e9c77b}.card{margin-top:30px;padding:28px;border:1px solid #2a3b50;border-radius:18px;background:#111d2dee;box-shadow:0 24px 70px #0006}.muted{color:#a2b0c2}.button{display:inline-block;border:0;border-radius:9px;padding:11px 15px;background:linear-gradient(120deg,#f2d995,#b9873f);color:#1a1720;font-weight:800;text-decoration:none;cursor:pointer}.ghost{border:1px solid #42536a;background:transparent;color:#dce4ee;border-radius:9px;padding:10px 14px;cursor:pointer}
    </style>
</head>
<body>
<div class="wrap">
    <header class="bar"><div class="brand">♛ GAMEPLY</div><form method="POST" action="{{ route('logout') }}">@csrf<button class="ghost" type="submit">Sign out</button></form></header>
    <section class="card">
        <p class="muted">PLAYER DASHBOARD</p>
        <h1>Welcome, {{ auth()->user()->name }}</h1>
        <p class="muted">Your account is active. Discover the games available on this platform.</p>
        @if (\Illuminate\Support\Facades\Route::has('royal-roulette.index'))
            <a class="button" href="{{ route('royal-roulette.index') }}">Play Royal Roulette</a>
        @else
            <p class="muted">Games are being prepared. Check back soon.</p>
        @endif
    </section>
</div>
</body>
</html>
