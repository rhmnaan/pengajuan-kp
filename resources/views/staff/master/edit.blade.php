@extends('layouts.app')
@section('title', 'Ubah Data Master')
@section('content')
@php
    $judul = $tipe === 'instansi' ? $model->nama : $model->user->name;
    $field = function (string $name, string $label, $value, string $type = 'text', array $attr = []) {
        return compact('name', 'label', 'value', 'type', 'attr');
    };
    $fields = match ($tipe) {
        'mahasiswa' => [
            $field('name', 'Nama lengkap', $model->user->name),
            $field('nim', 'NIM', $model->nim),
            $field('prodi', 'Program studi', $model->prodi),
            $field('angkatan', 'Angkatan', $model->angkatan, 'number'),
            $field('semester', 'Semester', $model->semester, 'number'),
            $field('sks_lulus', 'SKS lulus', $model->sks_lulus, 'number'),
            $field('ipk', 'IPK', $model->ipk, 'number', ['step' => '0.01', 'min' => 0, 'max' => 4]),
        ],
        'dosen' => [
            $field('name', 'Nama lengkap', $model->user->name),
            $field('nip', 'NIP', $model->nip),
            $field('prodi', 'Program studi', $model->prodi),
        ],
        'instansi' => [
            $field('nama', 'Nama instansi', $model->nama),
            $field('kota', 'Kota', $model->kota),
            $field('telepon', 'Telepon', $model->telepon),
            $field('email', 'Email', $model->email, 'email'),
            $field('website', 'Website', $model->website),
            $field('contact_person', 'Contact person', $model->contact_person),
            $field('jabatan_cp', 'Jabatan contact person', $model->jabatan_cp),
        ],
    };
@endphp
<a href="{{ route('staff.master.index', ['tab' => $tipe]) }}" class="back">← Data master</a>
<div class="mt-2 mb-6">
    <p class="k">Ubah data {{ $tipe }}</p>
    <h1 class="page-title">{{ $judul }}</h1>
</div>

<form method="POST" action="{{ route('staff.master.update', [$tipe, $model->id]) }}" class="card max-w-3xl space-y-5">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <ul class="list-inside list-disc rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($fields as $f)
            <div>
                <label for="{{ $f['name'] }}" class="label">{{ $f['label'] }}</label>
                <input id="{{ $f['name'] }}" name="{{ $f['name'] }}" type="{{ $f['type'] }}" value="{{ old($f['name'], $f['value']) }}" class="input"
                    @foreach ($f['attr'] as $k => $v) {{ $k }}="{{ $v }}" @endforeach>
            </div>
        @endforeach

        @if ($tipe === 'mahasiswa')
            <div>
                <label for="status_akademik" class="label">Status akademik</label>
                <select id="status_akademik" name="status_akademik" class="input">
                    @foreach (['aktif', 'cuti', 'nonaktif'] as $s)
                        <option value="{{ $s }}" @selected(old('status_akademik', $model->status_akademik) === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dosen_wali_id" class="label">Dosen wali</label>
                <select id="dosen_wali_id" name="dosen_wali_id" class="input">
                    <option value="">- Belum ada -</option>
                    @foreach ($dosenList as $d)
                        <option value="{{ $d->id }}" @selected((int) old('dosen_wali_id', $model->dosen_wali_id) === $d->id)>{{ $d->user->name }}</option>
                    @endforeach
                </select>
            </div>
        @elseif ($tipe === 'instansi')
            <div>
                <label for="kategori" class="label">Kategori</label>
                <select id="kategori" name="kategori" class="input">
                    @foreach (\App\Models\Instansi::KATEGORI_LABEL as $k => $label)
                        <option value="{{ $k }}" @selected(old('kategori', $model->kategori) === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="alamat" class="label">Alamat</label>
                <textarea id="alamat" name="alamat" rows="2" class="input">{{ old('alamat', $model->alamat) }}</textarea>
            </div>
        @endif
    </div>

    @if ($tipe === 'mahasiswa')
        <p class="k">IPK, SKS, dan status akademik dipakai untuk cek prasyarat KP (IPK ≥ {{ number_format(\App\Models\Mahasiswa::MIN_IPK, 2) }}, SKS ≥ {{ \App\Models\Mahasiswa::MIN_SKS }}, status aktif).</p>
    @endif

    <div class="flex gap-2">
        <button class="btn-dark">Simpan</button>
        <a href="{{ route('staff.master.index', ['tab' => $tipe]) }}" class="btn-ghost">Batal</a>
    </div>
</form>
@endsection
