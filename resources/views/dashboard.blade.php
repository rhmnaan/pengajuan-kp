@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $user = auth()->user();
    $utama = $kartu[0] ?? null;
    $lain = array_slice($kartu, 1);
    $jam = (int) now()->format('H');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="k">{{ $sapaan }} · {{ $user->roleLabel() }}</p>
        <h1 class="page-title">Halo, {{ $user->name }}</h1>
    </div>
    @if ($periode)
        <span class="chip">Periode {{ $periode->nama }} · tutup {{ $periode->tanggal_tutup->translatedFormat('d M Y') }}</span>
    @else
        <span class="chip">Tidak ada periode KP yang dibuka</span>
    @endif
</div>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    {{-- ===== Kartu gelap: pekerjaan paling mendesak ===== --}}
    @if ($utama)
        @php [$judul, $angka, $ket, $route] = $utama; @endphp
        <section class="card-dark col-span-2 flex flex-col">
            <p class="text-[13px] text-zinc-400">{{ $judul }}</p>
            <p class="mt-1 text-5xl font-bold tracking-tight text-white">{{ $angka }}</p>
            <p class="mt-2 text-sm text-zinc-400">{{ $angka > 0 ? $ket : 'Tidak ada yang menunggu. Semua sudah ditangani.' }}</p>
            @if ($route)
                <a href="{{ route($route) }}" class="btn-light mt-5 self-start">Buka →</a>
            @else
                <p class="mt-5 text-xs text-zinc-500">Halaman untuk menindaklanjuti sedang dibuat.</p>
            @endif
        </section>
    @endif

    {{-- ===== Kartu ringkasan lain ===== --}}
    @foreach ($lain as [$judul, $angka, $ket, $route])
        @if ($route)
            <a href="{{ route($route) }}" class="card group block transition hover:border-zinc-900">
        @else
            <section class="card">
        @endif
            <p class="k flex items-center justify-between">{{ $judul }}
                @if ($route)<span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span>@endif
            </p>
            <p class="mt-1 text-3xl font-bold tracking-tight">{{ $angka }}</p>
            <p class="k mt-1">{{ $ket }}</p>
        @if ($route)
            </a>
        @else
            </section>
        @endif
    @endforeach

    {{-- ===== Notifikasi terbaru ===== --}}
    <section class="card col-span-2 lg:col-span-4">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="card-title">Notifikasi terbaru
                @if ($belumDibaca)
                    <span class="pill ml-1 bg-red-50 text-red-700 ring-1 ring-red-200">{{ $belumDibaca }} belum dibaca</span>
                @endif
            </h2>
            <a href="{{ route('notifikasi.index') }}" class="back">Lihat semua →</a>
        </div>

        @forelse ($notifikasi as $n)
            <div class="flex items-start gap-3 border-t border-zinc-100 py-3 first:border-t-0 first:pt-0">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-zinc-300' : 'bg-red-500' }}"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $n->read_at ? 'font-medium text-zinc-700' : 'font-semibold text-zinc-900' }}">{{ $n->data['judul'] ?? 'Notifikasi' }}</p>
                    <p class="truncate text-sm text-zinc-500">{{ $n->data['pesan'] ?? '' }}</p>
                </div>
                <span class="k shrink-0 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="text-sm text-zinc-500">Belum ada notifikasi.</p>
        @endforelse
    </section>
</div>
@endsection
