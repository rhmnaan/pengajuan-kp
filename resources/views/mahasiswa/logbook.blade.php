@extends('layouts.app')
@section('title', 'Logbook KP')
@section('content')
<div class="mb-6">
    <p class="k">Catatan kegiatan mingguan dan umpan balik pembimbing</p>
    <h1 class="page-title">Logbook</h1>
</div>

@if (! $pengajuan)
    @include('mahasiswa.partials.belum-kp')
@else
    @php $bisaIsi = in_array($pengajuan->status, \App\Models\PengajuanKp::STATUS_PELAKSANAAN, true); @endphp
    <div class="grid items-start gap-3 lg:grid-cols-3">
        {{-- Form entri baru --}}
        <aside class="lg:sticky lg:top-20 lg:order-last">
            @if ($bisaIsi)
                <form method="POST" action="{{ route('mahasiswa.logbook.store') }}" enctype="multipart/form-data" class="card space-y-4">
                    @csrf
                    <h2 class="card-title">Isi logbook</h2>
                    @if ($errors->any())
                        <ul class="list-inside list-disc text-sm text-red-600">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="minggu_ke" class="label">Minggu ke-</label>
                            <input id="minggu_ke" type="number" name="minggu_ke" min="1" max="52" value="{{ old('minggu_ke', $mingguBerikut) }}" required class="input">
                        </div>
                        <div>
                            <label for="tanggal" class="label">Tanggal</label>
                            <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', today()->format('Y-m-d')) }}" required class="input">
                        </div>
                    </div>
                    <div>
                        <label for="kegiatan" class="label">Kegiatan</label>
                        <textarea id="kegiatan" name="kegiatan" rows="4" required class="input" placeholder="Apa saja yang Anda kerjakan minggu ini?">{{ old('kegiatan') }}</textarea>
                    </div>
                    <div>
                        <label for="kendala" class="label">Kendala <span class="font-normal text-zinc-400">opsional</span></label>
                        <textarea id="kendala" name="kendala" rows="2" class="input">{{ old('kendala') }}</textarea>
                    </div>
                    <div>
                        <label for="dokumentasi" class="label">Foto dokumentasi <span class="font-normal text-zinc-400">opsional, maks 2 MB</span></label>
                        <input id="dokumentasi" type="file" name="dokumentasi" accept="image/*" class="file">
                    </div>
                    <button class="btn-dark w-full">Simpan logbook</button>
                </form>
            @else
                <div class="card text-sm text-zinc-600">Masa KP sudah selesai. Logbook tidak dapat ditambah lagi.</div>
            @endif

            @if ($monevUmum->isNotEmpty())
                <section class="card mt-3">
                    <h2 class="card-title mb-2">Umpan balik umum</h2>
                    @foreach ($monevUmum as $m)
                        <div class="border-t border-zinc-100 py-2 text-sm first:border-t-0">
                            <p>{{ $m->umpan_balik }}</p>
                            <p class="k mt-0.5">{{ $m->user->name }} · {{ $m->created_at->format('d M Y') }}</p>
                        </div>
                    @endforeach
                </section>
            @endif
        </aside>

        {{-- Daftar entri --}}
        <div class="space-y-3 lg:col-span-2">
            @forelse ($logbook as $log)
                <article class="card">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="card-title">Minggu ke-{{ $log->minggu_ke }}</h2>
                        <p class="k">{{ $log->tanggal->translatedFormat('d M Y') }}</p>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm text-zinc-700">{{ $log->kegiatan }}</p>
                    @if ($log->kendala)
                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900"><b>Kendala:</b> {{ $log->kendala }}</p>
                    @endif
                    @if ($log->dokumentasi)
                        <a href="{{ asset('storage/'.$log->dokumentasi) }}" target="_blank"><img src="{{ asset('storage/'.$log->dokumentasi) }}" alt="Dokumentasi minggu {{ $log->minggu_ke }}" class="mt-3 max-h-48 rounded-xl border border-zinc-200 object-cover"></a>
                    @endif

                    <div class="mt-4 space-y-2 border-t border-zinc-100 pt-3">
                        <p class="k">Umpan balik (monev)</p>
                        @forelse ($log->monev as $m)
                            <div class="rounded-xl bg-zinc-100 px-3 py-2 text-sm">
                                <p>{{ $m->umpan_balik }}</p>
                                <p class="k mt-0.5">{{ $m->user->name }} · {{ $m->peran === 'dosen_wali' ? 'Dosen pembimbing' : 'Pembimbing lapangan' }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-400">Belum ada umpan balik.</p>
                        @endforelse
                    </div>
                </article>
            @empty
                <section class="card py-12 text-center text-sm text-zinc-500">Belum ada entri logbook. Isi setiap minggu selama KP.</section>
            @endforelse
        </div>
    </div>
@endif
@endsection
