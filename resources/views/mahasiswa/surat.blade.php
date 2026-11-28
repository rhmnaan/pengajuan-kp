@extends('layouts.app')
@section('title', 'Surat Pengantar')
@section('content')
@php
    $terbit = $surat && in_array($surat->status, ['terbit', 'dikirim'], true);
    $menungguBalasan = in_array($pengajuan->status, ['surat_terbit', 'dikirim_instansi'], true);
    $langkah = [
        ['TTE dosen wali', $surat?->ttd_dosen_wali_at],
        ['TTE Koordinator Prodi', $surat?->ttd_korprodi_at],
        ['Terbit (Dekanat)', $surat?->terbit_at],
        ['Dikirim ke instansi', $surat?->status === 'dikirim' ? ($surat->updated_at) : null],
        ['Balasan instansi', $surat?->balasan_at],
    ];
@endphp
<a href="{{ route('mahasiswa.pengajuan.show', $pengajuan) }}" class="back">← Detail pengajuan</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">Surat pengantar · {{ $surat?->nomor_surat ?: 'belum bernomor' }}</p>
        <h1 class="page-title">{{ $surat?->instansi?->nama ?? 'Belum ada surat' }}</h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

@if (! $surat)
    <section class="card text-sm text-zinc-500">Draft surat dibuat otomatis setelah form pendaftaran dikirim.</section>
@else
<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        {{-- Progres tanda tangan --}}
        <section class="card">
            <h2 class="card-title mb-4">Alur surat</h2>
            <ol class="grid gap-2 sm:grid-cols-5">
                @foreach ($langkah as [$label, $waktu])
                    <li class="rounded-xl p-3 {{ $waktu ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-500' }}">
                        <p class="text-xs font-semibold">{{ $label }}</p>
                        <p class="mt-1 text-[11px] {{ $waktu ? 'text-zinc-300' : '' }}">{{ $waktu ? $waktu->format('d M Y') : 'Belum' }}</p>
                    </li>
                @endforeach
            </ol>
            @if ($surat->balasan !== 'menunggu')
                <p class="mt-4 text-sm">Balasan instansi: <b class="{{ $surat->balasan === 'diterima' ? 'text-emerald-700' : 'text-red-700' }}">{{ ucfirst($surat->balasan) }}</b>
                    @if ($surat->catatan_balasan) · {{ $surat->catatan_balasan }}@endif</p>
            @endif
        </section>

        {{-- Unduh surat --}}
        <section class="card flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="card-title">{{ $terbit ? 'Surat pengantar resmi' : 'Pratinjau draft surat' }}</p>
                <p class="k">{{ $terbit ? 'Sudah bernomor dan ditandatangani elektronik.' : 'Masih draft, belum bisa dikirim ke instansi.' }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('surat.pdf', $surat) }}" target="_blank" class="btn-ghost">Lihat PDF</a>
                @if ($terbit)<a href="{{ route('surat.pdf', [$surat, 'unduh' => 1]) }}" class="btn-dark">Unduh PDF</a>@endif
            </div>
        </section>

        @if ($surat->file_balasan)
            <section class="card flex items-center justify-between gap-4">
                <p class="card-title">Surat balasan instansi</p>
                <a href="{{ asset('storage/'.$surat->file_balasan) }}" target="_blank" class="btn-ghost">Lihat berkas</a>
            </section>
        @endif

        @if ($riwayat->isNotEmpty())
            <section class="card">
                <h2 class="card-title mb-3">Surat sebelumnya</h2>
                @foreach ($riwayat as $r)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 py-2.5 text-sm first:border-t-0">
                        <span><b>{{ $r->instansi->nama }}</b> · {{ $r->nomor_surat ?: 'tanpa nomor' }}</span>
                        <span class="pill bg-red-50 text-red-700 ring-1 ring-red-200">Balasan: {{ $r->balasan }}</span>
                    </div>
                @endforeach
            </section>
        @endif
    </div>

    {{-- Aksi --}}
    <aside class="space-y-3 lg:sticky lg:top-20">
        @if ($pengajuan->status === 'surat_terbit')
            <form method="POST" action="{{ route('mahasiswa.pengajuan.surat.dikirim', $pengajuan) }}" class="card-dark space-y-3">
                @csrf
                <h2 class="font-semibold text-white">1. Kirim ke instansi</h2>
                <p class="text-sm text-zinc-300">Unduh surat resmi, serahkan ke {{ $surat->instansi->nama }}, lalu tandai di sini.</p>
                <button class="btn-light w-full">Sudah dikirim</button>
            </form>
        @endif

        @if ($menungguBalasan)
            <form method="POST" action="{{ route('mahasiswa.pengajuan.surat.balasan', $pengajuan) }}" enctype="multipart/form-data" class="card space-y-4">
                @csrf
                <h2 class="card-title">{{ $pengajuan->status === 'surat_terbit' ? '2. ' : '' }}Unggah surat balasan</h2>
                @if ($errors->any())
                    <ul class="list-inside list-disc text-sm text-red-600">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                @endif
                <div class="grid grid-cols-2 gap-2 text-sm font-medium">
                    @foreach (['diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $val => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-zinc-300 p-3 has-[:checked]:border-zinc-900 has-[:checked]:bg-zinc-50">
                            <input type="radio" name="hasil" value="{{ $val }}" class="accent-zinc-900" @checked(old('hasil') === $val) required> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div>
                    <label for="file_balasan" class="label">Surat balasan (PDF/JPG/PNG, maks 5 MB)</label>
                    <input id="file_balasan" type="file" name="file_balasan" accept=".pdf,image/*" required class="file">
                </div>
                <div>
                    <label for="catatan" class="label">Catatan <span class="font-normal text-zinc-400">(wajib jika ditolak)</span></label>
                    <textarea id="catatan" name="catatan" rows="2" class="input" placeholder="Alasan dari instansi">{{ old('catatan') }}</textarea>
                </div>
                <button class="btn-dark w-full">Simpan balasan</button>
                <p class="k">Jika diterima: kuota terhitung dan pembimbing ditetapkan otomatis. Jika ditolak: pengajuan selesai dan Anda bisa mendaftar ke tempat lain (instansi ini terkunci).</p>
            </form>
        @elseif ($pengajuan->status === 'ditolak_instansi')
            <div class="card-dark">
                <h2 class="font-semibold text-white">Daftar ke tempat lain</h2>
                <p class="mt-1 text-sm text-zinc-300">Pengajuan ini selesai sebagai ditolak. Daftar lagi untuk membuat pengajuan dan surat baru.</p>
                <a href="{{ route('mahasiswa.kuota') }}" class="btn-light mt-4 w-full">Daftar lagi →</a>
            </div>
        @elseif (! $terbit)
            <div class="card text-sm text-zinc-600">Surat sedang dalam proses tanda tangan. Anda akan mendapat notifikasi saat surat terbit.</div>
        @endif
    </aside>
</div>
@endif
@endsection
