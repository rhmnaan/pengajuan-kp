@extends('layouts.app')
@section('title', 'Detail Pengajuan KP')
@section('content')
@php
    $semua = array_keys(\App\Models\PengajuanKp::STATUS_LABEL);
    $posisi = array_search($pengajuan->status, $semua);
    $revisi = $pengajuan->status === 'revisi';
@endphp
<a href="{{ route('mahasiswa.dashboard') }}" class="back">← Beranda</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }} · {{ $pengajuan->kuota->judul }}</p>
        <h1 class="page-title">{{ $pengajuan->judul_usulan }}</h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

{{-- Progress --}}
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

@if ($revisi)
    @php $tolak = $pengajuan->revisiTerakhir(); @endphp
    <div class="mb-3 rounded-2xl border border-red-200 bg-white p-5">
        <p class="font-semibold text-red-700">Pengajuan dikembalikan oleh {{ \App\Models\Persetujuan::PERAN_LABEL[$tolak?->peran] ?? 'dosen wali' }}</p>
        @if ($tolak?->jenis_tolak)
            <span class="pill mt-2 {{ $tolak->jenis_tolak === 'tempat' ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">{{ \App\Models\Persetujuan::JENIS_TOLAK_LABEL[$tolak->jenis_tolak] }}</span>
        @endif
        <p class="mt-2 text-sm text-zinc-700">Catatan: {{ $tolak?->catatan }}</p>
        @if ($tolak?->jenis_tolak === 'tempat')
            <p class="k mt-1">{{ ($tolak->kuota ?? $pengajuan->kuota)->pembuka() }} tidak bisa dipilih lagi untuk pengajuan ini.</p>
            <div class="mt-4">
                <a href="{{ route('mahasiswa.pengajuan.revisi', [$pengajuan, 'pilih' => 'lain']) }}" class="btn-dark">Pilih tempat KP lain</a>
            </div>
        @else
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('mahasiswa.pengajuan.revisi', $pengajuan) }}" class="btn-dark">Edit & kirim ulang</a>
                <a href="{{ route('mahasiswa.pengajuan.revisi', [$pengajuan, 'pilih' => 'lain']) }}" class="btn-ghost">Pilih tempat KP lain</a>
            </div>
        @endif
    </div>
@elseif ($pengajuan->status === 'draft')
    <div class="mb-3 rounded-2xl border border-zinc-200 bg-white p-5">
        <p class="font-semibold">Pengajuan masih draft</p>
        <p class="mt-1 text-sm text-zinc-600">Draft belum dikirim ke dosen wali. Lanjutkan pengisian lalu kirim.</p>
        <a href="{{ route('mahasiswa.pengajuan.create', $pengajuan->kuota) }}" class="btn-dark mt-4">Lanjutkan pengisian</a>
    </div>
@elseif ($pengajuan->ditolak())
    @php
        $alasan = $pengajuan->status === 'ditolak_instansi'
            ? $pengajuan->suratPengantar->sortByDesc('id')->first()?->catatan_balasan
            : $pengajuan->persetujuan->where('peran', 'dosen_internal')->where('keputusan', 'ditolak')->sortByDesc('id')->first()?->catatan;
    @endphp
    <div class="mb-3 rounded-2xl border border-red-200 bg-white p-5">
        <p class="font-semibold text-red-700">Ditolak {{ $pengajuan->kuota->pembuka() }}</p>
        <p class="mt-1 text-sm text-zinc-700">Alasan: {{ $alasan ?: '-' }}</p>
        <p class="k mt-1">Pengajuan ini sudah selesai. Tempat ini tidak bisa dipilih lagi; silakan mendaftar ke tempat lain.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('mahasiswa.kuota') }}" class="btn-dark">Daftar ke tempat lain</a>
            <a href="{{ route('mahasiswa.riwayat') }}" class="btn-ghost">Lihat riwayat pengajuan</a>
        </div>
    </div>
@endif

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">Periode</dt><dd class="font-medium">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                @if ($pengajuan->rencana_kegiatan)
                    <dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan }}</dd>
                @endif
                @if ($pengajuan->alasan_memilih)
                    <dt class="k">Alasan memilih</dt><dd>{{ $pengajuan->alasan_memilih }}</dd>
                @endif
                <dt class="k">Dosen pembimbing</dt><dd class="font-medium">{{ $pengajuan->dosenPembimbing?->user?->name ?? 'Ditetapkan otomatis setelah diterima' }}</dd>
                <dt class="k">Pembimbing lapangan</dt><dd class="font-medium">{{ $pengajuan->pembimbingLapangan?->name ?? 'Ditetapkan otomatis setelah diterima' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Riwayat persetujuan</h2>
            <ol class="relative space-y-4 border-l-2 border-zinc-200 pl-5 text-sm">
                @php $kirim = $pengajuan->pengiriman()->with('kuota.instansi', 'kuota.dosen.user')->latest('id')->first(); @endphp
                @if ($kirim)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-zinc-400 ring-4 ring-white"></span>
                        <div class="flex flex-wrap justify-between gap-2">
                            <p><b>{{ $pengajuan->pengiriman()->count() > 1 ? 'Diajukan ulang' : 'Diajukan' }}</b> · {{ $kirim->kuota?->pembuka() ?? $pengajuan->kuota->pembuka() }}</p>
                            <p class="k">{{ $kirim->diajukan_at->format('d M Y H:i') }}</p>
                        </div>
                    </li>
                @endif
                @forelse ($pengajuan->persetujuanTerkini() as $p)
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
                    <li class="text-zinc-500">Belum ada keputusan. Menunggu dosen wali.</li>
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

        @if ($pengajuan->jenis === 'eksternal')
            <section class="card-dark">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="font-semibold text-white">Surat pengantar</h2>
                    <a href="{{ route('mahasiswa.pengajuan.surat', $pengajuan) }}" class="text-sm font-semibold text-white underline-offset-4 hover:underline">Kelola →</a>
                </div>
                @foreach ($pengajuan->suratPengantar->sortByDesc('id') as $s)
                    <div class="border-b border-white/10 py-2.5 last:border-0">
                        <p class="font-medium text-white">{{ $s->instansi->nama }}</p>
                        <p class="text-zinc-400">Status: {{ str_replace('_', ' ', $s->status) }} · Balasan: {{ $s->balasan }}</p>
                        @if ($s->nomor_surat)<p class="text-zinc-400">No. {{ $s->nomor_surat }}</p>@endif
                    </div>
                @endforeach
            </section>
        @endif
    </aside>
</div>
@endsection
