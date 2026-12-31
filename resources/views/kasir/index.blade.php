@extends('layout')

@section('isi')
    <h2>Tagihan</h2>
    <div class="tabel">
        <table>
            <tr><th>Tanggal</th><th>Pasien</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
            @forelse ($kunjungan as $k)
                <tr>
                    <td>{{ $k->tgl_kunjungan }}</td>
                    <td>{{ $k->nama }} <small>({{ $k->no_rm }})</small></td>
                    <td>{{ $k->id_tagihan ? 'Rp'.number_format($k->total_tagihan, 0, ',', '.') : '-' }}</td>
                    <td>{{ $k->status === 'lunas' ? 'Lunas' : 'Belum bayar' }}</td>
                    <td>
                        @if ($k->id_tagihan)
                            <a class="tombol" href="{{ route('kasir.show', $k->id_tagihan) }}">Buka</a>
                        @else
                            <form method="post" action="{{ route('kasir.buat', $k->id_kunjungan) }}">
                                @csrf
                                <button>Buat tagihan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada kunjungan yang selesai.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
