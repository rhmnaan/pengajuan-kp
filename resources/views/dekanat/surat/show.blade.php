@extends('layouts.app')

@section('title', 'Terbitkan Surat Pengantar')
@section('content')
@php
    $p = $surat->pengajuan;
    $m = $p?->mahasiswa;
    $terbit = $surat->status !== 'ttd_korprodi';
@endphp
<a href="{{ $terbit ? route('dekanat.arsip') : route('dekanat.surat.index') }}" class="back">← {{ $terbit ? 'Arsip surat' : 'Surat siap terbit' }}</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">Surat pengantar · {{ $surat->nomor_surat ?: 'Belum bernomor' }}</p>
        <h1 class="page-title">{{ $m?->user?->name ?? 'Mahasiswa' }}</h1>
    </div>
    <span class="pill {{ $terbit ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $terbit ? ($surat->status === 'dikirim' ? 'Dikirim ke instansi' : 'Terbit') : 'Menunggu terbit' }}</span>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">NIM</dt><dd class="font-medium">{{ $m?->nim ?? '-' }}</dd>
                <dt class="k">Prodi</dt><dd class="font-medium">{{ $m?->prodi ?? '-' }}</dd>
                <dt class="k">Instansi tujuan</dt><dd class="font-medium">{{ $surat->instansi?->nama ?? '-' }}</dd>
                <dt class="k">Alamat instansi</dt><dd>{{ collect([$surat->instansi?->alamat, $surat->instansi?->kota])->filter()->join(', ') ?: '-' }}</dd>
                <dt class="k">Judul usulan</dt><dd class="font-medium">{{ $p?->judul_usulan ?? '-' }}</dd>
                <dt class="k">Posisi KP</dt><dd>{{ $p?->kuota?->judul ?? '-' }}</dd>
                <dt class="k">Periode</dt><dd>{{ optional($p?->tanggal_mulai)->format('d M Y') }} – {{ optional($p?->tanggal_selesai)->format('d M Y') }}</dd>
                <dt class="k">Dosen wali</dt><dd>{{ $m?->dosenWali?->user?->name ?? '-' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Pratinjau surat pengantar</h2>
            <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-5 text-sm leading-relaxed text-zinc-700">
                <p>Nomor: <b class="text-zinc-900">{{ $surat->nomor_surat ?: $usulanNomor }}</b></p>
                <p class="mt-3">Kepada Yth. Pimpinan <b class="text-zinc-900">{{ $surat->instansi?->nama ?? '-' }}</b></p>
                <p class="mt-2">Dengan hormat, kami mengajukan mahasiswa berikut untuk melaksanakan Kerja Praktik di instansi Bapak/Ibu:</p>
                <p class="mt-2">Nama: <b>{{ $m?->user?->name ?? '-' }}</b> · NIM: {{ $m?->nim ?? '-' }} · Prodi: {{ $m?->prodi ?? '-' }}</p>
                <p>Waktu: {{ optional($p?->tanggal_mulai)->format('d M Y') }} s.d. {{ optional($p?->tanggal_selesai)->format('d M Y') }}</p>
            </div>
            <div class="mt-4 grid gap-2 text-sm sm:grid-cols-3">
                @foreach ([
                    'TTE dosen wali' => $surat->ttd_dosen_wali_at,
                    'TTE Koordinator Prodi' => $surat->ttd_korprodi_at,
                    'TTE Dekan / terbit' => $surat->terbit_at,
                ] as $label => $waktu)
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="k">{{ $label }}</p>
                        <p class="mt-1 font-medium">{{ optional($waktu)->format('d M Y H:i') ?: 'Belum' }}</p>
                    </div>
                @endforeach
            </div>
            @if ($surat->file_resmi)
                <a href="{{ asset('storage/' . $surat->file_resmi) }}" target="_blank" class="btn-ghost mt-3">Unduh surat resmi</a>
            @endif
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
        @if (! $terbit)
            <div class="card-dark space-y-3">
                <h2 class="text-base font-semibold text-white">Terbitkan surat</h2>
                <p class="text-sm text-zinc-300">Beri nomor surat dan bubuhkan TTE Dekan. Nomor surat tidak dapat diubah setelah diterbitkan.</p>
                <button type="button" onclick="openTerbitModal()" class="btn-light w-full">Terbitkan surat</button>
                <p class="text-xs text-zinc-400">Mahasiswa akan mendapat notifikasi untuk mengirim surat ke instansi.</p>
            </div>
        @else
            <div class="card">
                <p class="font-semibold">Surat sudah terbit</p>
                <p class="k mt-1">{{ optional($surat->terbit_at)->format('d M Y H:i') }}</p>
                <p class="mt-2 text-sm text-zinc-600">Nomor: <b>{{ $surat->nomor_surat }}</b></p>
                <p class="mt-1 text-sm text-zinc-600">Balasan instansi: <span class="capitalize">{{ $surat->balasan }}</span></p>
            </div>
        @endif
    </aside>
</div>

@if (! $terbit)
    <div id="terbitModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs">
        <div class="card max-h-[90vh] w-full max-w-lg overflow-y-auto p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-200 pb-4">
                <div>
                    <p class="k">Penerbitan surat pengantar</p>
                    <h3 class="mt-1 text-lg font-bold tracking-tight text-zinc-900">Terbitkan surat ini?</h3>
                </div>
                <button type="button" onclick="closeTerbitModal()"
                    class="rounded-lg px-2 py-1 text-sm font-semibold text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900">✕</button>
            </div>

            <form method="POST" action="{{ route('dekanat.surat.terbitkan', $surat) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="nomor_surat" class="label">Nomor surat</label>
                    <input id="nomor_surat" name="nomor_surat" value="{{ old('nomor_surat', $usulanNomor) }}" class="input" required>
                    <p class="k mt-1">Diisi otomatis dengan nomor urut berikutnya. Boleh diubah.</p>
                    @error('nomor_surat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <label class="flex items-start gap-2.5 text-sm text-zinc-700">
                    <input type="checkbox" name="tte" value="1" class="mt-0.5 h-4 w-4 accent-zinc-900" @checked(old('tte'))>
                    <span>Saya membubuhkan TTE Dekan pada surat ini.</span>
                </label>
                @error('tte')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

                <dl class="grid gap-x-4 gap-y-2 rounded-xl bg-zinc-50 p-4 text-sm sm:grid-cols-[8rem_minmax(0,1fr)]">
                    <dt class="k">Mahasiswa</dt>
                    <dd class="font-medium">{{ $m?->user?->name ?? '-' }} <span class="font-normal text-zinc-500">· NIM {{ $m?->nim ?? '-' }}</span></dd>
                    <dt class="k">Instansi tujuan</dt>
                    <dd class="font-medium">{{ $surat->instansi?->nama ?? '-' }}</dd>
                    <dt class="k">TTE Korprodi</dt>
                    <dd>{{ optional($surat->ttd_korprodi_at)->format('d M Y H:i') ?: 'Belum' }}</dd>
                </dl>

                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Nomor surat tidak dapat diubah setelah diterbitkan dan PDF resmi akan dibuat otomatis.</p>

                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 pt-4">
                    <button type="button" onclick="closeTerbitModal()" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-dark">Ya, terbitkan surat</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const terbitModal = document.getElementById('terbitModal');

        function openTerbitModal() {
            terbitModal.classList.remove('hidden');
            terbitModal.classList.add('flex');
        }

        function closeTerbitModal() {
            terbitModal.classList.add('hidden');
            terbitModal.classList.remove('flex');
        }

        terbitModal.addEventListener('click', function (event) {
            if (event.target === this) closeTerbitModal();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeTerbitModal();
        });

        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', openTerbitModal);
        @endif
    </script>
@endif
@endsection
