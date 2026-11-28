@extends('layouts.app')

@section('title', 'Riwayat Surat')
@section('content')
<div class="mb-6">
    <p class="k">Koordinator Prodi · surat yang sudah ditandatangani</p>
    <h1 class="page-title">Riwayat surat</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Total surat</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $surat->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">sudah di-TTE Koordinator Prodi</p>
    </section>
    <section class="card">
        <p class="k">Sudah dikirim</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $surat->where('status', 'dikirim')->count() }}</p>
        <p class="k mt-1">diterima instansi</p>
    </section>
    <section class="card">
        <p class="k">Menunggu terbit</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $surat->where('status', 'ttd_korprodi')->count() }}</p>
        <p class="k mt-1">untuk Dekanat</p>
    </section>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nama mahasiswa, instansi, atau nomor surat..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status surat</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach (['ttd_korprodi' => 'Menunggu terbit', 'terbit' => 'Terbit', 'dikirim' => 'Dikirim'] as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('korprodi.riwayat') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar surat</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Instansi tujuan</th>
                    <th class="px-5 py-3">Nomor surat</th>
                    <th class="px-5 py-3">Ditandatangani</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($surat as $s)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $s->pengajuan?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $s->pengajuan?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">{{ $s->pengajuan?->kuota?->instansi?->nama ?? '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $s->nomor_surat ?: '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ optional($s->ttd_korprodi_at)->format('d M Y H:i') ?: '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($s->status === 'dikirim')
                                <span class="pill bg-emerald-100 text-emerald-800">Dikirim</span>
                            @elseif ($s->status === 'terbit')
                                <span class="pill bg-zinc-200 text-zinc-800">Terbit</span>
                            @else
                                <span class="pill bg-amber-100 text-amber-800">Menunggu terbit</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('korprodi.surat.show', $s) }}" class="btn-dark px-3 py-1.5">Lihat →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada surat yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
