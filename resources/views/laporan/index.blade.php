@extends('layout')

@section('isi')
    <style>@media print { header, nav, .tak-cetak { display: none !important } body { background: #fff } }
        .baris { align-items: flex-end; margin-bottom: 16px }
        .baris input { width: 180px }
        .baris button, .baris .tombol { margin-bottom: 12px }
    </style>
    <h2>Laporan {{ $dari }} s.d. {{ $sampai }}</h2>

    <form class="baris tak-cetak" method="get" action="{{ route('laporan.index') }}">
        <label>Dari <input type="date" name="dari" value="{{ $dari }}"></label>
        <label>Sampai <input type="date" name="sampai" value="{{ $sampai }}"></label>
        <button>Tampilkan</button>
        <a class="tombol" href="{{ route('laporan.csv', ['dari' => $dari, 'sampai' => $sampai]) }}">Unduh CSV (Excel)</a>
        <button type="button" onclick="window.print()">Cetak / PDF</button>
    </form>

    <div class="grid">
        <div class="kartu"><small>Total kunjungan</small><span class="angka">{{ $totalKunjungan }}</span></div>
        <div class="kartu"><small>Pendapatan</small><span class="angka">Rp{{ number_format($pendapatan, 0, ',', '.') }}</span></div>
        <div class="kartu"><small>Obat stok menipis</small><span class="angka">{{ $stok->filter(fn ($o) => $o->sisa < $o->stok_minimum)->count() }}</span></div>
    </div>

    <h2>Kunjungan per Poli</h2>
    <div class="tabel">
        <table>
            <tr><th>Poli</th><th>Jumlah</th></tr>
            @forelse ($perPoli as $p)
                <tr><td>{{ $p->nama_poli }}</td><td>{{ $p->total }}</td></tr>
            @empty
                <tr><td colspan="2">Tidak ada data.</td></tr>
            @endforelse
        </table>
    </div>

    <h2 style="margin-top:24px">Diagnosis Terbanyak</h2>
    <div class="tabel">
        <table>
            <tr><th>Diagnosis</th><th>Jumlah</th></tr>
            @forelse ($diagnosis as $x)
                <tr><td>{{ $x->diagnosis }}</td><td>{{ $x->total }}</td></tr>
            @empty
                <tr><td colspan="2">Tidak ada data.</td></tr>
            @endforelse
        </table>
    </div>

    <h2 style="margin-top:24px">Stok Obat Saat Ini</h2>
    <div class="tabel">
        <table>
            <tr><th>Obat</th><th>Stok layak pakai</th><th>Minimum</th></tr>
            @foreach ($stok as $o)
                <tr><td>{{ $o->nama_obat }}</td><td>{{ $o->sisa }} {{ $o->satuan }}</td><td>{{ $o->stok_minimum }}</td></tr>
            @endforeach
        </table>
    </div>
@endsection
