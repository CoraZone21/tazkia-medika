@extends('layout')

@section('isi')
    <h2>Antrean Hari Ini</h2>
    <div class="tabel">
        <table>
            <tr><th>Poli</th><th>No.</th><th>Pasien</th><th>Status</th>@if ($alur)<th>Aksi</th>@endif</tr>
            @forelse ($antrean as $a)
                <tr>
                    <td>{{ $a->nama_poli }}</td>
                    <td>{{ $a->nomor_antrean }}</td>
                    <td>{{ $a->nama }} <small>({{ $a->no_rm }})</small></td>
                    <td>{{ ucfirst($a->status_antrean) }}</td>
                    @if ($alur)
                        <td>
                            @if ($a->status_antrean === $alur[0])
                                <form method="post" action="{{ route('antrean.update', $a->id_kunjungan) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button>Tandai {{ $alur[1] }}</button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="5">Belum ada antrean.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
