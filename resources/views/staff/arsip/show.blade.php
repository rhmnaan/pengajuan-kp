@extends('layouts.app')
@section('title', 'Periksa Berkas KP')
@section('content')
@php
    $m = $pengajuan->mahasiswa;
    $wajib = collect($kelengkapan)->where('wajib', true);
    $lengkap = $wajib->every(fn ($c) => $c['ada']);
    $surat = $pengajuan->suratPengantar->sortByDesc('id')->first();
@endphp
<a href="{{ route('staff.arsip.index', $pengajuan->status === 'selesai' ? ['tab' => 'arsip'] : []) }}" class="back">← Arsip berkas</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">NIM {{ $m->nim }} · KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }}</p>
        <h1 class="page-title">{{ $m->user->name }}</h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-3">Daftar periksa berkas</h2>
            <ul class="divide-y divide-zinc-100">
                @foreach ($kelengkapan as $c)
                    <li class="flex items-center gap-3 py-2.5 text-sm">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full text-xs font-bold {{ $c['ada'] ? 'bg-emerald-600 text-white' : ($c['wajib'] ? 'bg-red-100 text-red-600' : 'bg-zinc-200 text-zinc-500') }}">{{ $c['ada'] ? '✓' : ($c['wajib'] ? '✕' : '–') }}</span>
                        <span class="flex-1"><b>{{ $c['label'] }}</b> <span class="k">· {{ $c['ket'] }}</span></span>
                        @unless ($c['wajib'])<span class="chip">opsional</span>@endunless
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Data KP</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[11rem_minmax(0,1fr)]">
                <dt class="k">Judul</dt><dd class="font-medium">{{ $pengajuan->judul_usulan }}</dd>
                <dt class="k">Periode</dt><dd>{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                <dt class="k">Dosen pembimbing</dt><dd>{{ $pengajuan->dosenPembimbing?->user?->name ?? '-' }}</dd>
                <dt class="k">Pembimbing lapangan</dt><dd>{{ $pengajuan->pembimbingLapangan?->name ?? '-' }}</dd>
                <dt class="k">Logbook</dt><dd>{{ $logbook }} entri</dd>
                @if ($surat)<dt class="k">Surat pengantar</dt><dd>{{ $surat->nomor_surat ?: '-' }} · balasan {{ $surat->balasan }}</dd>@endif
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Berkas</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($pengajuan->berkas as $b)
                    <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0"><span class="block truncate font-medium">{{ $b->nama_file }}</span><span class="k">{{ str_replace('_', ' ', $b->jenis) }} · {{ $b->ukuran }} KB</span></span>
                    </a>
                @endforeach
                @if ($surat)
                    <a href="{{ route('surat.pdf', $surat) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0"><span class="block truncate font-medium">Surat pengantar</span><span class="k">{{ $surat->nomor_surat ?: 'draft' }}</span></span>
                    </a>
                    @if ($surat->file_balasan)
                        <a href="{{ asset('storage/'.$surat->file_balasan) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                            <span class="min-w-0"><span class="block truncate font-medium">Surat balasan instansi</span><span class="k">{{ $surat->balasan }}</span></span>
                        </a>
                    @endif
                @endif
            </div>
        </section>
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        <section class="card">
            <p class="k">Nilai akhir</p>
            <p class="mt-1 text-4xl font-bold tracking-tight">{{ $nilai?->nilai_huruf ?? '-' }} <span class="text-lg text-zinc-500">{{ $nilai ? number_format($nilai->nilai_angka, 2) : '' }}</span></p>
            <p class="k mt-1">SIAKAD: {{ $nilai?->dikirim_siakad_at ? 'terkirim '.\Illuminate\Support\Carbon::parse($nilai->dikirim_siakad_at)->format('d M Y H:i') : 'belum dikirim' }}</p>
        </section>

        @if ($pengajuan->status === 'terverifikasi')
            @if ($lengkap)
                <form method="POST" action="{{ route('staff.arsip.arsipkan', $pengajuan) }}" class="card-dark space-y-3"
                    onsubmit="return confirm('Arsipkan berkas ini dan kirim nilai ke SIAKAD?')">
                    @csrf
                    <h2 class="font-semibold text-white">Arsipkan</h2>
                    <p class="text-sm text-zinc-300">Status menjadi <b>selesai</b> dan nilai dikirim ke SIAKAD. Mahasiswa mendapat notifikasi.</p>
                    <button class="btn-light w-full">Arsipkan & kirim nilai</button>
                </form>
            @else
                <div class="card border-red-200 text-sm text-red-800">
                    Berkas wajib belum lengkap: {{ $wajib->where('ada', false)->pluck('label')->join(', ') }}. Hubungi mahasiswa atau pembimbing terkait.
                </div>
            @endif
        @else
            <div class="card text-sm text-zinc-600">Berkas sudah diarsip. KP selesai.</div>
        @endif
    </aside>
</div>
@endsection
