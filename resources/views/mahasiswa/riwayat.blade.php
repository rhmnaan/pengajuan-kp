@extends('layouts.app')
@section('title', 'Riwayat Pengajuan')
@section('content')
@php
    $warnaTitik = ['emerald' => 'bg-emerald-600', 'red' => 'bg-red-600', 'amber' => 'bg-amber-500', 'zinc' => 'bg-zinc-400'];
    $warnaJudul = ['emerald' => 'text-zinc-900', 'red' => 'text-red-700', 'amber' => 'text-amber-800', 'zinc' => 'text-zinc-900'];
    $tab = [
        'semua' => "Semua ({$total})",
        'diproses' => 'Diproses ('.($jumlah['diproses'] ?? 0).')',
        'ditolak' => 'Ditolak ('.($jumlah['ditolak'] ?? 0).')',
        'diterima' => 'Diterima ('.($jumlah['diterima'] ?? 0).')',
    ];
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="k">Semua pengajuan KP Anda beserta perjalanannya</p>
        <h1 class="page-title">Riwayat pengajuan</h1>
    </div>
    @if ($bisaDaftar)
        <a href="{{ route('mahasiswa.kuota') }}" class="btn-dark">Daftar ke tempat lain →</a>
    @endif
</div>

<div class="mb-4 flex gap-1 overflow-x-auto rounded-xl border border-zinc-200 bg-white p-1 text-sm font-medium" style="width: fit-content; max-width: 100%">
    @foreach ($tab as $key => $label)
        <a href="{{ route('mahasiswa.riwayat', $key === 'semua' ? [] : ['filter' => $key]) }}"
           class="whitespace-nowrap rounded-lg px-3.5 py-1.5 {{ $filter === $key ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    {{-- ===== Satu kartu per pengiriman ===== --}}
    <div class="space-y-3 lg:col-span-2">
        @forelse ($pengajuan as $k)
            @php
                $p = $k['pengajuan'];
                $kuotaK = $k['kuota'];
            @endphp
            <article class="card {{ $k['kelompok'] === 'ditolak' ? 'border-red-200' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="k">
                            KP {{ $kuotaK?->jenis ?? $p->jenis }}{{ $kuotaK ? ' · '.$kuotaK->judul : '' }}
                            @if ($k['jumlah'] > 1) · pengiriman ke-{{ $k['ke'] }} @endif
                        </p>
                        <h2 class="mt-0.5 text-lg font-bold tracking-tight">{{ $kuotaK?->pembuka() ?? 'Tempat tidak tercatat' }}</h2>
                        @if ($k['judul'] || $k['mulai'])
                            <p class="text-sm text-zinc-600">
                                {{ $k['judul'] }}{{ $k['judul'] && $k['mulai'] ? ' · ' : '' }}{{ $k['mulai'] ? $k['mulai']->translatedFormat('d M Y').' – '.$k['selesai']?->translatedFormat('d M Y') : '' }}
                            </p>
                        @endif
                    </div>
                    <span class="pill {{ $k['warna'] }}">{{ $k['label'] }}</span>
                </div>

                <ol class="relative mt-5 space-y-4 border-l-2 border-zinc-200 pl-5 text-sm">
                    @foreach ($k['event'] as $ev)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $warnaTitik[$ev['warna']] }}"></span>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <p class="font-semibold {{ $warnaJudul[$ev['warna']] }}">{{ $ev['judul'] }}</p>
                                <p class="k">{{ $ev['tanggal']->translatedFormat('d M Y, H:i') }}</p>
                            </div>
                            @if ($ev['ket'])<p class="text-zinc-500">{{ $ev['ket'] }}</p>@endif
                            @if ($ev['catatan'])
                                <p class="mt-1 rounded-lg px-3 py-2 {{ $ev['warna'] === 'red' ? 'bg-red-50 text-red-900' : ($ev['warna'] === 'amber' ? 'bg-amber-50 text-amber-900' : 'bg-zinc-100 text-zinc-700') }}">"{{ $ev['catatan'] }}"</p>
                            @endif
                            @if ($ev['file'] || $ev['link'])
                                <div class="mt-1.5 flex flex-wrap gap-2">
                                    @if ($ev['link'])<a href="{{ $ev['link'] }}" target="_blank" class="text-xs font-semibold underline underline-offset-4">Lihat surat</a>@endif
                                    @if ($ev['file'])<a href="{{ asset('storage/'.$ev['file']) }}" target="_blank" class="text-xs font-semibold underline underline-offset-4">Lihat berkas</a>@endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                    @if ($k['kelompok'] === 'diproses' && $k['terakhir'])
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1 h-3 w-3 animate-pulse rounded-full bg-zinc-300 ring-4 ring-white"></span>
                            <p class="text-zinc-500">Sekarang: {{ $p->statusLabel() }}</p>
                        </li>
                    @endif
                </ol>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 pt-3">
                    <p class="k">
                        @if ($k['tolak']?->jenis_tolak === 'tempat') {{ $kuotaK?->pembuka() }} tidak bisa dipilih untuk pengajuan ini.
                        @elseif ($k['tolak']) Isian diperbaiki lalu dikirim ulang.
                        @elseif ($p->ditolak()) 🔒 {{ $kuotaK?->pembuka() }} tidak bisa dipilih lagi.
                        @elseif ($k['kelompok'] === 'diterima') Anda menjalankan KP di tempat ini.
                        @else Pengajuan masih berjalan.
                        @endif
                    </p>
                    @if ($k['terakhir'])
                        <a href="{{ route('mahasiswa.pengajuan.show', $p) }}" class="btn-ghost px-3 py-1.5">Detail pengajuan</a>
                    @endif
                </div>
            </article>
        @empty
            <section class="card py-12 text-center">
                <p class="text-lg font-semibold">{{ $filter === 'semua' ? 'Belum ada pengajuan' : 'Tidak ada pengajuan di kategori ini' }}</p>
                <p class="k mt-1">Setiap pengajuan KP dan perjalanannya (disetujui, ditolak, diterima) akan tercatat di sini.</p>
            </section>
        @endforelse
    </div>

    {{-- ===== Ringkasan ===== --}}
    <aside class="space-y-3 lg:sticky lg:top-20">
        <section class="card-dark">
            <p class="text-[13px] text-zinc-400">Tempat terkunci</p>
            <p class="mt-1 text-4xl font-bold tracking-tight text-white">{{ $tempatTerkunci->count() }}</p>
            @if ($tempatTerkunci->isNotEmpty())
                <ul class="mt-3 space-y-1.5 text-sm">
                    @foreach ($tempatTerkunci as [$nama, $jenis])
                        <li class="flex justify-between gap-2 border-t border-white/10 pt-1.5"><span class="text-white">{{ $nama }}</span><span class="text-zinc-400">{{ $jenis }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-zinc-400">Pernah menolak Anda, tidak ditampilkan lagi di daftar kuota.</p>
            @else
                <p class="mt-2 text-sm text-zinc-400">Semua tempat masih bisa dipilih.</p>
            @endif
        </section>

        <section class="card text-sm">
            <p class="card-title">Mendaftar lagi</p>
            @if ($aktif && ! in_array($aktif->status, \App\Models\PengajuanKp::STATUS_BISA_DIUBAH, true))
                <p class="mt-1 text-zinc-600">Pengajuan Anda masih diproses (<b>{{ $aktif->statusLabel() }}</b>). Anda bisa mendaftar lagi setelah ada keputusan diterima atau ditolak.</p>
            @elseif ($aktif)
                <p class="mt-1 text-zinc-600">Anda punya pengajuan berstatus <b>{{ $aktif->statusLabel() }}</b> yang bisa dilanjutkan.</p>
                <a href="{{ route('mahasiswa.pengajuan.show', $aktif) }}" class="btn-ghost mt-3">Lanjutkan</a>
            @elseif ($bisaDaftar)
                <p class="mt-1 text-zinc-600">Tidak ada pengajuan yang sedang diproses. Anda bisa mendaftar ke tempat lain.</p>
            @else
                <p class="mt-1 text-zinc-600">Anda tidak perlu mendaftar lagi (sudah diterima KP atau belum memenuhi prasyarat).</p>
            @endif
        </section>
    </aside>
</div>
@endsection
