@extends('layout')

@section('isi')
    <h2>Resep Masuk</h2>
    <div class="tabel">
        <table>
            <tr><th>Pasien</th><th>Obat</th><th>Status</th><th>Aksi</th></tr>
            @forelse ($resep as $r)
                <tr>
                    <td>{{ $r->nama }} <small>({{ $r->no_rm }})</small></td>
                    <td>
                        @foreach ($detail[$r->id_resep] ?? [] as $d)
                            <div>{{ $d->nama_obat }}: {{ $d->jumlah }} {{ $d->satuan }}, {{ $d->dosis }}</div>
                        @endforeach
                    </td>
                    <td>{{ ucfirst($r->status) }}</td>
                    <td>
                        @if ($r->status === 'menunggu')
                            <form method="post" action="{{ route('resep.serah', $r->id_resep) }}">
                                @csrf
                                <button>Serahkan</button>
                            </form>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada resep.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
