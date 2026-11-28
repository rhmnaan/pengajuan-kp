@extends('layouts.app')
@section('title', 'Profil')
@section('content')
@php
    $mhs = $user->mahasiswa;
    $dosen = $user->dosen;
    $instansi = $user->instansi;
    $inisial = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp

<div class="mb-6">
    <p class="k">Informasi akun {{ $mhs ? 'dan data akademik' : ($dosen ? 'dan data kepegawaian' : '') }}</p>
    <h1 class="page-title">Profil saya</h1>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    {{-- ===== Akun ===== --}}
    <section class="card-dark">
        <div class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-2xl font-bold text-zinc-900">{{ $inisial }}</div>
        <h2 class="mt-4 text-xl font-bold text-white">{{ $user->name }}</h2>
        <p class="text-sm text-zinc-400">{{ $user->email }}</p>
        <span class="mt-3 inline-block rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white">{{ $user->roleLabel() }}</span>
        <p class="mt-6 border-t border-white/10 pt-4 text-sm text-zinc-400">Nama dan email ditetapkan oleh administrator kampus.</p>
    </section>

    <div class="space-y-3 lg:col-span-2">
        {{-- ===== Data per role ===== --}}
        @if ($mhs)
            <section class="card">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="card-title">Data akademik</h2>
                    <span class="chip">Data dari SIAKAD</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ([
                        'NIM' => $mhs->nim, 'Program studi' => $mhs->prodi, 'Angkatan' => $mhs->angkatan,
                        'Semester' => $mhs->semester, 'SKS lulus' => $mhs->sks_lulus, 'IPK' => $mhs->ipk,
                        'Status akademik' => ucfirst($mhs->status_akademik),
                        'Dosen wali' => $mhs->dosenWali?->user?->name ?? '-',
                    ] as $label => $val)
                        <div class="rounded-xl bg-zinc-100 p-4 {{ $label === 'Dosen wali' ? 'sm:col-span-2' : '' }}">
                            <p class="k">{{ $label }}</p>
                            <p class="mt-0.5 text-lg font-bold tracking-tight">{{ $val }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <form method="POST" action="{{ route('profil.update') }}" class="card space-y-4">
                @csrf
                @method('PUT')
                <h2 class="card-title">Kontak & keahlian</h2>
                <div>
                    <label for="no_hp" class="label">No. HP</label>
                    <input id="no_hp" name="no_hp" value="{{ old('no_hp', $mhs->no_hp) }}" class="input" placeholder="08xxxxxxxxxx">
                    @error('no_hp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="keahlian" class="label">Keahlian</label>
                    <textarea id="keahlian" name="keahlian" rows="3" class="input" placeholder="Contoh: Laravel, UI/UX, analisis data">{{ old('keahlian', $mhs->keahlian) }}</textarea>
                    <p class="k mt-1">Ditampilkan ke instansi atau dosen saat Anda mengajukan KP.</p>
                    @error('keahlian')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button class="btn-dark">Simpan perubahan</button>
            </form>
        @elseif ($dosen)
            <section class="card">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="card-title">Data dosen</h2>
                    <span class="chip">Data dari SIAKAD</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['NIP' => $dosen->nip, 'Program studi' => $dosen->prodi, 'Mahasiswa wali' => $jumlahWali.' orang'] as $label => $val)
                        <div class="rounded-xl bg-zinc-100 p-4">
                            <p class="k">{{ $label }}</p>
                            <p class="mt-0.5 text-lg font-bold tracking-tight">{{ $val }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif ($instansi)
            <section class="card flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="k">Instansi</p>
                    <p class="text-lg font-bold tracking-tight">{{ $instansi->nama }}</p>
                    <p class="k">Alamat, kontak, dan contact person dikelola di halaman profil instansi.</p>
                </div>
                <a href="{{ route('instansi.profil.index') }}" class="btn-ghost">Profil instansi →</a>
            </section>
        @endif

        {{-- ===== Ganti password ===== --}}
        <form method="POST" action="{{ route('profil.password') }}" class="card space-y-4">
            @csrf
            @method('PUT')
            <h2 class="card-title">Ganti password</h2>
            <div>
                <label for="password_lama" class="label">Password lama</label>
                <input id="password_lama" name="password_lama" type="password" class="input" autocomplete="current-password">
                @error('password_lama', 'password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">Password baru</label>
                    <input id="password" name="password" type="password" class="input" autocomplete="new-password">
                    @error('password', 'password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password">
                </div>
            </div>
            <button class="btn-dark">Ganti password</button>
        </form>
    </div>
</div>
@endsection
