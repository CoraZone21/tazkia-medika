@extends('layout')

@section('isi')
    <h2>Dashboard {{ ucfirst(auth()->user()->peran) }}</h2>

    <div class="grid">
        <div class="kartu"><small>Total pasien</small><span class="angka">{{ \App\Models\Pasien::count() }}</span></div>
        <div class="kartu"><small>Antrean hari ini</small><span class="angka">{{ \App\Models\Kunjungan::where('tgl_kunjungan', \App\Http\Controllers\AntreanController::tanggal())->count() }}</span></div>
    </div>

    <div class="grid">
        @foreach ($menu as $m)
            @php
                $tujuan = match (true) {
                    $m === 'Data Pasien' => route('pasien.index'),
                    in_array($m, ['Antrean', 'Tanda Vital', 'Anamnesis', 'Riwayat Kunjungan', 'Diagnosis', 'Tindakan', 'Resep']) => route('antrean.index'),
                    in_array($m, ['Resep Masuk', 'Penyerahan Obat']) => route('resep.index'),
                    $m === 'Stok Obat' => route('stok.index'),
                    in_array($m, ['Tagihan', 'Pembayaran', 'Bukti Bayar']) => route('kasir.index'),
                    in_array($m, ['Ringkasan', 'Laporan']) => route('laporan.index'),
                    $m === 'Jadwal Dokter' => route('jadwal.index'),
                    $m === 'Kelola Akun' => route('akun.index'),
                    default => null,
                };
            @endphp
            @if ($tujuan)
                <a class="kartu" href="{{ $tujuan }}"><b>{{ $m }}</b><small>Buka</small></a>
            @else
                <div class="kartu"><b>{{ $m }}</b><small>Modul belum dibuat</small></div>
            @endif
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
