@extends('layouts.app')
@section('title', 'Nilai KP')
@section('content')
<div class="mb-6">
    <p class="k">Nilai akhir setelah disahkan Koordinator KP</p>
    <h1 class="page-title">Nilai KP</h1>
</div>

@if (! $pengajuan)
    @include('mahasiswa.partials.belum-kp')
@elseif (! $disahkan)
    <section class="card py-12 text-center">
        <p class="text-lg font-semibold">Nilai belum tersedia</p>
        <p class="k mx-auto mt-1 max-w-md">
            @if (! $nilai)
                Nilai muncul setelah pembimbing lapangan dan dosen pembimbing memberi nilai, lalu disahkan Koordinator KP.
            @elseif ($nilai->status_verifikasi === 'perlu_perbaikan')
                Koordinator KP meminta perbaikan berkas nilai: {{ $nilai->verifikasi_catatan }}
            @else
                Nilai sudah direkap dan sedang diverifikasi Koordinator KP.
            @endif
        </p>
    </section>
@else
    <div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <section class="card-dark col-span-2 flex items-center gap-6">
            <p class="text-7xl font-bold leading-none tracking-tight text-white">{{ $nilai->nilai_huruf }}</p>
            <div>
                <p class="text-[13px] text-zinc-400">Nilai akhir</p>
                <p class="text-3xl font-bold tracking-tight text-white">{{ number_format($nilai->nilai_angka, 2) }}</p>
                <p class="mt-1 text-sm text-zinc-400">Rata-rata nilai pembimbing lapangan dan dosen pembimbing</p>
            </div>
        </section>
        <section class="card">
            <p class="k">Disahkan</p>
            <p class="mt-1 text-xl font-bold tracking-tight">{{ \Illuminate\Support\Carbon::parse($nilai->diverifikasi_at)->translatedFormat('d M Y') }}</p>
            <p class="k mt-1">oleh Koordinator KP</p>
        </section>
        <section class="card">
            <p class="k">SIAKAD</p>
            <p class="mt-1 text-xl font-bold tracking-tight">{{ $nilai->dikirim_siakad_at ? 'Terkirim' : 'Menunggu' }}</p>
            <p class="k mt-1">{{ $nilai->dikirim_siakad_at ? \Illuminate\Support\Carbon::parse($nilai->dikirim_siakad_at)->translatedFormat('d M Y') : 'dikirim saat berkas diarsip staff' }}</p>
        </section>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($penilaian as $p)
            <section class="card">
                <div class="mb-3 flex items-baseline justify-between gap-2">
                    <div>
                        <h2 class="card-title">{{ $p->peran === 'dosen_pembimbing' ? 'Dosen pembimbing' : 'Pembimbing lapangan' }}</h2>
                        <p class="k">{{ $p->penilai }}</p>
                    </div>
                    <p class="text-2xl font-bold tracking-tight">{{ number_format($p->nilai_total, 2) }}</p>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase text-zinc-500"><tr><th class="py-1.5">Aspek</th><th class="py-1.5 text-right">Bobot</th><th class="py-1.5 text-right">Nilai</th></tr></thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($detail[$p->id] ?? [] as $d)
                            <tr><td class="py-1.5">{{ $d->aspek }}</td><td class="py-1.5 text-right text-zinc-500">{{ $d->bobot }}%</td><td class="py-1.5 text-right font-medium">{{ rtrim(rtrim(number_format($d->nilai, 2), '0'), '.') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>
@endif
@endsection
