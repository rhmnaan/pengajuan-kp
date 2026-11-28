@extends('layouts.app')

@section('title', 'Pre-check Laporan')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="k">Koordinator KP · kelengkapan laporan akhir</p>
        <h1 class="page-title">Pre-check laporan</h1>
    </div>
    <div class="inline-flex rounded-xl border border-zinc-200 bg-white p-1">
        @foreach ([
            'semua' => 'Semua',
            'menunggu' => 'Menunggu',
            'lengkap' => 'Lengkap',
            'perlu_perbaikan' => 'Perlu perbaikan',
        ] as $val => $label)
            <a href="{{ route('koordinator.precheck.index', ['filter' => $val]) }}"
               class="rounded-lg px-3.5 py-2 text-sm font-medium {{ $filter === $val ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Menunggu pre-check</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu }}</p>
        <p class="mt-3 text-sm text-zinc-400">laporan akhir belum dinilai kelengkapannya</p>
    </section>
    <section class="card">
        <p class="k">Lengkap</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $lengkap }}</p>
        <p class="k mt-1">lanjut ke seminar</p>
    </section>
    <section class="card lg:col-start-2">
        <p class="k">Perlu perbaikan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $perluPerbaikan }}</p>
        <p class="k mt-1">menunggu unggah ulang mahasiswa</p>
    </section>
</div>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Laporan masuk</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Judul KP</th>
                    <th class="px-5 py-3">Berkas laporan</th>
                    <th class="px-5 py-3">Status pengajuan</th>
                    <th class="px-5 py-3">Hasil pre-check</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($laporan as $p)
                    @php $file = $p->berkas->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->sortByDesc('id')->first(); @endphp
                    <tr class="align-top hover:bg-zinc-50">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold">{{ $p->mahasiswa->user->name }}</p>
                            <p class="k">{{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="max-w-xs px-5 py-4">
                            <p class="font-medium">{{ $p->judul_usulan }}</p>
                            <p class="k">{{ $p->kuota->pembuka() }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-medium">{{ $file?->nama_file ?? '-' }}</p>
                            <p class="k">{{ $file ? strtoupper($file->jenis).' · '.$file->ukuran.' KB' : '-' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($p->precheck_status === 'lengkap')
                                <span class="pill bg-emerald-100 text-emerald-800">Lengkap</span>
                            @elseif ($p->precheck_status === 'perlu_perbaikan')
                                <span class="pill bg-red-100 text-red-700">Perlu perbaikan</span>
                            @else
                                <span class="pill bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('koordinator.precheck.show', $p) }}" class="btn-dark px-3 py-1.5 text-xs">Tinjau →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada laporan akhir yang masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
