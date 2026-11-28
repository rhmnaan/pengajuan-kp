@extends('layouts.app')

@section('title', 'Kelola Mahasiswa KP')
@section('content')
@php
    $m = $pengajuan->mahasiswa;
    $detailSaya = $nilaiSaya ? ($detail[$nilaiSaya->id] ?? collect()) : collect();
@endphp
<a href="{{ route('instansi.mahasiswa.index') }}" class="back">← Mahasiswa KP</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->judul }}</p>
        <h1 class="page-title">{{ $m->user->name }} <span class="font-medium text-zinc-400">· {{ $m->nim }}</span></h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Judul pengajuan</p>
        <p class="mt-1 text-xl font-bold leading-tight tracking-tight text-white">{{ $pengajuan->judul_usulan }}</p>
        <p class="mt-3 text-sm text-zinc-400">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</p>
    </section>
    <section class="card">
        <p class="k">Tugas diberikan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $tugas->count() }}</p>
        <p class="k mt-1">{{ $tugas->where('status', 'selesai')->count() }} selesai</p>
    </section>
    <section class="card">
        <p class="k">Nilai lapangan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $nilaiSaya ? number_format($nilaiSaya->nilai_total, 2) : '-' }}</p>
        <p class="k mt-1">{{ $nilaiSaya ? 'sudah diinput' : 'belum diinput' }}</p>
    </section>
</div>

@if ($errors->any())
    <div class="card mb-4 border-red-300 bg-red-50 text-sm text-red-800">
        <p class="font-semibold">Periksa kembali isian form:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data mahasiswa</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">NIM</dt><dd class="font-medium">{{ $m->nim }}</dd>
                <dt class="k">Prodi</dt><dd class="font-medium">{{ $m->prodi }}</dd>
                <dt class="k">Semester</dt><dd>{{ $m->semester }}</dd>
                <dt class="k">No. HP</dt><dd>{{ $m->no_hp ?? '-' }}</dd>
                <dt class="k">Dosen wali</dt><dd>{{ $m->dosenWali?->user?->name ?? '-' }}</dd>
                <dt class="k">Keahlian</dt><dd>{{ $m->keahlian ?? '-' }}</dd>
                <dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan ?: '-' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Tugas yang diberikan</h2>
            <div class="space-y-2 text-sm">
                @forelse ($tugas as $t)
                    <div class="rounded-xl border border-zinc-200 p-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="font-semibold">{{ $t->judul }}</p>
                            <span class="chip capitalize">{{ $t->status }}</span>
                        </div>
                        @if ($t->deskripsi)<p class="mt-1 text-zinc-700">{{ $t->deskripsi }}</p>@endif
                        <p class="k mt-1">
                            Diberikan {{ \Carbon\Carbon::parse($t->created_at)->format('d M Y') }}
                            @if ($t->tenggat) · Tenggat {{ \Carbon\Carbon::parse($t->tenggat)->format('d M Y') }}@endif
                        </p>
                    </div>
                @empty
                    <p class="text-zinc-500">Belum ada tugas.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('instansi.mahasiswa.tugas', $pengajuan) }}" class="mt-4 grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="label" for="judul">Judul tugas</label>
                    <input id="judul" name="judul" value="{{ old('judul') }}" class="input" placeholder="Contoh: Membuat dashboard monitoring" required>
                    @error('judul')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="tenggat">Tenggat</label>
                    <input id="tenggat" type="date" name="tenggat" value="{{ old('tenggat') }}" class="input">
                </div>
                <div>
                    <label class="label" for="deskripsi">Deskripsi</label>
                    <input id="deskripsi" name="deskripsi" value="{{ old('deskripsi') }}" class="input" placeholder="Opsional">
                </div>
                <div class="sm:col-span-2">
                    <button class="btn-dark">Beri tugas</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Logbook mahasiswa</h2>
            <div class="space-y-2 text-sm">
                @forelse ($logbook as $l)
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="font-semibold">Minggu {{ $l->minggu_ke }} · {{ \Carbon\Carbon::parse($l->tanggal)->format('d M Y') }}</p>
                        <p class="mt-1 text-zinc-700">{{ $l->kegiatan }}</p>
                        @if ($l->kendala)<p class="k mt-1">Kendala: {{ $l->kendala }}</p>@endif
                    </div>
                @empty
                    <p class="text-zinc-500">Belum ada logbook.</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="space-y-3">
        <section class="card">
            <h2 class="card-title mb-3">Umpan balik (monev)</h2>
            <div class="space-y-2 text-sm">
                @forelse ($monev as $v)
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="font-semibold capitalize">{{ str_replace('_', ' ', $v->peran) }}</p>
                        <p class="mt-1 text-zinc-700">{{ $v->umpan_balik }}</p>
                        <p class="k mt-1">{{ \Carbon\Carbon::parse($v->created_at)->format('d M Y H:i') }}</p>
                    </div>
                @empty
                    <p class="text-zinc-500">Belum ada umpan balik.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('instansi.mahasiswa.monev', $pengajuan) }}" class="mt-4 space-y-3 border-t border-zinc-200 pt-4">
                @csrf
                <div>
                    <label class="label" for="logbook_id">Terkait logbook</label>
                    <select id="logbook_id" name="logbook_id" class="input">
                        <option value="">Umum</option>
                        @foreach ($logbook as $l)
                            <option value="{{ $l->id }}" @selected((string) old('logbook_id') === (string) $l->id)>Minggu {{ $l->minggu_ke }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="umpan_balik">Umpan balik</label>
                    <textarea id="umpan_balik" name="umpan_balik" rows="3" class="input" placeholder="Tulis umpan balik untuk mahasiswa" required>{{ old('umpan_balik') }}</textarea>
                    @error('umpan_balik')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button class="btn-dark w-full">Kirim umpan balik</button>
            </form>
        </section>

        <section class="card">
            <h2 class="card-title mb-1">Nilai lapangan</h2>
            <p class="k mb-4">Bobot: tugas 35%, team work 25%, kehadiran/sikap 20%, laporan 20%.</p>
            <form method="POST" action="{{ route('instansi.mahasiswa.nilai', $pengajuan) }}" class="space-y-3">
                @csrf
                @foreach ($aspek as $index => $a)
                    @php
                        $nilaiLama = $detailSaya->firstWhere('aspek', $a['aspek'])?->nilai;
                    @endphp
                    <div>
                        <label class="label" for="nilai-{{ $index }}">{{ $a['aspek'] }} <span class="font-normal text-zinc-400">({{ $a['bobot'] }}%)</span></label>
                        <input id="nilai-{{ $index }}" type="number" min="0" max="100" step="0.01" name="nilai[{{ $index }}]"
                            value="{{ old('nilai.' . $index, $nilaiLama) }}" class="input" placeholder="0–100" required>
                    </div>
                @endforeach
                <button class="btn-dark w-full">Simpan nilai</button>
            </form>
            @if ($nilaiSaya)
                <p class="k mt-3">Total dinilai: <span class="font-semibold text-zinc-900">{{ number_format($nilaiSaya->nilai_total, 2) }}</span></p>
            @endif
        </section>
    </aside>
</div>
@endsection
