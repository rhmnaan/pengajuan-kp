@extends('layouts.app')

@section('title', 'Tinjau Rekap Nilai')
@section('content')
<a href="{{ route('koordinator.verifikasi.index') }}" class="back">← Daftar verifikasi nilai</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }}</p>
        <h1 class="page-title">{{ $pengajuan->judul_usulan }}</h1>
        <p class="mt-1 text-sm text-zinc-600">{{ $pengajuan->mahasiswa->user->name }} · {{ $pengajuan->mahasiswa->nim }}</p>
    </div>
    <span class="pill {{ $nilaiAkhir->status_verifikasi === 'disahkan' ? 'bg-emerald-100 text-emerald-800' : ($nilaiAkhir->status_verifikasi === 'perlu_perbaikan' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
        {{ ['menunggu' => 'Menunggu', 'perlu_perbaikan' => 'Perlu perbaikan', 'disahkan' => 'Disahkan'][$nilaiAkhir->status_verifikasi] ?? $nilaiAkhir->status_verifikasi }}
    </span>
</div>

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="k">Nilai akhir</p>
                <p class="mt-0.5 text-2xl font-bold tracking-tight">{{ $nilaiAkhir->nilai_angka }}</p>
            </div>
            <div class="card p-4">
                <p class="k">Nilai huruf</p>
                <p class="mt-0.5 text-2xl font-bold tracking-tight">{{ $nilaiAkhir->nilai_huruf }}</p>
            </div>
            <div class="card p-4">
                <p class="k">Status pengajuan</p>
                <p class="mt-0.5 truncate text-lg font-bold tracking-tight">{{ $pengajuan->statusLabel() }}</p>
            </div>
        </section>

        @foreach ($penilaian as $pen)
            <section class="card overflow-hidden p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-5 py-4">
                    <div>
                        <h2 class="card-title capitalize">{{ str_replace('_', ' ', $pen->peran) }}</h2>
                        <p class="k">{{ $pen->penilai }}</p>
                    </div>
                    <p class="text-xl font-bold tracking-tight">{{ number_format($pen->nilai_total, 2) }}</p>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                        <tr><th class="px-5 py-2.5 font-medium">Aspek</th><th class="px-5 py-2.5 font-medium">Bobot</th><th class="px-5 py-2.5 font-medium">Nilai</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($detail->get($pen->id, collect()) as $d)
                            <tr>
                                <td class="px-5 py-2.5">{{ $d->aspek }}</td>
                                <td class="whitespace-nowrap px-5 py-2.5 text-zinc-500">{{ $d->bobot }}%</td>
                                <td class="whitespace-nowrap px-5 py-2.5 font-medium">{{ $d->nilai }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-4 text-center text-zinc-500"> Belum ada rincian aspek.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach

        @if ($nilaiAkhir->verifikasi_catatan)
            <section class="rounded-2xl border border-red-200 bg-white p-5 text-sm">
                <p class="font-semibold text-red-700">Catatan perbaikan berkas</p>
                <p class="mt-1 text-zinc-700">{{ $nilaiAkhir->verifikasi_catatan }}</p>
            </section>
        @endif
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        <section class="card">
            <h2 class="card-title mb-3">Kelengkapan berkas</h2>
            @forelse ($pengajuan->berkas as $b)
                <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="mb-2 flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $b->nama_file }}</span><span class="k">{{ strtoupper($b->jenis) }}</span></span>
                </a>
            @empty
                <p class="text-zinc-500">Tidak ada berkas.</p>
            @endforelse
        </section>

        @if ($nilaiAkhir->status_verifikasi !== 'disahkan')
            <form method="POST" action="{{ route('koordinator.verifikasi.sahkan', $pengajuan) }}" class="card-dark space-y-3">
                @csrf
                <h2 class="text-base font-semibold text-white">Sahkan nilai</h2>
                <p class="text-[13px] text-zinc-400">Status pengajuan berubah menjadi terverifikasi dan berkas siap diarsipkan staff.</p>
                <button class="btn-light w-full">Sahkan nilai</button>
            </form>
            <form method="POST" action="{{ route('koordinator.verifikasi.perbaikan', $pengajuan) }}" class="card space-y-3">
                @csrf
                <h2 class="card-title">Perlu perbaikan berkas</h2>
                <label for="catatan" class="label">Catatan perbaikan</label>
                <textarea id="catatan" name="catatan" rows="4" required maxlength="1000" placeholder="Tuliskan berkas nilai yang harus diperbaiki..." class="input"></textarea>
                <button class="btn-ghost w-full text-red-700 hover:border-red-300 hover:bg-red-50">Kirim catatan perbaikan</button>
            </form>
        @else
            <div class="card text-zinc-500">
                Nilai sudah disahkan
                @if ($nilaiAkhir->diverifikasi_at) pada {{ \Carbon\Carbon::parse($nilaiAkhir->diverifikasi_at)->format('d M Y') }}. @endif
            </div>
        @endif
    </aside>
</div>
@endsection
