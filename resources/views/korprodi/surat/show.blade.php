@extends('layouts.app')

@section('title', 'Tinjau Surat Pengantar')
@section('content')
@php
    $p = $surat->pengajuan;
    $m = $p?->mahasiswa;
    $riwayat = in_array($surat->status, ['ttd_korprodi', 'terbit', 'dikirim'], true);
@endphp
<a href="{{ $riwayat ? route('korprodi.riwayat') : route('korprodi.surat.index') }}" class="back">← {{ $riwayat ? 'Riwayat surat' : 'Surat menunggu TTD' }}</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">Surat pengantar · {{ $surat->nomor_surat ?: 'Tanpa nomor' }}</p>
        <h1 class="page-title">{{ $m?->user?->name ?? 'Mahasiswa' }}</h1>
    </div>
    <span class="pill {{ $riwayat ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ str_replace('_', ' ', $surat->status) }}</span>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">NIM</dt><dd class="font-medium">{{ $m?->nim ?? '-' }}</dd>
                <dt class="k">Prodi</dt><dd class="font-medium">{{ $m?->prodi ?? '-' }}</dd>
                <dt class="k">Instansi tujuan</dt><dd class="font-medium">{{ $surat->instansi?->nama ?? '-' }}</dd>
                <dt class="k">Judul usulan</dt><dd class="font-medium">{{ $p?->judul_usulan ?? '-' }}</dd>
                <dt class="k">Posisi KP</dt><dd>{{ $p?->kuota?->judul ?? '-' }}</dd>
                <dt class="k">Periode</dt><dd>{{ optional($p?->tanggal_mulai)->format('d M Y') }} – {{ optional($p?->tanggal_selesai)->format('d M Y') }}</dd>
                <dt class="k">Dosen wali</dt><dd>{{ $m?->dosenWali?->user?->name ?? '-' }}</dd>
                <dt class="k">Status pengajuan</dt><dd>{{ $p?->statusLabel() ?? '-' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Draft surat pengantar <span class="k font-normal">· otomatis</span></h2>
            <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-5 text-sm leading-relaxed text-zinc-700">
                <p>Kepada Yth. Pimpinan <b class="text-zinc-900">{{ $surat->instansi?->nama ?? '-' }}</b></p>
                <p class="mt-2">Dengan hormat, kami mengajukan mahasiswa berikut untuk melaksanakan Kerja Praktik di instansi Bapak/Ibu:</p>
                <p class="mt-2">Nama: <b>{{ $m?->user?->name ?? '-' }}</b> · NIM: {{ $m?->nim ?? '-' }} · Prodi: {{ $m?->prodi ?? '-' }}</p>
                <p>Waktu: {{ optional($p?->tanggal_mulai)->format('d M Y') }} s.d. {{ optional($p?->tanggal_selesai)->format('d M Y') }}</p>
            </div>
            <div class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                <div class="rounded-xl bg-zinc-50 p-3">
                    <p class="k">TTE dosen wali</p>
                    <p class="mt-1 font-medium">{{ optional($surat->ttd_dosen_wali_at)->format('d M Y H:i') ?: 'Belum' }}</p>
                </div>
                <div class="rounded-xl bg-zinc-50 p-3">
                    <p class="k">TTE Koordinator Prodi</p>
                    <p class="mt-1 font-medium">{{ optional($surat->ttd_korprodi_at)->format('d M Y H:i') ?: 'Belum' }}</p>
                </div>
            </div>
            @if ($surat->file_resmi)
                <a href="{{ asset('storage/' . $surat->file_resmi) }}" target="_blank" class="btn-ghost mt-3">Unduh surat resmi</a>
            @endif
            @if ($surat->file_balasan)
                <a href="{{ asset('storage/' . $surat->file_balasan) }}" target="_blank" class="btn-ghost mt-3">Lihat surat balasan</a>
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
        @if ($surat->status === 'ttd_dosen_wali')
            <div class="card-dark space-y-3">
                <h2 class="text-base font-semibold text-white">Setujui & TTE</h2>
                <p class="text-sm text-zinc-300">Tanda tangan elektronik Anda akan dicatat dan surat diteruskan ke Dekanat untuk diterbitkan.</p>
                <button type="button" onclick="openTteModal()" class="btn-light w-full">Setujui & TTE</button>
            </div>
        @elseif ($surat->status === 'draft')
            <div class="card border-amber-300 bg-amber-50 text-sm text-amber-900">
                Surat masih berstatus draft dan belum di-TTE dosen wali. Menunggu dosen wali sebelum dapat ditandatangani.
            </div>
        @else
            <div class="card">
                <p class="font-semibold">Surat sudah ditandatangani</p>
                <p class="k mt-1">{{ optional($surat->ttd_korprodi_at)->format('d M Y H:i') }}</p>
                <p class="mt-2 text-sm text-zinc-600">Status saat ini: <span class="capitalize">{{ str_replace('_', ' ', $surat->status) }}</span></p>
            </div>
        @endif
    </aside>
</div>

@if ($surat->status === 'ttd_dosen_wali')
    <div id="tteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs">
        <div class="card w-full max-w-lg p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-200 pb-4">
                <div>
                    <p class="k">Konfirmasi tanda tangan elektronik</p>
                    <h3 class="mt-1 text-lg font-bold tracking-tight text-zinc-900">Setujui surat pengantar ini?</h3>
                </div>
                <button type="button" onclick="closeTteModal()"
                    class="rounded-lg px-2 py-1 text-sm font-semibold text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900">✕</button>
            </div>

            <form method="POST" action="{{ route('korprodi.surat.setujui', $surat) }}" class="mt-4">
                @csrf
                <dl class="grid gap-x-4 gap-y-3 rounded-xl bg-zinc-50 p-4 text-sm sm:grid-cols-[8rem_minmax(0,1fr)]">
                    <dt class="k">Mahasiswa</dt>
                    <dd class="font-medium">{{ $m?->user?->name ?? '-' }} <span class="font-normal text-zinc-500">· NIM {{ $m?->nim ?? '-' }}</span></dd>
                    <dt class="k">Instansi tujuan</dt>
                    <dd class="font-medium">{{ $surat->instansi?->nama ?? '-' }}</dd>
                    <dt class="k">TTE dosen wali</dt>
                    <dd>{{ optional($surat->ttd_dosen_wali_at)->format('d M Y H:i') ?: 'Belum' }}</dd>
                </dl>

                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-semibold">Tindakan ini tidak dapat dibatalkan.</p>
                    <p class="mt-1">TTE Anda akan dicatat atas nama {{ auth()->user()->name }} dan surat diteruskan ke Dekanat untuk diberi nomor serta diterbitkan.</p>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-zinc-200 pt-4">
                    <button type="button" onclick="closeTteModal()" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-dark">Ya, setujui & TTE</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const tteModal = document.getElementById('tteModal');

        function openTteModal() {
            tteModal.classList.remove('hidden');
            tteModal.classList.add('flex');
        }

        function closeTteModal() {
            tteModal.classList.add('hidden');
            tteModal.classList.remove('flex');
        }

        tteModal.addEventListener('click', function (event) {
            if (event.target === this) closeTteModal();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeTteModal();
        });
    </script>
@endif
@endsection
