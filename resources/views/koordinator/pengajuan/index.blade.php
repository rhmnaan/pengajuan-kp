@extends('layouts.app')

@section('title', 'Monitoring Pengajuan')
@section('content')
<div class="mb-6">
    <p class="k">Koordinator KP · seluruh pengajuan dan statusnya</p>
    <h1 class="page-title">Monitoring pengajuan</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Total pengajuan</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $counts->sum() }}</p>
        <p class="mt-3 text-sm text-zinc-400">dari seluruh periode KP</p>
    </section>
    <section class="card">
        <p class="k">Menunggu persetujuan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $counts->get('diajukan', 0) }}</p>
        <p class="k mt-1">status diajukan</p>
    </section>
    <section class="card">
        <p class="k">Selesai</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $counts->get('selesai', 0) }}</p>
        <p class="k mt-1">nilai terkirim ke SIAKAD</p>
    </section>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-5">
    <div class="sm:col-span-2">
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nama, NIM, atau judul pengajuan..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua status</option>
            @foreach (\App\Models\PengajuanKp::STATUS_LABEL as $val => $label)
                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="jenis" class="label">Jenis</label>
        <select id="jenis" name="jenis" class="input">
            <option value="">Semua</option>
            @foreach (['eksternal' => 'Eksternal', 'internal' => 'Internal'] as $val => $label)
                <option value="{{ $val }}" @selected($jenis === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="periode_id" class="label">Periode</label>
        <select id="periode_id" name="periode_id" class="input">
            <option value="">Semua</option>
            @foreach ($periodes as $periode)
                <option value="{{ $periode->id }}" @selected($periodeId === $periode->id)>{{ $periode->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2 sm:col-span-5">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('koordinator.pengajuan.index') }}" class="btn-ghost">Reset</a>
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
                    <th class="px-5 py-3">Judul pengajuan</th>
                    <th class="px-5 py-3">Jenis &amp; tujuan</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Diajukan</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($pengajuan as $p)
                    <tr class="align-top hover:bg-zinc-50">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold">{{ $p->mahasiswa->user->name }}</p>
                            <p class="k">{{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="max-w-xs px-5 py-4">
                            <p class="font-medium">{{ $p->judul_usulan }}</p>
                            <p class="k">{{ $p->kuota->periode?->nama ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <span class="chip capitalize">{{ $p->jenis }}</span>
                            <p class="k mt-2">{{ $p->kuota->pembuka() }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $p->created_at->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('koordinator.pengajuan.show', $p) }}" class="btn-dark px-3 py-1.5 text-xs">Detail →</a>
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
