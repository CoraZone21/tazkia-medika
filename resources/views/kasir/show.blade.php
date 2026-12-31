@extends('layout')

@section('isi')
    <style>@media print { header, nav, .tak-cetak, .ok { display: none !important } body { background: #fff } }</style>
    <h2>{{ $bayar ? 'Bukti Pembayaran' : 'Rincian Tagihan' }} #{{ $tagihan->id_tagihan }}</h2>
    <p>TazkiaMedika. {{ $tagihan->nama }} ({{ $tagihan->no_rm }}), kunjungan {{ $tagihan->tgl_kunjungan }}.</p>
    <div class="tabel">
        <table>
            <tr><th>Uraian</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr>
            @foreach ($rincian as $r)
                <tr>
                    <td>{{ $r->nama }}</td>
                    <td>{{ $r->jumlah }}</td>
                    <td>Rp{{ number_format($r->harga, 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($r->jumlah * $r->harga, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr><th colspan="3">Total</th><th>Rp{{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</th></tr>
        </table>
    </div>

    @if ($bayar)
        <p>Metode: {{ ucfirst($bayar->metode) }}<br>
            Dibayar: Rp{{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}<br>
            Kembalian: Rp{{ number_format($bayar->jumlah_bayar - $tagihan->total_tagihan, 0, ',', '.') }}<br>
            <b>LUNAS</b></p>
        <button class="tak-cetak" onclick="window.print()">Cetak bukti</button>
    @else
        <form method="post" action="{{ route('kasir.bayar', $tagihan->id_tagihan) }}" style="max-width:320px;margin-top:16px">
            @csrf
            <label>Metode
                <select name="metode">
                    <option value="tunai">Tunai</option>
                    <option value="transfer">Transfer</option>
                    <option value="qris">QRIS</option>
                </select>
            </label>
            <label>Jumlah dibayar (Rp) <input type="number" name="jumlah_bayar" min="0" value="{{ old('jumlah_bayar') }}" required></label>
            <button>Bayar</button>
        </form>
    @endif
@endsection
