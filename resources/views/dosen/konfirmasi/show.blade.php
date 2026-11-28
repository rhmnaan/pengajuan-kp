@extends('layouts.app')
@section('title', 'Konfirmasi Mahasiswa Internal')
@section('content')
@php
    $m = $pengajuan->mahasiswa;
    $kuota = $pengajuan->kuota;
@endphp
<a href="{{ route('dosen.konfirmasi.index') }}" class="back">← Konfirmasi internal</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP internal · {{ $kuota->judul }}</p>
        <h1 class="page-title">{{ $m->user->name }} <span class="font-medium text-zinc-400">· {{ $m->nim }}</span></h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="grid items-start gap-3 text-sm lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (['Semester' => $m->semester, 'SKS lulus' => $m->sks_lulus, 'IPK' => $m->ipk, 'No. HP' => $m->no_hp ?? '-'] as $label => $val)
                <div class="card p-4"><p class="k">{{ $label }}</p><p class="mt-0.5 truncate text-xl font-bold tracking-tight">{{ $val }}</p></div>
            @endforeach
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Isi pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">Judul usulan</dt><dd class="font-medium">{{ $pengajuan->judul_usulan }}</dd>
                <dt class="k">Periode</dt><dd class="font-medium">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                @if ($pengajuan->alasan_memilih)<dt class="k">Alasan memilih</dt><dd>{{ $pengajuan->alasan_memilih }}</dd>@endif
                @if ($pengajuan->rencana_kegiatan)<dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan }}</dd>@endif
                <dt class="k">Keahlian</dt><dd>{{ $m->keahlian ?? '-' }}</dd>
                <dt class="k">Dosen wali</dt><dd>{{ $m->dosenWali?->user?->name ?? '-' }}</dd>
            </dl>
            <h3 class="mt-5 mb-2 font-semibold">Berkas</h3>
            <div class="grid gap-2 sm:grid-cols-2">
                @forelse ($pengajuan->berkas as $b)
                    <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0"><span class="block truncate font-medium">{{ $b->nama_file }}</span><span class="k">{{ strtoupper($b->jenis) }}</span></span>
                    </a>
                @empty
                    <p class="text-zinc-500">Tidak ada berkas.</p>
                @endforelse
            </div>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Riwayat persetujuan</h2>
            <div class="space-y-2">
                @forelse ($pengajuan->persetujuanTerkini() as $s)
                    <div class="flex flex-wrap items-start justify-between gap-2 rounded-xl bg-zinc-50 p-3">
                        <div>
                            <p class="font-semibold">{{ \App\Models\Persetujuan::PERAN_LABEL[$s->peran] ?? $s->peran }} · {{ $s->user?->name }}</p>
                            @if ($s->catatan)<p class="mt-1 text-zinc-700">{{ $s->catatan }}</p>@endif
                        </div>
                        <span class="chip {{ $s->keputusan === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ ucfirst($s->keputusan) }} · {{ $s->diputuskan_at?->format('d M Y') }}</span>
                    </div>
                @empty
                    <p class="text-zinc-500">Belum ada.</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        <section class="card">
            <h2 class="card-title mb-3">Topik dipilih</h2>
            <p class="font-semibold">{{ $kuota->judul }}</p>
            @if ($kuota->deskripsi)<p class="mt-1 text-zinc-600">{{ $kuota->deskripsi }}</p>@endif
            <dl class="mt-3 grid grid-cols-2 gap-2">
                <div><dt class="k">Sisa kuota</dt><dd class="font-semibold">{{ $kuota->sisa() }} / {{ $kuota->jumlah_kuota }}</dd></div>
                <div><dt class="k">Mode</dt><dd class="font-semibold capitalize">{{ $kuota->mode }}</dd></div>
            </dl>
        </section>

        @if ($pengajuan->status === 'disetujui_wali')
            <section class="card">
                <h2 class="card-title mb-1">Terima mahasiswa</h2>
                <p class="k mb-3">Kuota berkurang 1. Anda menjadi pembimbing lapangan, dosen wali menjadi dosen pembimbing.</p>
                <form method="POST" action="{{ route('dosen.konfirmasi.terima', $pengajuan) }}" class="space-y-3">
                    @csrf
                    <textarea name="catatan" rows="2" class="input" placeholder="Catatan (opsional)"></textarea>
                    <button class="btn-dark w-full" @disabled($kuota->sisa() < 1)>Terima mahasiswa</button>
                    @if ($kuota->sisa() < 1)<p class="text-sm text-red-600">Kuota topik ini penuh.</p>@endif
                </form>
            </section>
            <section class="card">
                <h2 class="card-title mb-1">Tolak</h2>
                <p class="k mb-3">Mahasiswa akan diminta memilih topik/kuota lain.</p>
                <form method="POST" action="{{ route('dosen.konfirmasi.tolak', $pengajuan) }}" class="space-y-3">
                    @csrf
                    <textarea name="catatan" rows="3" class="input" placeholder="Alasan penolakan" required>{{ old('catatan') }}</textarea>
                    <button class="btn-danger w-full">Tolak pengajuan</button>
                </form>
            </section>
        @else
            <section class="card">
                <p class="text-zinc-600">Pengajuan ini sudah diputuskan.</p>
            </section>
        @endif
    </aside>
</div>
@endsection
