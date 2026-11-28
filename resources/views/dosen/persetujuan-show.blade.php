@extends('layouts.app')
@section('title', 'Tinjau Pengajuan KP')
@section('content')
@php $m = $pengajuan->mahasiswa; @endphp
<a href="{{ route('dosen.persetujuan.index') }}" class="back">← Daftar persetujuan</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }} · {{ $pengajuan->kuota->judul }}</p>
        <h1 class="page-title">{{ $m->user->name }} <span class="font-medium text-zinc-400">· {{ $m->nim }}</span></h1>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="grid items-start gap-3 text-sm lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (['Semester' => $m->semester, 'SKS lulus' => $m->sks_lulus, 'IPK' => $m->ipk, 'No. HP' => $m->no_hp ?? '-'] as $label => $val)
                <div class="card p-4"><p class="k">{{ $label }}</p><p class="mt-0.5 truncate text-xl font-bold tracking-tight">{{ $val }}</p></div>
            @endforeach
        </section>

        <section class="card">
            <h2 class="card-title mb-4">Isi pengajuan</h2>
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">Judul</dt><dd class="font-medium">{{ $pengajuan->judul_usulan }}</dd>
                <dt class="k">Periode</dt><dd class="font-medium">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</dd>
                @if ($pengajuan->rencana_kegiatan)<dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan }}</dd>@endif
                @if ($pengajuan->alasan_memilih)<dt class="k">Alasan memilih</dt><dd>{{ $pengajuan->alasan_memilih }}</dd>@endif
                <dt class="k">Keahlian</dt><dd>{{ $m->keahlian ?? '-' }}</dd>
            </dl>
            <h3 class="mt-5 mb-2 font-semibold">Berkas</h3>
            <div class="grid gap-2 sm:grid-cols-2">
                @forelse ($pengajuan->berkas as $b)
                    <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 transition hover:border-zinc-900">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-900 text-[10px] font-bold text-white">PDF</span>
                        <span class="min-w-0"><span class="block truncate font-medium">{{ $b->nama_file }}</span><span class="k">{{ strtoupper($b->jenis) }}</span></span>
                    </a>
                @empty
                    <p class="text-zinc-500">Tidak ada berkas.</p>
                @endforelse
            </div>
        </section>

        @if ($pengajuan->jenis === 'eksternal')
            @php $surat = $pengajuan->suratPengantar->sortByDesc('id')->first(); @endphp
            <section class="card">
                <h2 class="card-title mb-3">Draft surat pengantar <span class="k font-normal">· dibuat otomatis</span></h2>
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-5 leading-relaxed text-zinc-700">
                    <p>Kepada Yth. Pimpinan <b class="text-zinc-900">{{ $surat?->instansi?->nama }}</b></p>
                    <p class="mt-2">Dengan hormat, kami mengajukan mahasiswa berikut untuk melaksanakan Kerja Praktik di instansi Bapak/Ibu:</p>
                    <p class="mt-2">Nama: {{ $m->user->name }} · NIM: {{ $m->nim }} · Prodi: {{ $m->prodi }}</p>
                    <p>Waktu: {{ $pengajuan->tanggal_mulai->format('d M Y') }} s.d. {{ $pengajuan->tanggal_selesai->format('d M Y') }}</p>
                </div>
                <p class="k mt-3">Menyetujui berarti Anda membubuhkan TTE dosen wali pada surat ini. Surat lalu diteruskan ke Koordinator Prodi dan Dekanat.</p>
            </section>
        @endif
    </div>

    <aside class="space-y-3 lg:sticky lg:top-20">
        @if ($pengajuan->status === 'diajukan')
            <form method="POST" action="{{ route('dosen.persetujuan.setujui', $pengajuan) }}" class="card-dark space-y-3">
                @csrf
                <h2 class="text-base font-semibold text-white">Setujui {{ $pengajuan->jenis === 'eksternal' ? '& TTE surat' : '' }}</h2>
                <textarea name="catatan" rows="2" placeholder="Catatan (opsional)" class="w-full rounded-xl border border-white/15 bg-white/5 px-3.5 py-2.5 text-[15px] text-white placeholder:text-zinc-500 focus:border-white/40 focus:outline-none"></textarea>
                <button class="btn-light w-full">Setujui</button>
            </form>
            <form method="POST" action="{{ route('dosen.persetujuan.tolak', $pengajuan) }}" class="card space-y-3">
                @csrf
                <h2 class="card-title">Tolak / kembalikan</h2>
                @if ($errors->any())
                    <ul class="list-inside list-disc text-sm text-red-600">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                @endif
                <div class="space-y-2 text-sm">
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-zinc-300 p-3 has-[:checked]:border-zinc-900 has-[:checked]:bg-zinc-50">
                        <input type="radio" name="jenis_tolak" value="isian" class="mt-0.5 accent-zinc-900" @checked(old('jenis_tolak', 'isian') === 'isian') required>
                        <span><b>Perbaiki isian</b><br><span class="k">Tempat KP boleh tetap sama, mahasiswa memperbaiki form.</span></span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-zinc-300 p-3 has-[:checked]:border-red-400 has-[:checked]:bg-red-50">
                        <input type="radio" name="jenis_tolak" value="tempat" class="mt-0.5 accent-red-600" @checked(old('jenis_tolak') === 'tempat')>
                        <span><b>Tempat KP tidak sesuai</b><br><span class="k">Mahasiswa wajib memilih tempat lain; {{ $pengajuan->kuota->pembuka() }} tidak bisa dipilih lagi untuk pengajuan ini.</span></span>
                    </label>
                </div>
                <textarea name="catatan" rows="3" required placeholder="Tulis alasan / apa yang harus diperbaiki" class="input">{{ old('catatan') }}</textarea>
                <button class="btn-ghost w-full text-red-700 hover:border-red-300 hover:bg-red-50">Tolak & kembalikan</button>
            </form>
        @else
            <div class="card text-zinc-500">Pengajuan ini sudah diputuskan.</div>
        @endif
    </aside>
</div>
@endsection
