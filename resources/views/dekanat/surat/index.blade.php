@extends('layouts.app')

@section('title', 'Surat Siap Terbit')
@section('content')
<div class="mb-6">
    <p class="k">Dekanat · penerbitan surat pengantar resmi</p>
    <h1 class="page-title">Surat siap terbit</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Siap diterbitkan</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">surat sudah di-TTE dosen wali dan Koordinator Prodi</p>
    </section>
    <section class="card">
        <p class="k">Terbit bulan ini</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $terbitBulanIni }}</p>
        <p class="k mt-1">{{ now()->translatedFormat('F Y') }}</p>
    </section>
    <a href="{{ route('dekanat.arsip') }}" class="card group block transition hover:border-zinc-900">
        <p class="k flex items-center justify-between">Arsip surat <span class="text-zinc-400 transition group-hover:translate-x-1 group-hover:text-zinc-900">→</span></p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $totalTerbit }}</p>
        <p class="k mt-1">total surat terbit</p>
    </a>
</div>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Menunggu nomor & TTE Dekan</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Instansi tujuan</th>
                    <th class="px-5 py-3">Judul pengajuan</th>
                    <th class="px-5 py-3">TTE Korprodi</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($menunggu as $s)
                    @php $p = $s->pengajuan; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $p?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4 font-medium">{{ $s->instansi?->nama ?? '-' }}</td>
                        <td class="max-w-sm px-5 py-4">{{ $p?->judul_usulan ?? '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill bg-emerald-100 text-emerald-800">Sudah</span>
                            <p class="k mt-1">{{ optional($s->ttd_korprodi_at)->format('d M Y H:i') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('dekanat.surat.show', $s) }}" class="btn-dark px-3 py-1.5">Tinjau & terbitkan →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada surat yang siap diterbitkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
