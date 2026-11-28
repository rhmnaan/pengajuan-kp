@extends('layouts.app')

@section('title', 'Tinjau Pengajuan Masuk')
@section('content')
@php
    $p = $surat->pengajuan;
    $m = $p?->mahasiswa;
@endphp
<a href="{{ route('instansi.pengajuan.index') }}" class="back">← Pengajuan masuk</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">Surat pengantar · {{ $surat->nomor_surat ?: 'Tanpa nomor' }}</p>
        <h1 class="page-title">{{ $m?->user?->name ?? 'Mahasiswa' }}</h1>
    </div>
    @if ($surat->balasan === 'diterima')
        <span class="pill bg-emerald-100 text-emerald-800">Diterima</span>
    @elseif ($surat->balasan === 'ditolak')
        <span class="pill bg-red-100 text-red-700">Ditolak</span>
    @else
        <span class="pill bg-amber-100 text-amber-800">Menunggu balasan</span>
    @endif
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">NIM</dt><dd class="font-medium">{{ $m?->nim ?? '-' }}</dd>
                <dt class="k">Prodi</dt><dd class="font-medium">{{ $m?->prodi ?? '-' }}</dd>
                <dt class="k">Judul usulan</dt><dd class="font-medium">{{ $p?->judul_usulan ?? '-' }}</dd>
                <dt class="k">Posisi KP</dt><dd class="font-medium">{{ $p?->kuota?->judul ?? '-' }}</dd>
                <dt class="k">Periode</dt><dd>{{ optional($p?->tanggal_mulai)->format('d M Y') }} – {{ optional($p?->tanggal_selesai)->format('d M Y') }}</dd>
                <dt class="k">Dosen wali</dt><dd>{{ $m?->dosenWali?->user?->name ?? '-' }}</dd>
                <dt class="k">Status pengajuan</dt><dd>{{ $p?->statusLabel() ?? '-' }}</dd>
            </dl>
            @if ($p?->rencana_kegiatan)
                <h3 class="mt-5 mb-1 font-semibold">Rencana kegiatan</h3>
                <p class="text-sm text-zinc-700">{{ $p->rencana_kegiatan }}</p>
            @endif
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Surat pengantar</h2>
            <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-sm leading-relaxed text-zinc-700">
                <p>Kepada Yth. Pimpinan <b class="text-zinc-900">{{ $instansi->nama }}</b></p>
                <p class="mt-2">Dengan hormat, kami mengajukan mahasiswa berikut untuk melaksanakan Kerja Praktik di instansi Bapak/Ibu:</p>
                <p class="mt-2">Nama: <b>{{ $m?->user?->name ?? '-' }}</b> · NIM: {{ $m?->nim ?? '-' }} · Prodi: {{ $m?->prodi ?? '-' }}</p>
                <p>Waktu: {{ optional($p?->tanggal_mulai)->format('d M Y') }} s.d. {{ optional($p?->tanggal_selesai)->format('d M Y') }}</p>
            </div>
            <p class="k mt-3">Status surat: <span class="capitalize">{{ str_replace('_', ' ', $surat->status) }}</span> · dibuat {{ $surat->created_at->format('d M Y H:i') }}</p>
            @if ($surat->file_resmi)
                <a href="{{ asset('storage/' . $surat->file_resmi) }}" target="_blank" class="btn-ghost mt-3">Unduh surat resmi</a>
            @endif
            @if ($surat->file_balasan)
                <a href="{{ asset('storage/' . $surat->file_balasan) }}" target="_blank" class="btn-ghost mt-3">Lihat surat balasan mahasiswa</a>
            @endif
            @if ($surat->catatan_balasan)
                <div class="mt-3 rounded-xl bg-zinc-100 p-3 text-sm text-zinc-700">
                    <p class="font-semibold">Catatan balasan</p>
                    <p class="mt-1">{{ $surat->catatan_balasan }}</p>
                </div>
            @endif
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Berkas pendukung</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @forelse ($p?->berkas ?? [] as $b)
                    <a href="{{ asset('storage/' . $b->path) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $b->nama_file }}</span>
                            <span class="k">{{ strtoupper($b->jenis) }} · {{ $b->ukuran }} KB</span>
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-zinc-500">Tidak ada berkas.</p>
                @endforelse
            </div>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Riwayat persetujuan</h2>
            <div class="space-y-2 text-sm">
                @forelse ($p?->persetujuanTerkini() ?? [] as $persetujuan)
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="font-medium">{{ \App\Models\Persetujuan::PERAN_LABEL[$persetujuan->peran] ?? $persetujuan->peran }} · {{ $persetujuan->user->name }}</p>
                        <p class="k mt-1">{{ $persetujuan->diputuskan_at->format('d M Y H:i') }} · {{ $persetujuan->keputusan }}</p>
                        @if ($persetujuan->catatan)<p class="mt-1 text-zinc-700">{{ $persetujuan->catatan }}</p>@endif
                    </div>
                @empty
                    <p class="text-zinc-500">Belum ada persetujuan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        @if ($surat->balasan === 'menunggu')
            <form method="POST" action="{{ route('instansi.pengajuan.terima', $surat) }}" class="card-dark space-y-3">
                @csrf
                <h2 class="text-base font-semibold text-white">Tandai diterima</h2>
                <textarea name="catatan" rows="2" placeholder="Catatan (opsional)" class="w-full rounded-xl border border-white/15 bg-white/5 px-3.5 py-2.5 text-[15px] text-white placeholder:text-zinc-500 focus:border-white/40 focus:outline-none"></textarea>
                <button class="btn-light w-full">Tandai diterima</button>
            </form>
            <form method="POST" action="{{ route('instansi.pengajuan.tolak', $surat) }}" class="card space-y-3">
                @csrf
                <h2 class="card-title">Tandai ditolak</h2>
                <textarea name="catatan" rows="3" required placeholder="Tulis alasan penolakan" class="input"></textarea>
                <button class="btn-ghost w-full text-red-700 hover:border-red-300 hover:bg-red-50">Tandai ditolak</button>
            </form>
        @else
            <div class="card">
                <p class="font-semibold">Sudah dibalas</p>
                <p class="k mt-1">{{ optional($surat->balasan_at)->format('d M Y H:i') }}</p>
                <a href="{{ route('instansi.pengajuan.index') }}" class="btn-ghost mt-3 w-full">Kembali ke daftar</a>
            </div>
        @endif
        <div class="card text-sm text-zinc-600">
            Surat balasan resmi tetap diunggah oleh mahasiswa, bukan oleh instansi.
        </div>
    </aside>
</div>
@endsection
