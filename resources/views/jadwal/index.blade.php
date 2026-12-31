@extends('layout')

@section('isi')
    <h2>{{ $ubah ? 'Ubah Jam Praktik' : 'Tambah Jadwal Dokter' }}</h2>
    <form method="post" class="kartu" style="max-width:420px;margin-bottom:24px"
          action="{{ $ubah ? route('jadwal.update', $ubah->id_jadwal) : route('jadwal.store') }}">
        @csrf
        @if ($ubah)
            @method('PUT')
        @else
            <label>Dokter
                <select name="id_dokter">
                    @foreach ($dokter as $d)
                        <option value="{{ $d->id_pengguna }}" @selected(old('id_dokter') == $d->id_pengguna)>{{ $d->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Poli
                <select name="id_poli">
                    @foreach ($poli as $p)
                        <option value="{{ $p->id_poli }}" @selected(old('id_poli') == $p->id_poli)>{{ $p->nama_poli }}</option>
                    @endforeach
                </select>
            </label>
            <label>Hari
                <select name="hari">
                    @foreach ($hari as $h)
                        <option value="{{ $h }}" @selected(old('hari') === $h)>{{ ucfirst($h) }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>Jam mulai <input type="time" name="jam_mulai" value="{{ old('jam_mulai', substr($ubah?->jam_mulai ?? '', 0, 5)) }}" required></label>
        <label>Jam selesai <input type="time" name="jam_selesai" value="{{ old('jam_selesai', substr($ubah?->jam_selesai ?? '', 0, 5)) }}" required></label>
        <button>Simpan</button>
        @if ($ubah) <a href="{{ route('jadwal.index') }}">Batal</a> @endif
    </form>

    <div class="tabel">
        <table>
            <tr><th>Hari</th><th>Jam</th><th>Poli</th><th>Dokter</th><th>Status</th><th></th></tr>
            @forelse ($jadwal as $j)
                <tr>
                    <td>{{ ucfirst($j->hari) }}</td>
                    <td>{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</td>
                    <td>{{ $j->nama_poli }}</td><td>{{ $j->dokter }}</td>
                    <td>{{ $j->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <form method="post" action="{{ route('jadwal.status', $j->id_jadwal) }}">
                            @csrf
                            <a href="{{ route('jadwal.index', ['ubah' => $j->id_jadwal]) }}">Ubah</a>
                            <button>{{ $j->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada jadwal.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
