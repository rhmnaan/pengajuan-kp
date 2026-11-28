@extends('layouts.app')
@section('title', 'Mahasiswa Bimbingan')
@section('content')
<div class="mb-6">
    <p class="k">Dosen pembimbing · pembimbing lapangan KP internal</p>
    <h1 class="page-title">Mahasiswa bimbingan</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Total mahasiswa bimbingan</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $semua->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">Baca logbook, beri umpan balik (monev), beri tugas untuk KP internal, dan input nilai.</p>
    </section>
    <section class="card">
        <p class="k">Sedang berjalan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->whereIn('status', ['diterima', 'berjalan', 'penyusunan_laporan'])->count() }}</p>
        <p class="k mt-1">belum dinilai</p>
    </section>
    <section class="card">
        <p class="k">Selesai dinilai</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->whereIn('status', ['dinilai', 'terverifikasi', 'selesai'])->count() }}</p>
        <p class="k mt-1">nilai sudah direkap</p>
    </section>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nama, NIM, atau judul..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach ($statusList as $val)
                <option value="{{ $val }}" @selected($status === $val)>{{ \App\Models\PengajuanKp::STATUS_LABEL[$val] ?? $val }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('dosen.bimbingan.index') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar mahasiswa</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Tempat / Topik</th>
                    <th class="px-5 py-3">Peran Anda</th>
                    <th class="px-5 py-3">Logbook</th>
                    <th class="px-5 py-3">Nilai Anda</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($pengajuan as $p)
                    @php
                        $r = $peran[$p->id];
                        $nilai = $penilaianSaya[$p->id] ?? collect();
                    @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p->mahasiswa->user->name }}</p>
                            <p class="k mt-1">NIM {{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="max-w-xs px-5 py-4">
                            <p class="font-medium">{{ $p->kuota->pembuka() }}</p>
                            <p class="k mt-1"><span class="capitalize">{{ $p->jenis }}</span> · {{ $p->judul_usulan }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-1">
                                @if ($r['pembimbing'])<span class="chip">Dosen pembimbing</span>@endif
                                @if ($r['lapangan'])<span class="chip">Pembimbing lapangan</span>@endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold">{{ $jumlahLogbook[$p->id] ?? 0 }} entri</p>
                            <p class="k mt-1">{{ $jumlahMonevSaya[$p->id] ?? 0 }} umpan balik Anda</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @forelse ($nilai as $n)
                                <p><span class="font-semibold">{{ number_format($n->nilai_total, 2) }}</span> <span class="k">{{ $n->peran === 'dosen_pembimbing' ? 'pembimbing' : 'lapangan' }}</span></p>
                            @empty
                                <p class="k">belum diinput</p>
                            @endforelse
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('dosen.bimbingan.show', $p) }}" class="btn-dark px-3 py-1.5">Kelola →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada mahasiswa bimbingan{{ $cari || $status ? ' yang cocok dengan filter' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
