<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Account') · {{ config('app.name', 'Gameply') }}</title>
    <style>
        :root{color-scheme:dark;--gold:#e9c77b;--gold2:#9e783d;--ink:#08101b;--panel:#111d2d;--muted:#a2b0c2;--line:#2a3b50}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -15%,#29435d 0,#101c2c 48%,#070c14 100%);color:#f4f0e7;font:15px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif;display:grid;place-items:center;padding:28px 14px}
        .auth-shell{width:min(100%,470px)}.brand{display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:22px}.crest{width:46px;height:46px;border:1px solid #b58c4d;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:23px;box-shadow:0 0 24px #d3a74b22}.brand strong{display:block;font-family:Georgia,serif;letter-spacing:.13em;font-size:21px}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.2em;text-transform:uppercase}
        .card{background:linear-gradient(145deg,#17263aee,#0e1725f5);border:1px solid var(--line);border-radius:18px;padding:30px;box-shadow:0 24px 70px #0007}.eyebrow{text-align:center;color:var(--gold);font-size:10px;letter-spacing:.22em;text-transform:uppercase}.card h1{font-family:Georgia,serif;text-align:center;font-size:27px;font-weight:500;margin:7px 0 5px}.intro{text-align:center;color:var(--muted);font-size:13px;margin:0 0 24px}
        label{display:block;color:#dce4ee;font-size:12px;font-weight:650;margin:15px 0 6px}input{width:100%;border:1px solid #354a63;background:#0b1421;color:#f7f5ef;border-radius:9px;padding:12px 13px;font:inherit;outline:none}input:focus{border-color:var(--gold);box-shadow:0 0 0 3px #e9c77b22}input::placeholder{color:#718197}.row{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:13px 0}.remember{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:12px}.remember input{width:15px;height:15px;accent-color:#d9b56a}.button{width:100%;border:0;border-radius:10px;padding:13px 16px;background:linear-gradient(120deg,#f2d995,#b9873f);color:#1a1720;font-weight:800;font-size:14px;cursor:pointer;margin-top:18px}.button:hover{filter:brightness(1.06)}a{color:var(--gold);text-decoration:none}a:hover{text-decoration:underline}.foot{text-align:center;color:var(--muted);font-size:12px;margin-top:20px}.alert{border:1px solid #2c795e;background:#103326;color:#b5f0d2;padding:10px 12px;border-radius:9px;font-size:12px;margin:12px 0}.errors{border:1px solid #85404b;background:#351b23;color:#ffc2c7;padding:10px 12px;border-radius:9px;font-size:12px;margin:12px 0}.errors ul{margin:0;padding-left:18px}.subtle{color:var(--muted);font-size:12px}.links{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;margin-top:18px;font-size:12px}
        @media(max-width:420px){.card{padding:22px 18px}.brand strong{font-size:18px}}
    </style>
</head>
<body>
<div class="auth-shell">
    <div class="brand"><div class="crest">♛</div><div><strong>GAMEPLY</strong><small>Play · Compete · Discover</small></div></div>
    <main class="card">
        @yield('content')
    </main>
    <div class="foot">Secure account access · {{ date('Y') }} {{ config('app.name', 'Gameply') }}</div>
</div>
</body>
</html>
