<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TazkiaMedika</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font:15px/1.5 system-ui,sans-serif;color:#1f2937;background:#f3f6fa}
        h2{margin:0 0 16px;color:#1B2A4A}
        header{background:#1B2A4A;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
        header form{margin:0;display:flex;gap:12px;align-items:center}
        .rangka{display:flex;min-height:calc(100vh - 62px)}
        nav{width:200px;background:#fff;border-right:1px solid #dde3ec;padding:16px 10px}
        nav a{display:block;padding:9px 12px;border-radius:8px;color:#1B2A4A;text-decoration:none}
        nav a.aktif,nav a:hover{background:#e8f0fb;font-weight:600}
        main{flex:1;padding:24px;max-width:1040px}
        main.sempit{max-width:400px;margin:40px auto;background:#fff;border:1px solid #dde3ec;border-radius:12px}
        input,select,textarea{display:block;width:100%;padding:9px;margin:4px 0 12px;border:1px solid #9aa6b8;border-radius:8px;font:inherit;background:#fff}
        button,.tombol{display:inline-block;background:#2F5F9E;color:#fff;border:0;border-radius:8px;padding:9px 14px;cursor:pointer;font:inherit;text-decoration:none}
        button:hover,.tombol:hover{background:#244b80}
        .err,.ok{padding:10px 12px;border-radius:8px}
        .err{background:#FDECEC;color:#A11B1B}
        .ok{background:#E5F4EA;color:#1E6B3A}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px}
        .kartu{display:block;background:#fff;border:1px solid #dde3ec;border-radius:12px;padding:16px;color:inherit;text-decoration:none}
        a.kartu:hover{border-color:#2F5F9E}
        .kartu small{display:block;color:#5b6677}
        .angka{font-size:28px;font-weight:700;color:#1B2A4A}
        .tabel{background:#fff;border:1px solid #dde3ec;border-radius:12px;overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:10px 12px;border-bottom:1px solid #e8ecf2}
        td form{margin:0;display:flex;gap:8px;align-items:center}
        td select{margin:0}
        .baris{display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap}
        .baris input{width:320px;max-width:100%}
        @media(max-width:700px){.rangka{display:block}nav{width:auto;display:flex;overflow-x:auto;border-right:0}main{padding:16px}}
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
    @auth
        <div class="rangka">
            <nav>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'aktif' : '' }}">Dashboard</a>
                @if (auth()->user()->peran === 'admin')
                    <a href="{{ route('pasien.index') }}" class="{{ request()->routeIs('pasien.*') ? 'aktif' : '' }}">Data Pasien</a>
                    <a href="{{ route('jadwal.index') }}" class="{{ request()->routeIs('jadwal.*') ? 'aktif' : '' }}">Jadwal Dokter</a>
                    <a href="{{ route('akun.index') }}" class="{{ request()->routeIs('akun.*') ? 'aktif' : '' }}">Kelola Akun</a>
                @endif
                @if (in_array(auth()->user()->peran, ['admin', 'perawat', 'dokter']))
                    <a href="{{ route('antrean.index') }}" class="{{ request()->routeIs('antrean.*') ? 'aktif' : '' }}">Antrean</a>
                @endif
                @if (auth()->user()->peran === 'apoteker')
                    <a href="{{ route('resep.index') }}" class="{{ request()->routeIs('resep.*') ? 'aktif' : '' }}">Resep Masuk</a>
                    <a href="{{ route('stok.index') }}" class="{{ request()->routeIs('stok.*') ? 'aktif' : '' }}">Stok Obat</a>
                @endif
                @if (auth()->user()->peran === 'kasir')
                    <a href="{{ route('kasir.index') }}" class="{{ request()->routeIs('kasir.*') ? 'aktif' : '' }}">Tagihan</a>
                @endif
                @if (auth()->user()->peran === 'pimpinan')
                    <a href="{{ route('laporan.index') }}" class="{{ request()->routeIs('laporan.*') ? 'aktif' : '' }}">Laporan</a>
                @endif
            </nav>
            <main>
                @if (session('sukses')) <p class="ok">{{ session('sukses') }}</p> @endif
                @if ($errors->any()) <p class="err">{{ $errors->first() }}</p> @endif
                @yield('isi')
            </main>
        </div>
    @else
        <main class="sempit">@yield('isi')</main>
    @endauth
</body>
</html>
