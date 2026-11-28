@extends('layouts.app')

@section('title', 'Verifikasi Nilai')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="k">Koordinator KP · pengesahan nilai akhir</p>
        <h1 class="page-title">Verifikasi nilai</h1>
    </div>
    <div class="inline-flex rounded-xl border border-zinc-200 bg-white p-1">
        @foreach ([
            'semua' => 'Semua',
            'menunggu' => 'Menunggu',
            'perlu_perbaikan' => 'Perlu perbaikan',
            'disahkan' => 'Disahkan',
        ] as $val => $label)
            <a href="{{ route('koordinator.verifikasi.index', ['filter' => $val]) }}"
               class="rounded-lg px-3.5 py-2 text-sm font-medium {{ $filter === $val ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Menunggu verifikasi</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu }}</p>
        <p class="mt-3 text-sm text-zinc-400">nilai sudah direkap dan siap disahkan</p>
    </section>
    <section class="card">
        <p class="k">Disahkan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $disahkan }}</p>
        <p class="k mt-1">siap diteruskan ke SIAKAD</p>
    </section>
    <section class="card">
        <p class="k">Perlu perbaikan berkas</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $perluPerbaikan }}</p>
        <p class="k mt-1">menunggu perbaikan nilai/berkas</p>
    </section>
</div>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Rekap nilai akhir</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Judul KP</th>
                    <th class="px-5 py-3">Nilai</th>
                    <th class="px-5 py-3">Status verifikasi</th>
                    <th class="px-5 py-3">Diverifikasi</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($nilai as $n)
                    <tr class="align-top hover:bg-zinc-50">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold">{{ $n->nama_mahasiswa }}</p>
                            <p class="k">{{ $n->nim }}</p>
                        </td>
                        <td class="max-w-xs px-5 py-4">
                            <p class="font-medium">{{ $n->judul_usulan }}</p>
                            <p class="k capitalize">{{ $n->jenis }} · status {{ str_replace('_', ' ', $n->status_pengajuan) }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="text-xl font-bold tracking-tight">{{ $n->nilai_angka }}</p>
                            <p class="k">Huruf {{ $n->nilai_huruf }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($n->status_verifikasi === 'disahkan')
                                <span class="pill bg-emerald-100 text-emerald-800">Disahkan</span>
                            @elseif ($n->status_verifikasi === 'perlu_perbaikan')
                                <span class="pill bg-red-100 text-red-700">Perlu perbaikan</span>
                            @else
                                <span class="pill bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $n->diverifikasi_at ? \Carbon\Carbon::parse($n->diverifikasi_at)->format('d M Y') : '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('koordinator.verifikasi.show', $n->pengajuan_id) }}" class="btn-dark px-3 py-1.5 text-xs">Tinjau →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada nilai yang direkap.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
