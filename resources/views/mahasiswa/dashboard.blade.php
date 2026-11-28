@extends('layouts.app')
@section('title', 'Beranda Mahasiswa')
@section('content')
@php
    $keliling = 2 * M_PI * 32; // keliling cincin progres
    $ipkPersen = min(1, (float) $mhs->ipk / 4);
    $sksPersen = min(1, $mhs->sks_lulus / 144);

    if ($pengajuan) {
        $semua = array_keys(\App\Models\PengajuanKp::STATUS_LABEL);
        $posisi = array_search($pengajuan->status, $semua);
        $langkah = \App\Models\PengajuanKp::LANGKAH;
        $revisi = $pengajuan->status === 'revisi' || $pengajuan->ditolak();
        $selesai = 0;
        foreach (array_keys($langkah) as $key) {
            if (! $revisi && $posisi !== false && $posisi >= array_search($key, $semua)) {
                $selesai++;
            }
        }
        $berikutnya = match ($pengajuan->status) {
            'draft' => ['Lanjutkan pengisian form', 'Draft Anda belum dikirim ke dosen wali.', route('mahasiswa.pengajuan.create', $pengajuan->kuota_id), 'Lanjutkan →'],
            'diajukan' => ['Tunggu persetujuan dosen wali', 'Dosen wali Anda akan meninjau form dan berkas.'],
            'revisi' => $pengajuan->wajibGantiTempat()
                ? ['Pilih tempat KP lain', 'Dosen wali menilai tempat KP Anda kurang sesuai.', route('mahasiswa.pengajuan.revisi', $pengajuan), 'Pilih tempat lain →']
                : ['Perbaiki pengajuan Anda', 'Baca catatan revisi, lalu edit dan kirim ulang.', route('mahasiswa.pengajuan.revisi', $pengajuan), 'Edit & kirim ulang →'],
            'disetujui_wali' => $pengajuan->jenis === 'eksternal'
                ? ['Menunggu TTE Koordinator Prodi', 'Setelah itu Dekanat menerbitkan surat resmi.']
                : ['Menunggu konfirmasi dosen pembuka kuota', 'Dosen akan menerima atau menolak pengajuan.'],
            'ttd_korprodi' => ['Menunggu surat terbit', 'Dekanat akan memberi nomor dan menerbitkan surat.'],
            'surat_terbit' => ['Kirim surat ke instansi', 'Unduh surat resmi lalu serahkan ke instansi.', route('mahasiswa.pengajuan.surat', $pengajuan), 'Unduh surat →'],
            'dikirim_instansi' => ['Unggah surat balasan', 'Unggah balasan instansi setelah Anda menerimanya.', route('mahasiswa.pengajuan.surat', $pengajuan), 'Unggah balasan →'],
            'ditolak_instansi', 'ditolak_dosen' => ['Daftar ke tempat lain', 'Pengajuan ini ditolak dan sudah selesai. Tempat yang menolak tidak bisa dipilih lagi.', route('mahasiswa.kuota'), 'Daftar lagi →'],
            'diterima', 'berjalan' => ['Isi logbook mingguan', 'Catat kegiatan KP Anda setiap minggu.', route('mahasiswa.logbook'), 'Isi logbook →'],
            'penyusunan_laporan' => ['Unggah laporan akhir', 'Laporan akan di-pre-check Koordinator KP.', route('mahasiswa.laporan'), 'Unggah laporan →'],
            'dinilai' => ['Menunggu pengesahan nilai', 'Nilai sudah direkap dan sedang diverifikasi Koordinator KP.'],
            'terverifikasi', 'selesai' => ['Nilai KP sudah keluar', 'Lihat rincian nilai dari pembimbing.', route('mahasiswa.nilai'), 'Lihat nilai →'],
            default => ['Pantau status pengajuan', 'Semua perubahan tercatat di halaman detail.'],
        };
    }
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="k">Selamat datang kembali</p>
        <h1 class="page-title">Halo, {{ $mhs->user->name }}</h1>
    </div>
    <span class="chip">{{ $mhs->prodi }} · Semester {{ $mhs->semester }}</span>
