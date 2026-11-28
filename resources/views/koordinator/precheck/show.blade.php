@extends('layouts.app')

@section('title', 'Tinjau Laporan KP')
@section('content')
@php
    $boleh = in_array($pengajuan->status, ['berjalan', 'penyusunan_laporan'], true)
        && $pengajuan->precheck_status !== 'lengkap'
        && $laporan->isNotEmpty();
@endphp
<a href="{{ route('koordinator.precheck.index') }}" class="back">← Daftar laporan</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }}</p>
        <h1 class="page-title">{{ $pengajuan->judul_usulan }}</h1>
        <p class="mt-1 text-sm text-zinc-600">{{ $pengajuan->mahasiswa->user->name }} · {{ $pengajuan->mahasiswa->nim }}</p>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Laporan yang diunggah</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @forelse ($laporan as $b)
                    <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $b->nama_file }}</span>
                            <span class="k">{{ strtoupper($b->jenis) }} · {{ $b->ukuran }} KB · {{ $b->created_at->format('d M Y') }}</span>
                        </span>
                    </a>
                @empty
                    <p class="text-zinc-500">Mahasiswa belum mengunggah laporan.</p>
                @endforelse
            </div>
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Data pelaksanaan KP</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">Periode</dt><dd class="font-medium">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                <dt class="k">Pembimbing lapangan</dt><dd>{{ $pengajuan->pembimbingLapangan?->name ?? 'Belum ditetapkan' }}</dd>
                <dt class="k">Dosen pembimbing</dt><dd>{{ $pengajuan->dosenPembimbing?->user?->name ?? 'Belum ditetapkan' }}</dd>
                <dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan ?? '-' }}</dd>
            </dl>
        </section>

        @if ($pengajuan->precheck_status === 'perlu_perbaikan')
            <section class="rounded-2xl border border-red-200 bg-white p-5 text-sm">
                <p class="font-semibold text-red-700">Catatan perbaikan sebelumnya</p>
                <p class="mt-1 text-zinc-700">{{ $pengajuan->precheck_catatan }}</p>
            </section>
        @endif
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        <section class="card">
            <p class="k">Hasil pre-check saat ini</p>
            @if ($pengajuan->precheck_status === 'lengkap')
                <p class="mt-2 pill bg-emerald-100 text-emerald-800">Lengkap · lanjut seminar</p>
            @elseif ($pengajuan->precheck_status === 'perlu_perbaikan')
                <p class="mt-2 pill bg-red-100 text-red-700">Perlu perbaikan</p>
            @else
                <p class="mt-2 pill bg-amber-100 text-amber-800">Menunggu pre-check</p>
            @endif
        </section>

        @if ($boleh)
            <form method="POST" action="{{ route('koordinator.precheck.lengkap', $pengajuan) }}" class="card-dark space-y-3">
                @csrf
                <h2 class="text-base font-semibold text-white">Laporan lengkap</h2>
                <p class="text-[13px] text-zinc-400">Mahasiswa dapat melanjutkan ke presentasi/seminar KP.</p>
                <button class="btn-light w-full">Nyatakan lengkap</button>
            </form>
            <form method="POST" action="{{ route('koordinator.precheck.perbaikan', $pengajuan) }}" class="card space-y-3">
                @csrf
                <h2 class="card-title">Perlu perbaikan</h2>
                <label for="catatan" class="label">Catatan untuk mahasiswa</label>
                <textarea id="catatan" name="catatan" rows="4" required maxlength="1000" placeholder="Tuliskan bagian laporan yang harus diperbaiki..." class="input"></textarea>
                <button class="btn-ghost w-full text-red-700 hover:border-red-300 hover:bg-red-50">Kirim catatan perbaikan</button>
            </form>
        @else
            <div class="card text-zinc-500">
                {{ $pengajuan->precheck_status === 'lengkap' ? 'Laporan ini sudah dinyatakan lengkap.' : 'Laporan ini tidak sedang dalam tahap pre-check.' }}
            </div>
        @endif
    </aside>
</div>
@endsection
