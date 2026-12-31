<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TazkiaMedika</title>
    <style>
        body{margin:0;font:15px/1.5 system-ui,sans-serif;color:#222;background:#f4f6f9}
        header{background:#1B2A4A;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
        header form{margin:0;display:flex;gap:12px;align-items:center}
        main{max-width:960px;margin:auto;padding:20px}
        main.sempit{max-width:380px}
        input{display:block;width:100%;box-sizing:border-box;padding:9px;margin-bottom:10px;border:1px solid #777;border-radius:6px}
        button{background:#2F5F9E;color:#fff;border:0;border-radius:6px;padding:9px 14px;cursor:pointer}
        .err{background:#FDECEC;color:#A11B1B;padding:8px 10px;border-radius:6px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
        .kartu{background:#fff;border:1px solid #d5dbe4;border-radius:8px;padding:14px}
        .kartu small{display:block;color:#666}
        .tabel{background:#fff;border:1px solid #d5dbe4;border-radius:8px;overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:8px 12px;border-bottom:1px solid #e3e7ee}
    </style>
</head>
<body>
    <header>
        <b>TazkiaMedika</b>
        @auth
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <span>{{ auth()->user()->nama }}</span>
                <button>Keluar</button>
            </form>
        @endauth
    </header>
    <main class="@guest sempit @endguest">@yield('isi')</main>
</body>
</html>
