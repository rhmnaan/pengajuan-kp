@extends('layouts.app')
@section('title', 'Beranda Dosen')
@section('content')
@php
    $user = auth()->user();
    $jam = (int) now()->format('H');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    [$fokusJudul, $fokusAngka, $fokusKet, $fokusRoute] = $prioritas;
    $totalKursi = $kuota->sum('jumlah_kuota');
    $sisaKursi = $kuota->sum(fn ($k) => $k->sisa());
    $persenKursi = $totalKursi > 0 ? (int) round($sisaKursi / $totalKursi * 100) : 0;
    $inisial = fn (?string $nama) => collect(explode(' ', $nama ?? ''))->filter()
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="k">{{ $sapaan }} · {{ $user->roleLabel() }}</p>
        <h1 class="page-title">Halo, {{ $user->name }}</h1>
        <p class="k mt-1">{{ $dosen->nip }} · {{ $dosen->prodi }}</p>
    </div>
    @if ($periode)
        <span class="chip">Periode {{ $periode->nama }} · tutup {{ $periode->tanggal_tutup->translatedFormat('d M Y') }}</span>
    @else
        <span class="chip">Tidak ada periode KP yang dibuka</span>
    @endif
</div>

<div class="grid grid-cols-12 gap-4">

    {{-- ===== Fokus utama ===== --}}
    <section class="card-dark relative col-span-12 overflow-hidden p-6 lg:col-span-8">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/5 blur-2xl"></div>
        <div class="relative">
            <p class="text-[13px] font-semibold uppercase tracking-[0.18em] text-zinc-500">Fokus hari ini</p>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-lg">
                    <h2 class="text-2xl font-bold leading-tight tracking-tight text-white">{{ $fokusJudul }}</h2>
                    <p class="mt-2 text-sm text-zinc-400">{{ $fokusKet }}</p>
                </div>
                <p class="text-6xl font-bold leading-none tracking-tight text-white">{{ $fokusAngka }}</p>
            </div>

            <div class="mt-6 grid gap-2 sm:grid-cols-3">
                <a href="{{ route('dosen.persetujuan.index') }}"
                    class="rounded-xl border border-white/10 bg-white/5 p-3 transition hover:border-white/30 hover:bg-white/10">
                    <p class="text-xs text-zinc-400">Pengajuan wali</p>
                    <p class="mt-1 text-xl font-bold text-white">{{ $persetujuan }}</p>
                </a>
                <a href="{{ route('dosen.konfirmasi.index') }}"
                    class="rounded-xl border border-white/10 bg-white/5 p-3 transition hover:border-white/30 hover:bg-white/10">
                    <p class="text-xs text-zinc-400">Konfirmasi internal</p>
                    <p class="mt-1 text-xl font-bold text-white">{{ $konfirmasi }}</p>
                </a>
                <a href="{{ route('dosen.bimbingan.index') }}"
                    class="rounded-xl border border-white/10 bg-white/5 p-3 transition hover:border-white/30 hover:bg-white/10">
                    <p class="text-xs text-zinc-400">Bimbingan aktif</p>
                    <p class="mt-1 text-xl font-bold text-white">{{ $bimbingan }}</p>
                </a>
            </div>

            <a href="{{ route($fokusRoute) }}" class="btn-light mt-6">
                {{ $fokusAngka > 0 ? 'Tindaklanjuti sekarang' : 'Buka halaman' }} →
            </a>
        </div>
    </section>

    {{-- ===== Peran & kapasitas kuota ===== --}}
    <section class="card col-span-12 lg:col-span-4">
        <h2 class="card-title">Peran Anda</h2>
        <ul class="mt-4 space-y-3">
            <li class="flex items-center gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-zinc-100 text-xs font-bold text-zinc-700">W</span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-medium">Dosen wali</span><span class="k">{{ $waliCount }} mahasiswa binaan</span></span>
            </li>
            <li class="flex items-center gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-zinc-100 text-xs font-bold text-zinc-700">K</span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-medium">Pembuka kuota internal</span><span class="k">{{ $kuota->count() }} topik diterbitkan</span></span>
            </li>
            <li class="flex items-center gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-zinc-100 text-xs font-bold text-zinc-700">P</span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-medium">Pembimbing lapangan</span><span class="k">{{ $bimbingan }} KP aktif</span></span>
            </li>
        </ul>
        <div class="mt-5 rounded-xl bg-zinc-50 p-4">
            <div class="flex items-end justify-between gap-2">
                <div>
                    <p class="k">Sisa kursi topik Anda</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight">{{ $sisaKursi }} <span class="text-sm font-normal text-zinc-500">/ {{ $totalKursi }}</span></p>
                </div>
                <span class="pill bg-white text-zinc-700 ring-1 ring-zinc-200">{{ $persenKursi }}%</span>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-200">
                <div class="h-full rounded-full bg-zinc-900" style="width: {{ $persenKursi }}%"></div>
            </div>
        </div>
    </section>

    {{-- ===== Ringkasan angka ===== --}}
    @php
        $stat = [
            ['Persetujuan wali', $persetujuan, 'Pengajuan & revisi menunggu', $persetujuan > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-zinc-100 text-zinc-600', 'dosen.persetujuan.index'],
            ['Konfirmasi internal', $konfirmasi, 'Topik Anda perlu diputuskan', $konfirmasi > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-zinc-100 text-zinc-600', 'dosen.konfirmasi.index'],
            ['Mahasiswa bimbingan', $bimbingan, 'Sedang menjalani KP', 'bg-zinc-100 text-zinc-700', 'dosen.bimbingan.index'],
            ['Topik internal', $kuota->count(), $sisaKursi.' kursi masih tersedia', 'bg-zinc-100 text-zinc-700', 'dosen.kuota.index'],
        ];
    @endphp
    @foreach ($stat as [$label, $angka, $keterangan, $warna, $route])
        <a href="{{ route($route) }}" class="card group col-span-6 transition hover:border-zinc-900 lg:col-span-3">
            <div class="flex items-start justify-between gap-2">
                <span class="pill {{ $warna }}">{{ $label }}</span>
                <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span>
            </div>
            <p class="mt-4 text-3xl font-bold tracking-tight">{{ $angka }}</p>
            <p class="k mt-1">{{ $keterangan }}</p>
        </a>
    @endforeach

    {{-- ===== Tugas yang menunggu ===== --}}
    <section class="card col-span-12 lg:col-span-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 class="card-title">Persetujuan mahasiswa wali</h2>
                <p class="k mt-0.5">Pengajuan masuk dan hasil revisi</p>
            </div>
            <a href="{{ route('dosen.persetujuan.index') }}" class="back">Semua →</a>
        </div>
        <div class="divide-y divide-zinc-100">
            @forelse ($persetujuanList as $p)
                <a href="{{ route('dosen.persetujuan.show', $p) }}"
                    class="group -mx-2 flex items-center gap-3 rounded-xl px-2 py-3 transition hover:bg-zinc-50">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-zinc-900 text-xs font-bold text-white">{{ $inisial($p->mahasiswa->user->name) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="truncate text-sm font-semibold">{{ $p->mahasiswa->user->name }}</span>
                            <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                        </span>
                        <span class="mt-0.5 block truncate text-[13px] text-zinc-500">{{ $p->judul_usulan }} · {{ $p->kuota->pembuka() }}</span>
                    </span>
                    <span class="shrink-0 text-zinc-300 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span>
                </a>
            @empty
                <div class="rounded-xl bg-zinc-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-zinc-700">Tidak ada pengajuan yang menunggu.</p>
                    <p class="k mt-1">Semua mahasiswa binaan sudah ditindaklanjuti.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="card col-span-12 lg:col-span-6">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 class="card-title">Konfirmasi KP internal</h2>
                <p class="k mt-0.5">Mahasiswa memilih topik kuota Anda</p>
            </div>
            <a href="{{ route('dosen.konfirmasi.index') }}" class="back">Semua →</a>
        </div>
        <div class="divide-y divide-zinc-100">
            @forelse ($konfirmasiList as $p)
                <a href="{{ route('dosen.konfirmasi.show', $p) }}"
                    class="group -mx-2 flex items-center gap-3 rounded-xl px-2 py-3 transition hover:bg-zinc-50">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-zinc-900 text-xs font-bold text-white">{{ $inisial($p->mahasiswa->user->name) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ $p->mahasiswa->user->name }}</span>
                        <span class="mt-0.5 block truncate text-[13px] text-zinc-500">{{ $p->kuota->judul }} · {{ $p->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="shrink-0 text-zinc-300 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span>
                </a>
            @empty
                <div class="rounded-xl bg-zinc-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-zinc-700">Belum ada yang perlu dikonfirmasi.</p>
                    <p class="k mt-1">Pengajuan internal akan muncul setelah disetujui dosen wali.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- ===== Kuota & bimbingan ===== --}}
    <section class="card col-span-12 lg:col-span-7">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 class="card-title">Topik kuota internal saya</h2>
                <p class="k mt-0.5">Kapasitas dan status publikasi</p>
            </div>
            <a href="{{ route('dosen.kuota.index') }}" class="back">Kelola →</a>
        </div>
        @forelse ($kuota as $k)
            @php
                $persen = $k->jumlah_kuota > 0 ? min(100, (int) round($k->kuota_terisi / $k->jumlah_kuota * 100)) : 0;
                $statusKuota = match ($k->status) {
                    'dipublikasikan' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                    'ditutup' => 'bg-zinc-100 text-zinc-600',
                    default => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                };
            @endphp
            <div class="flex items-center gap-4 border-t border-zinc-100 py-3 first:border-0 first:pt-0">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="truncate text-sm font-semibold">{{ $k->judul }}</p>
                        <span class="pill {{ $statusKuota }}">{{ ucfirst($k->status) }}</span>
                    </div>
                    <p class="k mt-0.5">{{ strtoupper($k->mode) }} · {{ $k->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $k->tanggal_selesai?->translatedFormat('d M Y') }}</p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                        <div class="h-full rounded-full bg-zinc-900" style="width: {{ $persen }}%"></div>
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-lg font-bold leading-none">{{ $k->sisa() }}<span class="text-xs font-normal text-zinc-500">/{{ $k->jumlah_kuota }}</span></p>
                    <p class="k mt-1">sisa kursi</p>
                </div>
            </div>
        @empty
            <div class="rounded-xl bg-zinc-50 px-4 py-6 text-center">
                <p class="text-sm font-medium text-zinc-700">Anda belum membuka topik KP internal.</p>
                <p class="k mt-1">Tambahkan kuota saat periode pendaftaran dibuka.</p>
            </div>
        @endforelse
    </section>

    <section class="card col-span-12 lg:col-span-5">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 class="card-title">Mahasiswa bimbingan</h2>
                <p class="k mt-0.5">Perlu monev, tugas, atau nilai</p>
            </div>
            <a href="{{ route('dosen.bimbingan.index') }}" class="back">Semua →</a>
        </div>
        <div class="divide-y divide-zinc-100">
            @forelse ($bimbinganList as $p)
                <a href="{{ route('dosen.bimbingan.show', $p) }}"
                    class="group -mx-2 flex items-center gap-3 rounded-xl px-2 py-3 transition hover:bg-zinc-50">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-zinc-100 text-xs font-bold text-zinc-700">{{ $inisial($p->mahasiswa->user->name) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ $p->mahasiswa->user->name }}</span>
                        <span class="mt-0.5 block truncate text-[13px] text-zinc-500">{{ $p->judul_usulan }}</span>
                    </span>
                    <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                </a>
            @empty
                <div class="rounded-xl bg-zinc-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-zinc-700">Belum ada mahasiswa yang dibimbing.</p>
                    <p class="k mt-1">Daftar bimbingan muncul setelah KP diterima.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- ===== Notifikasi ===== --}}
    <section class="card col-span-12">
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
