@extends('layouts.app')

@section('title', 'Profil Instansi')
@section('content')
<div class="mb-6">
    <p class="k">Instansi · data organisasi dan kontak</p>
    <h1 class="page-title">Profil instansi</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Instansi</p>
        <p class="mt-1 text-2xl font-bold leading-tight tracking-tight text-white">{{ $instansi->nama }}</p>
        <p class="mt-3 text-sm text-zinc-400">{{ \App\Models\Instansi::KATEGORI_LABEL[$instansi->kategori] ?? $instansi->kategori }}</p>
    </section>
    <section class="card">
        <p class="k">Contact person</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ $instansi->contact_person ?: '-' }}</p>
        <p class="k mt-1">{{ $instansi->jabatan_cp ?: 'Jabatan belum diisi' }}</p>
    </section>
    <section class="card">
        <p class="k">Lokasi</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ $instansi->kota ?: '-' }}</p>
        <p class="k mt-1">Kota/kabupaten</p>
    </section>
</div>

<form method="POST" action="{{ route('instansi.profil.update') }}" class="card space-y-5">
    @csrf
    @method('PUT')

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nama" class="label">Nama instansi</label>
            <input id="nama" value="{{ $instansi->nama }}" class="input" disabled>
            <p class="k mt-1">Nama instansi ditetapkan oleh administrator.</p>
        </div>
        <div>
            <label for="kategori" class="label">Kategori</label>
            <input id="kategori" value="{{ \App\Models\Instansi::KATEGORI_LABEL[$instansi->kategori] ?? $instansi->kategori }}" class="input" disabled>
        </div>
    </div>

    <div>
        <label for="alamat" class="label">Alamat</label>
        <textarea id="alamat" name="alamat" rows="3" class="input" placeholder="Alamat lengkap instansi">{{ old('alamat', $instansi->alamat) }}</textarea>
        @error('alamat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="kota" class="label">Kota/kabupaten</label>
            <input id="kota" name="kota" value="{{ old('kota', $instansi->kota) }}" class="input" placeholder="Contoh: Sumenep">
            @error('kota')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="telepon" class="label">Telepon</label>
            <input id="telepon" name="telepon" value="{{ old('telepon', $instansi->telepon) }}" class="input" placeholder="Contoh: 0328 000 000">
            @error('telepon')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="label">Email instansi</label>
            <input id="email" type="email" name="email" value="{{ old('email', $instansi->email) }}" class="input" placeholder="nama@instansi.test">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="website" class="label">Website</label>
            <input id="website" name="website" value="{{ old('website', $instansi->website) }}" class="input" placeholder="https://instansi.test">
            @error('website')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="contact_person" class="label">Contact person</label>
            <input id="contact_person" name="contact_person" value="{{ old('contact_person', $instansi->contact_person) }}" class="input" placeholder="Nama narahubung">
            @error('contact_person')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="jabatan_cp" class="label">Jabatan contact person</label>
            <input id="jabatan_cp" name="jabatan_cp" value="{{ old('jabatan_cp', $instansi->jabatan_cp) }}" class="input" placeholder="Contoh: Kepala Bidang SDM">
            @error('jabatan_cp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button class="btn-dark">Simpan profil</button>
        <a href="{{ route('instansi.kuota.index') }}" class="btn-ghost">Kelola kuota</a>
    </div>
</form>
@endsection
