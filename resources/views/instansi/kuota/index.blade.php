@extends('layouts.app')

@section('title', 'Kuota KP')
@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <p class="k">Instansi · posisi KP eksternal yang dibuka</p>
        <h1 class="page-title">Kuota KP</h1>
    </div>
    <button type="button" onclick="document.getElementById('form-tambah').open = true" class="btn-dark disabled:cursor-not-allowed disabled:opacity-50"
        @disabled(! $periode) title="{{ $periode ? '' : 'Di luar masa periode KP' }}">+ Tambah posisi</button>
</div>

@if ($periode)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm">
        <span><b class="text-emerald-700">Periode {{ $periode->nama }} sedang berjalan.</b> Kuota bisa ditambah dan diubah sampai {{ $periode->tanggal_tutup->translatedFormat('d F Y') }}.</span>
    </div>
@else
    <div class="mb-4 rounded-2xl border border-amber-200 bg-white px-4 py-3 text-sm text-zinc-700">
        <b class="text-amber-800">Di luar masa periode KP.</b> Tambah, ubah, dan publikasi kuota dinonaktifkan.
        {{ $berikutnya ? 'Periode '.$berikutnya->nama.' dibuka mulai '.$berikutnya->tanggal_buka->translatedFormat('d F Y').'.' : 'Tunggu Koordinator KP membuka periode baru.' }}
        Kuota yang sudah ada tetap bisa ditutup.
    </div>
@endif

@php
    $totalKuota = (int) $semua->sum('jumlah_kuota');
    $totalTerisi = (int) $semua->sum('kuota_terisi');
    $sisa = max(0, $totalKuota - $totalTerisi);
@endphp
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Kuota tersisa</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $sisa }}</p>
        <p class="mt-3 text-sm text-zinc-400">dari {{ $totalKuota }} posisi yang Anda buka</p>
    </section>
    <section class="card">
        <p class="k">Sudah terisi</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $totalTerisi }}</p>
        <p class="k mt-1">mahasiswa diterima</p>
    </section>
    <section class="card">
        <p class="k">Jumlah posisi</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->count() }}</p>
        <p class="k mt-1">eksternal</p>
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

@if ($periode)
<details id="form-tambah" class="card mb-4">
    <summary class="cursor-pointer font-semibold">Tambah posisi KP baru</summary>
    <div class="mt-4 border-t border-zinc-200 pt-4">
        @include('instansi.kuota._form', ['item' => null])
    </div>
</details>
@endif

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Judul, deskripsi, atau skill..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach (['draft' => 'Draft', 'dipublikasikan' => 'Dipublikasikan', 'ditutup' => 'Ditutup'] as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="periode_id" class="label">Periode</label>
        <select id="periode_id" name="periode_id" class="input">
            <option value="">Semua</option>
            @foreach ($periodes as $opsi)
                <option value="{{ $opsi->id }}" @selected($periodeId === $opsi->id)>{{ $opsi->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2 sm:col-span-4">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('instansi.kuota.index') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar posisi KP</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Posisi</th>
                    <th class="px-5 py-3">Periode / Mode</th>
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
                            <p class="k mt-1 line-clamp-2">{{ $k->deskripsi ?: 'Tanpa deskripsi' }}</p>
                            @if ($k->skill_dibutuhkan)<p class="k">Skill: {{ $k->skill_dibutuhkan }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-medium">{{ $k->periode?->nama ?? '-' }}</p>
                            <p class="k mt-1 capitalize">{{ $k->mode }}</p>
                            <p class="k">{{ $k->tanggal_mulai->format('d M Y') }} – {{ $k->tanggal_selesai->format('d M Y') }}</p>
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
                            @if ($k->bisaDiubah($periode))
                                <details class="text-left">
                                    <summary class="cursor-pointer text-sm font-semibold text-zinc-700 hover:text-zinc-900">Ubah</summary>
                                    <div class="mt-3 rounded-xl border border-zinc-200 bg-zinc-50 p-4">
                                        @include('instansi.kuota._form', ['item' => $k])
                                    </div>
                                </details>
                            @else
                                <span class="text-sm text-zinc-400" title="Hanya kuota pada periode yang sedang berjalan yang bisa diubah">Terkunci</span>
                            @endif
                            @if ($k->status !== 'ditutup')
                                <form method="POST" action="{{ route('instansi.kuota.status', $k) }}" class="mt-2"
                                    onsubmit="return confirm('Tutup posisi ini? Mahasiswa tidak akan bisa mendaftar lagi.')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="ditutup">
                                    <button class="btn-ghost px-3 py-1.5 text-xs hover:text-red-700">Tutup posisi</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada posisi yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
