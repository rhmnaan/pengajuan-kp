@extends('layouts.app')
@section('title', 'Laporan Akhir')
@section('content')
<div class="mb-6">
    <p class="k">Unggah laporan akhir untuk di-pre-check Koordinator KP</p>
    <h1 class="page-title">Laporan akhir</h1>
</div>

@if (! $pengajuan)
    @include('mahasiswa.partials.belum-kp')
@else
    @php
        $bisaUnggah = in_array($pengajuan->status, ['berjalan', 'penyusunan_laporan'], true) && $pengajuan->precheck_status !== 'lengkap';
        [$judulStatus, $warna, $ket] = match (true) {
            $laporan->isEmpty() => ['Belum diunggah', 'card', 'Unggah laporan akhir dalam format PDF.'],
            $pengajuan->precheck_status === 'lengkap' => ['Lengkap', 'card-dark', 'Laporan lengkap. Silakan lanjut presentasi/seminar KP.'],
            $pengajuan->precheck_status === 'perlu_perbaikan' => ['Perlu perbaikan', 'card border-red-200', 'Perbaiki sesuai catatan, lalu unggah ulang.'],
            default => ['Menunggu pre-check', 'card', 'Koordinator KP akan memeriksa laporan Anda.'],
        };
    @endphp
    <div class="grid items-start gap-3 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            <section class="{{ $warna }}">
                <p class="{{ $warna === 'card-dark' ? 'text-[13px] text-zinc-400' : 'k' }}">Hasil pre-check</p>
                <p class="mt-1 text-2xl font-bold tracking-tight {{ $warna === 'card-dark' ? 'text-white' : ($pengajuan->precheck_status === 'perlu_perbaikan' ? 'text-red-700' : '') }}">{{ $judulStatus }}</p>
                <p class="mt-1 text-sm {{ $warna === 'card-dark' ? 'text-zinc-400' : 'text-zinc-600' }}">{{ $ket }}</p>
                @if ($pengajuan->precheck_catatan)
                    <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800"><b>Catatan Koordinator KP:</b> {{ $pengajuan->precheck_catatan }}</p>
                @endif
            </section>

            <section class="card">
                <h2 class="card-title mb-3">Riwayat unggahan</h2>
                @forelse ($laporan as $i => $b)
                    <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="mb-2 flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ $b->nama_file }}</span>
                            <span class="k">{{ $b->jenis === 'laporan_akhir' ? 'Laporan akhir' : 'Revisi' }} · {{ $b->ukuran }} KB · {{ $b->created_at->format('d M Y H:i') }}</span>
                        </span>
                        @if ($i === 0)<span class="chip">Terbaru</span>@endif
                    </a>
                @empty
                    <p class="text-sm text-zinc-500">Belum ada laporan yang diunggah.</p>
                @endforelse
            </section>
        </div>

        <aside class="lg:sticky lg:top-20">
            @if ($bisaUnggah)
                <form method="POST" action="{{ route('mahasiswa.laporan.store') }}" enctype="multipart/form-data" class="card-dark space-y-4">
                    @csrf
                    <h2 class="font-semibold text-white">{{ $laporan->isEmpty() ? 'Unggah laporan' : 'Unggah revisi' }}</h2>
                    @error('laporan')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
                    <input type="file" name="laporan" accept="application/pdf" required class="block w-full text-sm text-zinc-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-zinc-900">
                    <p class="text-xs text-zinc-400">PDF, maksimal 10 MB.</p>
                    <button class="btn-light w-full">Unggah</button>
                </form>
            @elseif ($pengajuan->status === 'diterima')
                <div class="card text-sm text-zinc-600">Laporan bisa diunggah setelah KP mulai berjalan ({{ $pengajuan->tanggal_mulai->format('d M Y') }}).</div>
            @else
                <div class="card text-sm text-zinc-600">Unggahan laporan sudah ditutup.</div>
            @endif
        </aside>
    </div>
@endif
@endsection
