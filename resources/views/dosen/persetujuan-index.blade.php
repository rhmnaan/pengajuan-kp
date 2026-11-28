@extends('layouts.app')
@section('title', 'Persetujuan Mahasiswa Wali')
@section('content')
<div class="mb-6">
    <p class="k">Dosen wali</p>
    <h1 class="page-title">Persetujuan pengajuan KP</h1>
</div>

<div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Menunggu keputusan Anda</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">Setujui untuk membubuhkan TTE dosen wali pada surat pengantar, atau kembalikan dengan catatan revisi.</p>
    </section>
    <section class="card">
        <p class="k">Eksternal</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $menunggu->where('jenis', 'eksternal')->count() }}</p>
        <p class="k mt-1">menunggu</p>
    </section>
    <section class="card">
        <p class="k">Riwayat</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $riwayat->count() }}</p>
        <p class="k mt-1">pengajuan diputuskan</p>
    </section>
</div>

<section class="card mb-3 p-0">
    <h2 class="card-title px-5 pt-5">Menunggu persetujuan</h2>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-zinc-200 text-left text-zinc-500">
                <tr><th class="px-5 py-2.5 font-medium">Mahasiswa</th><th class="py-2.5 font-medium">Jenis</th><th class="py-2.5 font-medium">Tujuan</th><th class="py-2.5 font-medium">Diajukan</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($menunggu as $p)
                    <tr class="border-b border-zinc-100 last:border-0 hover:bg-zinc-50">
                        <td class="px-5 py-3"><p class="font-semibold">{{ $p->mahasiswa->user->name }}</p><p class="k">{{ $p->mahasiswa->nim }}</p></td>
                        <td><span class="chip capitalize">{{ $p->jenis }}</span></td>
                        <td class="pr-4">{{ $p->kuota->pembuka() }}<p class="k">{{ $p->kuota->judul }}</p></td>
                        <td class="whitespace-nowrap pr-4">{{ $p->created_at->format('d M Y') }}</td>
                        <td class="pr-5 text-right"><a href="{{ route('dosen.persetujuan.show', $p) }}" class="btn-dark px-3 py-1.5">Tinjau →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">Tidak ada pengajuan yang menunggu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card p-0">
    <h2 class="card-title px-5 pt-5">Riwayat mahasiswa wali</h2>
    <div class="mt-3">
        @forelse ($riwayat as $p)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-5 py-3 text-sm last:border-0">
                <p><span class="font-semibold">{{ $p->mahasiswa->user->name }}</span> <span class="text-zinc-500">· {{ $p->kuota->pembuka() }}</span></p>
                <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-zinc-500">Belum ada riwayat.</p>
        @endforelse
    </div>
</section>
@endsection
