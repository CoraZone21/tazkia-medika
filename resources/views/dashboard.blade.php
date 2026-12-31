@extends('layout')

@section('isi')
    <h2>Dashboard {{ ucfirst(auth()->user()->peran) }}</h2>

    <div class="grid">
        @foreach ($menu as $m)
            <div class="kartu"><b>{{ $m }}</b><small>Modul belum dibuat</small></div>
        @endforeach
    </div>

    @if ($akun)
        <h3>Akun Pengguna</h3>
        <div class="tabel">
            <table>
                <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th></tr>
                @foreach ($akun as $a)
                    <tr><td>{{ $a->nama }}</td><td>{{ $a->username }}</td><td>{{ $a->peran }}</td><td>{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($log)
        <h3>Log Aktivitas Terbaru</h3>
        <div class="tabel">
            <table>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th></tr>
                @foreach ($log as $l)
                    <tr><td>{{ $l->waktu }}</td><td>{{ $l->nama }}</td><td>{{ $l->aksi }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif
@endsection
