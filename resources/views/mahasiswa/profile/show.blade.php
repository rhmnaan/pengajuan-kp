@extends('layouts.app')

@section('title', 'Profil Mahasiswa')

@section('content')
<div class="mb-6">
    <p class="k">Informasi akun dan data akademik</p>
    <h1 class="page-title">Profil saya</h1>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    {{-- Informasi Akun --}}
    <section class="card-dark">
        <div class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-2xl font-bold text-zinc-900">
            {{ strtoupper(substr($mhs->user->name, 0, 1)) }}
        </div>
        <h2 class="mt-4 text-xl font-bold text-white">{{ $mhs->user->name }}</h2>
        <p class="text-sm text-zinc-400">{{ $mhs->user->email }}</p>
        <span class="mt-3 inline-block rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white">Mahasiswa</span>

        <div class="mt-6 border-t border-white/10 pt-4">
            <p class="text-sm font-semibold text-white">Pengaturan akun</p>
            <p class="mt-1 text-sm text-zinc-400">Kelola keamanan akun Anda.</p>
            <a href="{{ route('password.request') }}" class="btn-light mt-3">Ubah password</a>
        </div>
    </section>

    {{-- Data Akademik --}}
    <section class="card lg:col-span-2">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="card-title">Data akademik</h2>
            <span class="chip">Data dari SIAKAD</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([
                'NIM' => $mhs->nim, 'Program studi' => $mhs->prodi, 'Semester' => $mhs->semester,
                'SKS lulus' => $mhs->sks_lulus, 'IPK' => $mhs->ipk, 'Status akademik' => ucfirst($mhs->status_akademik),
            ] as $label => $val)
                <div class="rounded-xl bg-zinc-100 p-4">
                    <p class="k">{{ $label }}</p>
                    <p class="mt-0.5 text-lg font-bold tracking-tight">{{ $val }}</p>
                </div>
            @endforeach
            <div class="rounded-xl bg-zinc-100 p-4 sm:col-span-2">
                <p class="k">Dosen wali</p>
                <p class="mt-0.5 text-lg font-bold tracking-tight">{{ $mhs->dosenWali?->user?->name ?? '-' }}</p>
            </div>
        </div>
    </section>
</div>
@endsection
