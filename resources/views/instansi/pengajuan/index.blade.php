@extends('layouts.app')

@section('title', 'Pengajuan Masuk')
@section('content')
<div class="mb-6">
    <p class="k">Instansi · surat pengantar yang masuk</p>
    <h1 class="page-title">Pengajuan masuk</h1>
</div>

@php
    $menunggu = $semua->where('balasan', 'menunggu')->count();
@endphp
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Menunggu balasan</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu }}</p>
        <p class="mt-3 text-sm text-zinc-400">pengajuan perlu ditandai diterima atau ditolak</p>
    </section>
    <section class="card">
        <p class="k">Surat dikirim</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->where('status', 'dikirim')->count() }}</p>
        <p class="k mt-1">sudah sampai ke instansi</p>
    </section>
    <section class="card">
        <p class="k">Diterima</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->where('balasan', 'diterima')->count() }}</p>
        <p class="k mt-1">ditandai di sistem</p>
    </section>
</div>

<div class="card mb-4 border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
    Penandaan diterima/ditolak di sistem bersifat internal. Surat balasan resmi tetap diunggah oleh mahasiswa pada berkas pengajuan.
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nama mahasiswa, judul, atau nomor surat..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status surat</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach (['draft' => 'Draft', 'ttd_dosen_wali' => 'TTD dosen wali', 'ttd_korprodi' => 'TTD korprodi', 'terbit' => 'Terbit', 'dikirim' => 'Dikirim'] as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="balasan" class="label">Balasan</label>
        <select id="balasan" name="balasan" class="input">
            <option value="">Semua</option>
            @foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $key => $label)
                <option value="{{ $key }}" @selected($balasan === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2 sm:col-span-4">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('instansi.pengajuan.index') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar pengajuan</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Judul / Tujuan</th>
                    <th class="px-5 py-3">Surat</th>
                    <th class="px-5 py-3">Berkas</th>
                    <th class="px-5 py-3">Balasan</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($surat as $s)
                    @php $p = $s->pengajuan; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $p?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <p class="font-medium">{{ $p?->judul_usulan ?? '-' }}</p>
                            <p class="k mt-1">{{ $p?->kuota?->judul ?? '-' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-medium">{{ $s->nomor_surat ?: 'Tanpa nomor' }}</p>
                            <p class="k mt-1 capitalize">{{ str_replace('_', ' ', $s->status) }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($p?->berkas ?? [] as $b)
                                    <a href="{{ asset('storage/' . $b->path) }}" target="_blank"
                                        class="chip hover:bg-zinc-200">{{ strtoupper($b->jenis) }}</a>
                                @empty
                                    <span class="k">Belum ada</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($s->balasan === 'diterima')
                                <span class="pill bg-emerald-100 text-emerald-800">Diterima</span>
                            @elseif ($s->balasan === 'ditolak')
                                <span class="pill bg-red-100 text-red-700">Ditolak</span>
                            @else
                                <span class="pill bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                            @if ($s->balasan_at)<p class="k mt-1">{{ $s->balasan_at->format('d M Y') }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('instansi.pengajuan.show', $s) }}" class="btn-dark px-3 py-1.5">Tinjau →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada pengajuan yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
