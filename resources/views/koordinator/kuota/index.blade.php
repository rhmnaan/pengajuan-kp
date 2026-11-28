@extends('layouts.app')

@section('title', 'Monitoring Kuota')
@section('content')
<div class="mb-6">
    <p class="k">Koordinator KP · seluruh kuota instansi dan dosen</p>
    <h1 class="page-title">Monitoring kuota</h1>
</div>

@php
    $totalKuota = (int) $semua->sum('jumlah_kuota');
    $totalTerisi = (int) $semua->sum('kuota_terisi');
    $sisa = max(0, $totalKuota - $totalTerisi);
@endphp
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Kuota tersisa</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $sisa }}</p>
        <p class="mt-3 text-sm text-zinc-400">dari {{ $totalKuota }} posisi yang dibuka</p>
    </section>
    <section class="card">
        <p class="k">Sudah terisi</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $totalTerisi }}</p>
        <p class="k mt-1">mahasiswa diterima</p>
    </section>
    <section class="card">
        <p class="k">Jumlah posisi</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->count() }}</p>
        <p class="k mt-1">eksternal + internal</p>
    </section>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-5">
    <div class="sm:col-span-2">
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Judul, skill, instansi, atau dosen..." class="input">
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
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach (['draft' => 'Draft', 'dipublikasikan' => 'Dipublikasikan', 'ditutup' => 'Ditutup'] as $val => $label)
                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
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
        <a href="{{ route('koordinator.kuota.index') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar kuota KP</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Posisi &amp; pembuka</th>
                    <th class="px-5 py-3">Jenis / Periode</th>
                    <th class="px-5 py-3">Kuota</th>
                    <th class="px-5 py-3">Proposal</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($kuota as $k)
                    @php $persen = $k->jumlah_kuota > 0 ? round($k->kuota_terisi / $k->jumlah_kuota * 100) : 0; @endphp
                    <tr class="align-top">
                        <td class="max-w-sm px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $k->judul }}</p>
                            <p class="k mt-1">Dibuka oleh {{ $k->pembuka() }}</p>
                            <p class="k">{{ ucfirst($k->mode) }} · {{ $k->tanggal_mulai->format('d M Y') }} – {{ $k->tanggal_selesai->format('d M Y') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="chip capitalize">{{ $k->jenis }}</span>
                            <p class="k mt-2">{{ $k->periode?->nama ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold">{{ $k->kuota_terisi }} / {{ $k->jumlah_kuota }}</p>
                            <div class="mt-2 h-1.5 w-32 overflow-hidden rounded-full bg-zinc-200">
                                <div class="h-full rounded-full bg-zinc-900" style="width: {{ $persen }}%"></div>
                            </div>
                            <p class="k mt-1">Sisa {{ $k->sisa() }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($k->wajib_proposal)
                                <span class="pill bg-amber-100 text-amber-800">Wajib</span>
                            @else
                                <span class="pill bg-zinc-100 text-zinc-700">Tidak wajib</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($k->status === 'dipublikasikan')
                                <span class="pill bg-emerald-100 text-emerald-800">Dipublikasikan</span>
                            @elseif ($k->status === 'ditutup')
                                <span class="pill bg-red-100 text-red-700">Ditutup</span>
                            @else
                                <span class="pill bg-zinc-200 text-zinc-800">Draft</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            @if ($k->status !== 'ditutup')
                                <form method="POST" action="{{ route('koordinator.kuota.status', $k) }}"
                                    onsubmit="return confirm('Tutup kuota ini? Mahasiswa tidak akan bisa mendaftar lagi.')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn-ghost px-3 py-1.5 text-xs hover:text-red-700">Tutup kuota</button>
                                </form>
                            @else
                                <span class="k">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada kuota yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
