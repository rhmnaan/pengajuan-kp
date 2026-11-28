@extends('layouts.app')
@section('title', 'Arsip Berkas')
@section('content')
<div class="mb-6">
    <p class="k">Staff administrasi · kelengkapan berkas dan pengiriman nilai ke SIAKAD</p>
    <h1 class="page-title">Arsip berkas</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Siap diarsip</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $jumlahSiap }}</p>
        <p class="mt-3 text-sm text-zinc-400">nilai sudah disahkan Koordinator KP</p>
    </section>
    <section class="card col-span-2 lg:col-span-1">
        <p class="k">Sudah diarsip</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $jumlahArsip }}</p>
        <p class="k mt-1">KP selesai, nilai terkirim</p>
    </section>
</div>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-1 rounded-xl border border-zinc-200 bg-white p-1 text-sm font-medium">
        @foreach (['siap' => "Siap diarsip ({$jumlahSiap})", 'arsip' => "Sudah diarsip ({$jumlahArsip})"] as $key => $label)
            <a href="{{ route('staff.arsip.index', ['tab' => $key]) }}"
               class="rounded-lg px-3.5 py-1.5 {{ $tab === $key ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" class="flex gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input name="q" value="{{ $cari }}" placeholder="Nama, NIM, atau judul..." class="input w-64">
        <button class="btn-dark">Cari</button>
    </form>
</div>

<section class="card overflow-hidden p-0">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Tempat KP</th>
                    <th class="px-5 py-3">Nilai</th>
                    <th class="px-5 py-3">Kelengkapan</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($pengajuan as $p)
                    @php
                        $cek = collect($kelengkapan[$p->id])->where('wajib', true);
                        $lengkap = $cek->every(fn ($c) => $c['ada']);
                        $n = $nilai[$p->id] ?? null;
                    @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p->mahasiswa->user->name }}</p>
                            <p class="k mt-1">NIM {{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-medium">{{ $p->kuota->pembuka() }}</p>
                            <p class="k mt-1">KP {{ $p->jenis }} · {{ $p->judul_usulan }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($n)<span class="text-lg font-bold">{{ $n->nilai_huruf }}</span> <span class="k">{{ number_format($n->nilai_angka, 2) }}</span>@else - @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($lengkap)
                                <span class="pill bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Lengkap</span>
                            @else
                                <span class="pill bg-red-50 text-red-700 ring-1 ring-red-200">Kurang {{ $cek->where('ada', false)->count() }}</span>
                            @endif
                            <p class="k mt-1">{{ $cek->where('ada', true)->count() }}/{{ $cek->count() }} berkas wajib</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('staff.arsip.show', $p) }}" class="{{ $tab === 'siap' ? 'btn-dark' : 'btn-ghost' }} px-3 py-1.5">{{ $tab === 'siap' ? 'Periksa & arsipkan →' : 'Lihat' }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">{{ $tab === 'siap' ? 'Tidak ada berkas yang menunggu diarsip.' : 'Belum ada berkas yang diarsip.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