</div>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">

    {{-- ===== Kartu utama: status ===== --}}
    <section class="card col-span-2 lg:col-span-3">
        @if ($gagalPrasyarat)
            <p class="k">Cek prasyarat otomatis</p>
            <h2 class="mt-1 text-2xl font-bold leading-tight tracking-tight">Anda <span class="text-red-600">belum memenuhi</span> prasyarat KP</h2>
            <ul class="mt-4 space-y-2">
                @foreach ($gagalPrasyarat as $alasan)
                    <li class="flex items-start gap-2.5 text-sm"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-red-100 text-xs font-bold text-red-600">✕</span>{{ $alasan }}</li>
                @endforeach
            </ul>
            <p class="k mt-4">Syarat: status aktif, IPK minimal {{ number_format(\App\Models\Mahasiswa::MIN_IPK, 2) }}, SKS lulus minimal {{ \App\Models\Mahasiswa::MIN_SKS }}.</p>
        @elseif ($pengajuan)
            <div class="flex flex-wrap items-start justify-between gap-3">
                <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }}</p>
                <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
            </div>
            <h2 class="mt-1 text-2xl font-bold leading-tight tracking-tight">
                @if ($pengajuan->ditolak())
                    Pengajuan <span class="text-red-600">ditolak</span> {{ $pengajuan->kuota->pembuka() }}
                @elseif ($revisi)
                    Pengajuan dikembalikan untuk <span class="text-red-600">revisi</span>
                @else
                    Langkah {{ min($selesai + 1, count($langkah)) }} dari {{ count($langkah) }}: <span class="text-zinc-500">{{ $pengajuan->statusLabel() }}</span>
                @endif
            </h2>
            <p class="mt-1 text-sm text-zinc-600">{{ $pengajuan->judul_usulan }}</p>

            <div class="mt-5 grid gap-1.5" style="grid-template-columns: repeat({{ count($langkah) }}, minmax(0, 1fr))">
                @foreach (array_values($langkah) as $i => $label)
                    <div>
                        <div class="h-2 rounded-full {{ $i < $selesai ? 'bg-zinc-900' : ($i === $selesai && ! $revisi ? 'animate-pulse bg-zinc-400' : 'bg-zinc-200') }}"></div>
                        <p class="mt-1.5 truncate text-[11px] sm:text-xs {{ $i === $selesai && ! $revisi ? 'font-semibold text-zinc-900' : 'text-zinc-500' }}">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="k">Cek prasyarat otomatis</p>
            <h2 class="mt-1 text-2xl font-bold leading-tight tracking-tight">Anda memenuhi prasyarat. Pilih jenis KP.</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('mahasiswa.kuota', ['jenis' => 'eksternal']) }}" class="group rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-900">
                    <p class="flex items-center justify-between font-semibold">KP Eksternal <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span></p>
                    <p class="mt-1 text-sm text-zinc-500">Di instansi pemerintah, BUMN, swasta, UMKM. Memerlukan surat pengantar.</p>
                </a>
                <a href="{{ route('mahasiswa.kuota', ['jenis' => 'internal']) }}" class="group rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-900">
                    <p class="flex items-center justify-between font-semibold">KP Internal <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span></p>
                    <p class="mt-1 text-sm text-zinc-500">Proyek bersama dosen. Dosen yang dipilih menjadi pembimbing lapangan.</p>
                </a>
            </div>
        @endif
    </section>

    {{-- ===== Kartu gelap: langkah berikutnya ===== --}}
    <section class="card-dark col-span-2 flex flex-col lg:col-span-1 lg:row-span-2">
        <p class="text-[13px] text-zinc-400">Langkah berikutnya</p>
        @if ($gagalPrasyarat)
            <h3 class="mt-1 text-xl font-bold leading-snug text-white">Hubungi dosen wali Anda</h3>
            <p class="mt-2 text-sm text-zinc-400">Diskusikan rencana untuk memenuhi syarat IPK atau SKS pada semester berikutnya.</p>
        @elseif ($pengajuan)
            <h3 class="mt-1 text-xl font-bold leading-snug text-white">{{ $berikutnya[0] }}</h3>
            <p class="mt-2 text-sm text-zinc-400">{{ $berikutnya[1] }}</p>
            <a href="{{ $berikutnya[2] ?? route('mahasiswa.pengajuan.show', $pengajuan) }}" class="btn-light mt-5 self-start lg:mt-auto">{{ $berikutnya[3] ?? 'Lihat detail →' }}</a>
            @isset($berikutnya[2])<a href="{{ route('mahasiswa.pengajuan.show', $pengajuan) }}" class="mt-2 self-start text-sm text-zinc-400 hover:text-white">Lihat detail pengajuan</a>@endisset
        @else
            <h3 class="mt-1 text-xl font-bold leading-snug text-white">Pilih kuota dan isi form pendaftaran</h3>
            <p class="mt-2 text-sm text-zinc-400">Kuota terbatas, dicek ulang saat form dikirim.</p>
            <a href="{{ route('mahasiswa.kuota') }}" class="btn-light mt-5 self-start lg:mt-auto">Lihat kuota →</a>
        @endif
    </section>

    {{-- ===== Cincin IPK & SKS ===== --}}
    @foreach ([
        ['IPK', $mhs->ipk, $ipkPersen, 'min '.number_format(\App\Models\Mahasiswa::MIN_IPK, 2), (float) $mhs->ipk >= \App\Models\Mahasiswa::MIN_IPK, '#18181b'],
        ['SKS lulus', $mhs->sks_lulus, $sksPersen, 'min '.\App\Models\Mahasiswa::MIN_SKS, $mhs->sks_lulus >= \App\Models\Mahasiswa::MIN_SKS, '#71717a'],
    ] as [$label, $nilai, $persen, $syarat, $lolos, $warna])
        <section class="card flex items-center gap-4">
            <svg viewBox="0 0 80 80" class="h-16 w-16 shrink-0 sm:h-[72px] sm:w-[72px]">
                <circle cx="40" cy="40" r="32" fill="none" stroke="#e4e4e7" stroke-width="9"/>
                <circle cx="40" cy="40" r="32" fill="none" stroke="{{ $warna }}" stroke-width="9" stroke-linecap="round"
                        stroke-dasharray="{{ round($keliling * $persen, 1) }} {{ round($keliling, 1) }}" transform="rotate(-90 40 40)"/>
            </svg>
            <div class="min-w-0">
                <p class="k">{{ $label }}</p>
                <p class="text-2xl font-bold leading-none tracking-tight">{{ $nilai }}</p>
                <span class="mt-1.5 inline-block rounded-md px-1.5 py-0.5 text-xs font-medium {{ $lolos ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $syarat }}</span>
            </div>
        </section>
    @endforeach

    {{-- ===== Status akademik ===== --}}
    <section class="card col-span-2 lg:col-span-1">
        <p class="k">Status akademik</p>
        <p class="mt-1 text-2xl font-bold capitalize tracking-tight">{{ $mhs->status_akademik }}</p>
        <p class="k mt-2">Data dibaca otomatis dari SIAKAD</p>
    </section>

    {{-- ===== Data SIAKAD ===== --}}
    <section class="card col-span-2 lg:col-span-4">
        <p class="k mb-3">Data akademik</p>
        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div><dt class="k">NIM</dt><dd class="font-semibold">{{ $mhs->nim }}</dd></div>
            <div><dt class="k">Program studi</dt><dd class="font-semibold">{{ $mhs->prodi }}</dd></div>
            <div><dt class="k">Semester</dt><dd class="font-semibold">{{ $mhs->semester }}</dd></div>
            <div><dt class="k">Dosen wali</dt><dd class="font-semibold">{{ $mhs->dosenWali?->user?->name ?? '-' }}</dd></div>
        </dl>
    </section>
</div>
@endsection
