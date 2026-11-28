@extends('layouts.app')
@section('title', 'Konfirmasi Mahasiswa Internal')
@section('content')
<div class="mb-6">
    <p class="k">Dosen pembuka kuota · KP internal</p>
    <h1 class="page-title">Konfirmasi mahasiswa internal</h1>
</div>

<div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Menunggu konfirmasi Anda</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">Pengajuan yang memilih topik Anda dan sudah disetujui dosen wali. Terima untuk menjadi pembimbing lapangan, atau tolak agar mahasiswa memilih topik lain.</p>
    </section>
    <section class="card">
        <p class="k">Topik internal</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $kuotaSaya->count() }}</p>
        <p class="k mt-1">{{ $kuotaSaya->where('status', 'dipublikasikan')->count() }} dipublikasikan</p>
    </section>
    <section class="card">
        <p class="k">Sisa kuota</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $kuotaSaya->where('status', 'dipublikasikan')->sum(fn ($k) => $k->sisa()) }}</p>
        <p class="k mt-1">dari topik yang dipublikasikan</p>
    </section>
</div>

<section class="card mb-3 p-0">
    <h2 class="card-title px-5 pt-5">Menunggu konfirmasi</h2>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-zinc-200 text-left text-zinc-500">
                <tr>
                    <th class="px-5 py-2.5 font-medium">Mahasiswa</th>
                    <th class="py-2.5 font-medium">Topik</th>
                    <th class="py-2.5 font-medium">Dosen wali</th>
                    <th class="py-2.5 font-medium">Sisa kuota</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menunggu as $p)
                    <tr class="border-b border-zinc-100 last:border-0 hover:bg-zinc-50">
                        <td class="px-5 py-3"><p class="font-semibold">{{ $p->mahasiswa->user->name }}</p><p class="k">{{ $p->mahasiswa->nim }} · IPK {{ $p->mahasiswa->ipk }}</p></td>
                        <td class="pr-4">{{ $p->kuota->judul }}<p class="k">{{ $p->judul_usulan }}</p></td>
                        <td class="pr-4">{{ $p->mahasiswa->dosenWali?->user?->name ?? '-' }}</td>
                        <td class="whitespace-nowrap pr-4">
                            <span class="chip {{ $p->kuota->sisa() < 1 ? 'bg-red-50 text-red-700' : '' }}">{{ $p->kuota->sisa() }} / {{ $p->kuota->jumlah_kuota }}</span>
                        </td>
                        <td class="pr-5 text-right"><a href="{{ route('dosen.konfirmasi.show', $p) }}" class="btn-dark px-3 py-1.5">Tinjau →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">Tidak ada pengajuan yang menunggu konfirmasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card p-0">
    <h2 class="card-title px-5 pt-5">Riwayat konfirmasi</h2>
    <div class="mt-3">
        @forelse ($riwayat as $p)
            @php $keputusan = $p->persetujuan->first(); @endphp
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-5 py-3 text-sm last:border-0">
                <div class="min-w-0">
                    <p><span class="font-semibold">{{ $p->mahasiswa->user->name }}</span> <span class="text-zinc-500">· {{ $p->kuota->judul }}</span></p>
                    <p class="k">
                        {{ $keputusan?->keputusan === 'disetujui' ? 'Diterima' : 'Ditolak' }}
                        {{ $keputusan?->diputuskan_at?->format('d M Y') }}
                        @if ($keputusan?->catatan) · “{{ $keputusan->catatan }}”@endif
                    </p>
                </div>
                <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-zinc-500">Belum ada riwayat.</p>
        @endforelse
    </div>
</section>
@endsection
