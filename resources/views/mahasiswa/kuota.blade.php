@extends('layouts.app')
@section('title', 'Daftar Kuota KP')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="k">Langkah 1: pilih jenis KP · Langkah 2: pilih kuota</p>
        <h1 class="page-title">Daftar KP</h1>
    </div>
    {{-- Pilih jenis KP (gateway "Jenis KP?") --}}
    <div class="inline-flex rounded-xl border border-zinc-200 bg-white p-1">
        @foreach (['eksternal' => 'Eksternal · instansi', 'internal' => 'Internal · dosen'] as $val => $label)
            <a href="{{ route('mahasiswa.kuota', ['jenis' => $val]) }}"
               class="rounded-lg px-4 py-2 text-sm font-medium {{ $jenis === $val ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

@if (! $periode)
    @php $berikut = \App\Models\PeriodeKp::berikutnya(); @endphp
    <div class="mb-4 rounded-2xl border border-amber-200 bg-white p-4 text-sm text-zinc-700">
        <b class="text-amber-800">Pendaftaran KP sedang ditutup.</b>
        {{ $berikut ? 'Periode '.$berikut->nama.' dibuka mulai '.$berikut->tanggal_buka->translatedFormat('d F Y').'.' : 'Belum ada periode KP yang dibuka Koordinator KP.' }}
    </div>
@else
    <p class="k mb-4">Periode {{ $periode->nama }} · pendaftaran sampai {{ $periode->tanggal_tutup->translatedFormat('d F Y') }}</p>
@endif

@if ($disembunyikan)
    <div class="mb-4 rounded-2xl border border-zinc-200 bg-white p-4 text-sm text-zinc-700">
        {{ $disembunyikan }} kuota disembunyikan karena tempatnya pernah menolak Anda.
        <a href="{{ route('mahasiswa.riwayat', ['filter' => 'ditolak']) }}" class="font-semibold underline underline-offset-4">Lihat riwayat penolakan</a>
    </div>
@endif

@if (! $jenis)
    <div class="grid gap-3 sm:grid-cols-2">
        <a href="{{ route('mahasiswa.kuota', ['jenis' => 'eksternal']) }}" class="card group transition hover:border-zinc-900">
            <p class="k">Di luar kampus</p>
            <p class="mt-1 flex items-center justify-between text-xl font-bold tracking-tight">KP Eksternal <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span></p>
            <p class="mt-2 text-sm text-zinc-500">Instansi pemerintah, BUMN, swasta, atau UMKM. Surat pengantar dibuat otomatis.</p>
        </a>
        <a href="{{ route('mahasiswa.kuota', ['jenis' => 'internal']) }}" class="card group transition hover:border-zinc-900">
            <p class="k">Bersama dosen</p>
            <p class="mt-1 flex items-center justify-between text-xl font-bold tracking-tight">KP Internal <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span></p>
            <p class="mt-2 text-sm text-zinc-500">Proyek dosen di kampus. Dosen pembuka kuota menjadi pembimbing lapangan.</p>
        </a>
    </div>
@else
    <form method="GET" class="mb-4 flex gap-2">
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <input name="q" value="{{ $cari }}" placeholder="Cari {{ $jenis === 'eksternal' ? 'instansi, posisi' : 'dosen, topik' }}, atau skill..." class="input flex-1">
        <button class="btn-dark">Cari</button>
    </form>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($kuota as $k)
            @php $persen = $k->jumlah_kuota > 0 ? round($k->kuota_terisi / $k->jumlah_kuota * 100) : 0; @endphp
            <article class="card flex flex-col">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900">{{ $k->pembuka() }}</p>
                        @if ($k->jenis === 'eksternal' && $k->instansi)
                            <p class="k">{{ \App\Models\Instansi::KATEGORI_LABEL[$k->instansi->kategori] ?? $k->instansi->kategori }} · {{ $k->instansi->kota }}</p>
                        @endif
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-3xl font-bold leading-none tracking-tight">{{ $k->sisa() }}</p>
                        <p class="k">sisa dari {{ $k->jumlah_kuota }}</p>
                    </div>
                </div>

                <h2 class="mt-3 text-lg font-bold leading-snug tracking-tight">{{ $k->judul }}</h2>
                <p class="mt-1 text-sm text-zinc-600">{{ $k->deskripsi }}</p>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    @if ($k->skill_dibutuhkan)<span class="chip">{{ $k->skill_dibutuhkan }}</span>@endif
                    <span class="chip capitalize">{{ $k->mode }}</span>
                    <span class="chip">{{ $k->tanggal_mulai->format('d M Y') }} – {{ $k->tanggal_selesai->format('d M Y') }}</span>
                    @if ($k->wajib_proposal)<span class="chip bg-zinc-900 text-white">Wajib proposal</span>@endif
                </div>

                <div class="mt-auto flex items-center gap-4 pt-5">
                    <div class="flex-1">
                        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200"><div class="h-full rounded-full bg-zinc-900" style="width: {{ $persen }}%"></div></div>
                        <p class="k mt-1">{{ $k->kuota_terisi }} terisi</p>
                    </div>
                    <a href="{{ route('mahasiswa.pengajuan.create', $k) }}" class="btn-dark">Pilih & daftar →</a>
                </div>
            </article>
        @empty
            <div class="card text-center text-zinc-500 md:col-span-2">Belum ada kuota {{ $jenis }} yang tersedia{{ $cari ? ' untuk pencarian "'.$cari.'"' : '' }}.</div>
        @endforelse
    </div>
@endif
@endsection
