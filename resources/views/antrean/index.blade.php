@extends('layout')

@section('isi')
    @php($peran = auth()->user()->peran)
    <h2>Antrean Hari Ini</h2>
    <div class="tabel">
        <table>
            <tr><th>Poli</th><th>No.</th><th>Pasien</th><th>Status</th><th>Aksi</th></tr>
            @forelse ($antrean as $a)
                <tr>
                    <td>{{ $a->nama_poli }}</td>
                    <td>{{ $a->nomor_antrean }}</td>
                    <td>{{ $a->nama }} <small>({{ $a->no_rm }})</small></td>
                    <td>{{ ucfirst($a->status_antrean) }}</td>
                    <td>
                        @if ($peran === 'perawat' && $a->status_antrean !== 'selesai')
                            <a class="tombol" href="{{ route('rekam.show', $a->id_kunjungan) }}">Tanda vital</a>
                        @elseif ($peran === 'dokter')
                            <a class="tombol" href="{{ route('rekam.show', $a->id_kunjungan) }}">{{ $a->status_antrean === 'diperiksa' ? 'Periksa' : 'Lihat' }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada antrean.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
