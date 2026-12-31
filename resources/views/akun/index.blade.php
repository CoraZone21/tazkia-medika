@extends('layout')

@section('isi')
    <h2>{{ $ubah ? 'Ubah Akun '.$ubah->username : 'Tambah Akun' }}</h2>
    <form method="post" class="kartu" style="max-width:420px;margin-bottom:24px"
          action="{{ $ubah ? route('akun.update', $ubah->id_pengguna) : route('akun.store') }}">
        @csrf
        @if ($ubah) @method('PUT') @endif
        <label>Nama <input name="nama" value="{{ old('nama', $ubah?->nama) }}" required></label>
        @unless ($ubah)
            <label>Username <input name="username" value="{{ old('username') }}" required></label>
        @endunless
        <label>Peran
            <select name="peran">
                @foreach ($daftarPeran as $p)
                    <option value="{{ $p }}" @selected(old('peran', $ubah?->peran) === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ $ubah ? 'Kata sandi baru (kosongkan bila tetap)' : 'Kata sandi (minimal 8 karakter)' }}
            <input type="password" name="password" id="sandi" autocomplete="new-password" @required(! $ubah)>
        </label>
        <label style="display:block;margin-bottom:12px">
            <input type="checkbox" style="display:inline;width:auto;margin:0 6px 0 0"
                   onclick="document.getElementById('sandi').type = this.checked ? 'text' : 'password'">
            Lihat kata sandi
        </label>
        @if ($ubah)
            <label>Status
                <select name="aktif">
                    <option value="1" @selected($ubah->aktif)>Aktif</option>
                    <option value="0" @selected(! $ubah->aktif)>Nonaktif</option>
                </select>
            </label>
        @endif
        <button>Simpan</button>
        @if ($ubah) <a href="{{ route('akun.index') }}">Batal</a> @endif
    </form>

    <div class="tabel">
        <table>
            <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th></th></tr>
            @foreach ($akun as $a)
                <tr>
                    <td>{{ $a->nama }}</td><td>{{ $a->username }}</td><td>{{ ucfirst($a->peran) }}</td>
                    <td>{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td><a href="{{ route('akun.index', ['ubah' => $a->id_pengguna]) }}">Ubah</a></td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
