@extends('layouts.app')

@section('title', 'Detail Pengajuan KP')
@section('content')
@php
    $semua = array_keys(\App\Models\PengajuanKp::STATUS_LABEL);
    $posisi = array_search($pengajuan->status, $semua);
    $revisi = $pengajuan->status === 'revisi';
@endphp
<a href="{{ route('koordinator.pengajuan.index') }}" class="back">← Monitoring pengajuan</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }} · {{ $pengajuan->kuota->periode?->nama ?? '-' }}</p>
        <h1 class="page-title">{{ $pengajuan->judul_usulan }}</h1>
        <p class="mt-1 text-sm text-zinc-600">{{ $pengajuan->mahasiswa->user->name }} · {{ $pengajuan->mahasiswa->nim }}</p>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<section class="card mb-3">
    <ol class="grid gap-1.5" style="grid-template-columns: repeat({{ count(\App\Models\PengajuanKp::LANGKAH) }}, minmax(0, 1fr))">
        @foreach (\App\Models\PengajuanKp::LANGKAH as $key => $label)
            @php $sudah = $posisi !== false && $posisi >= array_search($key, $semua) && ! $revisi; @endphp
            <li>
                <div class="h-2 rounded-full {{ $sudah ? 'bg-zinc-900' : 'bg-zinc-200' }}"></div>
                <p class="mt-1.5 truncate text-[11px] sm:text-xs {{ $sudah ? 'font-semibold text-zinc-900' : 'text-zinc-400' }}">{{ $label }}</p>
            </li>
        @endforeach
    </ol>
</section>

@if ($revisi || $pengajuan->precheck_status === 'perlu_perbaikan')
    <div class="mb-3 rounded-2xl border border-red-200 bg-white p-5 text-sm">
        <p class="font-semibold text-red-700">
            {{ $revisi ? 'Pengajuan dikembalikan oleh dosen wali' : 'Laporan perlu perbaikan' }}
        </p>
        @if ($revisi)
            @php $tolak = $pengajuan->persetujuan->where('keputusan', 'ditolak')->sortByDesc('diputuskan_at')->first(); @endphp
            <p class="mt-1 text-zinc-700">Catatan: {{ $tolak?->catatan }}</p>
        @else
            <p class="mt-1 text-zinc-700">Catatan: {{ $pengajuan->precheck_catatan }}</p>
        @endif
    </div>
@endif

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[11rem_minmax(0,1fr)]">
                <dt class="k">Mahasiswa</dt><dd class="font-medium">{{ $pengajuan->mahasiswa->user->name }} · {{ $pengajuan->mahasiswa->nim }}</dd>
                <dt class="k">Prodi / Semester</dt><dd>{{ $pengajuan->mahasiswa->prodi }} · Semester {{ $pengajuan->mahasiswa->semester }}</dd>
                <dt class="k">Jenis KP</dt><dd class="capitalize">{{ $pengajuan->jenis }}</dd>
                <dt class="k">Tujuan</dt><dd>{{ $pengajuan->kuota->pembuka() }} — {{ $pengajuan->kuota->judul }}</dd>
                <dt class="k">Periode KP</dt><dd>{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                <dt class="k">Dosen pembimbing</dt><dd>{{ $pengajuan->dosenPembimbing?->user?->name ?? 'Belum ditetapkan' }}</dd>
                <dt class="k">Pembimbing lapangan</dt><dd>{{ $pengajuan->pembimbingLapangan?->name ?? 'Belum ditetapkan' }}</dd>
                @if ($pengajuan->rencana_kegiatan)
                    <dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan }}</dd>
                @endif
                @if ($pengajuan->alasan_memilih)
                    <dt class="k">Alasan memilih</dt><dd>{{ $pengajuan->alasan_memilih }}</dd>
                @endif
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Riwayat persetujuan</h2>
            <ol class="relative space-y-4 border-l-2 border-zinc-200 pl-5 text-sm">
                @forelse ($pengajuan->persetujuan->sortBy('diputuskan_at') as $p)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $p->keputusan === 'disetujui' ? 'bg-zinc-900' : 'bg-red-600' }}"></span>
                        <div class="flex flex-wrap justify-between gap-2">
                            <p><b>{{ \App\Models\Persetujuan::PERAN_LABEL[$p->peran] ?? $p->peran }}</b> · {{ $p->user->name }}</p>
                            <p class="k">{{ $p->diputuskan_at->format('d M Y H:i') }}</p>
                        </div>
                        <p class="capitalize {{ $p->keputusan === 'disetujui' ? 'text-emerald-700' : 'text-red-700' }}">{{ $p->keputusan }}</p>
                        @if ($p->catatan)<p class="mt-1 rounded-lg bg-zinc-100 px-3 py-2 text-zinc-600">{{ $p->catatan }}</p>@endif
                    </li>
                @empty
                    <li class="text-zinc-500">Belum ada keputusan.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <aside class="space-y-3 text-sm">
        <section class="card">
            <h2 class="card-title mb-3">Berkas</h2>
            @forelse ($pengajuan->berkas as $b)
                <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="mb-2 flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $b->nama_file }}</span><span class="k">{{ strtoupper($b->jenis) }} · {{ $b->ukuran }} KB</span></span>
                </a>
            @empty
                <p class="text-zinc-500">Tidak ada berkas.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Pre-check laporan</h2>
            @if ($pengajuan->precheck_status)
                <span class="pill {{ $pengajuan->precheck_status === 'lengkap' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                    {{ $pengajuan->precheck_status === 'lengkap' ? 'Lengkap' : 'Perlu perbaikan' }}
                </span>
                @if ($pengajuan->precheck_catatan)
                    <p class="k mt-2">{{ $pengajuan->precheck_catatan }}</p>
                @endif
            @else
                <p class="text-zinc-500">Belum ada pre-check laporan.</p>
            @endif
            <a href="{{ route('koordinator.precheck.show', $pengajuan) }}" class="btn-ghost mt-3 w-full py-2 text-xs">Lihat laporan →</a>
        </section>

        @if ($nilaiAkhir)
            <section class="card-dark">
                <h2 class="mb-3 font-semibold text-white">Nilai akhir</h2>
                <p class="text-3xl font-bold text-white">{{ $nilaiAkhir->nilai_angka }}</p>
                <p class="text-zinc-400">Huruf {{ $nilaiAkhir->nilai_huruf }} · {{ str_replace('_', ' ', $nilaiAkhir->status_verifikasi) }}</p>
                <a href="{{ route('koordinator.verifikasi.show', $pengajuan) }}" class="btn-light mt-3 w-full py-2 text-xs">Rincian nilai →</a>
            </section>
        @endif

        @if ($pengajuan->jenis === 'eksternal' && $pengajuan->suratPengantar->isNotEmpty())
            <section class="card">
                <h2 class="card-title mb-3">Surat pengantar</h2>
                @foreach ($pengajuan->suratPengantar->sortByDesc('id') as $s)
                    <div class="border-b border-zinc-100 py-2 last:border-0">
                        <p class="font-medium">{{ $s->instansi->nama }}</p>
                        <p class="k">{{ str_replace('_', ' ', $s->status) }} · Balasan: {{ $s->balasan }}</p>
                    </div>
                @endforeach
            </section>
        @endif
    </aside>
</div>
@endsection
