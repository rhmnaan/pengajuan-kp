@extends('layouts.app')
@section('title', 'Draft Pengajuan')
@section('content')
<div class="mb-6">
    <p class="k">Pengajuan yang sudah disimpan tetapi belum dikirim ke dosen wali</p>
    <h1 class="page-title">Draft</h1>
</div>

@if (! $draft)
    <section class="card py-12 text-center">
        <p class="text-lg font-semibold">Belum ada draft</p>
        <p class="k mx-auto mt-1 max-w-md">Tekan <b>Simpan draft</b> di form pendaftaran untuk menyimpan isian tanpa mengirimnya.</p>
        <a href="{{ route('mahasiswa.kuota') }}" class="btn-dark mt-5">Daftar KP →</a>
    </section>
@else
    @php
        $proposal = $draft->berkas->firstWhere('jenis', 'proposal');
        $cv = $draft->berkas->firstWhere('jenis', 'cv');
        $isian = [
            'Usulan judul' => $draft->judul_usulan,
            $draft->jenis === 'eksternal' ? 'Rencana kegiatan' : 'Alasan memilih' => $draft->jenis === 'eksternal' ? $draft->rencana_kegiatan : $draft->alasan_memilih,
            'Periode' => $draft->tanggal_mulai->translatedFormat('d M Y').' – '.$draft->tanggal_selesai->translatedFormat('d M Y'),
        ];
    @endphp
    <div class="grid items-start gap-3 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="k">KP {{ $draft->jenis }} · {{ $draft->kuota->judul }}</p>
                    <h2 class="mt-0.5 text-xl font-bold tracking-tight">{{ $draft->kuota->pembuka() }}</h2>
                </div>
                <span class="pill {{ $draft->status === 'revisi' ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' : 'bg-zinc-100 text-zinc-700 ring-1 ring-zinc-200' }}">
                    {{ $draft->status === 'revisi' ? 'Draft revisi' : 'Draft' }}
                </span>
            </div>

            <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                @foreach ($isian as $label => $nilai)
                    <dt class="k">{{ $label }}</dt>
                    <dd class="{{ $nilai ? 'font-medium' : 'italic text-zinc-400' }}">{{ $nilai ?: 'Belum diisi' }}</dd>
                @endforeach
                <dt class="k">Proposal</dt>
                <dd class="{{ $proposal ? 'font-medium' : 'italic text-zinc-400' }}">{{ $proposal?->nama_file ?? ($draft->kuota->wajib_proposal ? 'Belum diunggah (wajib)' : 'Tidak wajib') }}</dd>
                <dt class="k">CV</dt>
                <dd class="{{ $cv ? 'font-medium' : 'italic text-zinc-400' }}">{{ $cv?->nama_file ?? 'Belum diunggah (opsional)' }}</dd>
            </dl>
        </section>

        <aside class="space-y-3 lg:sticky lg:top-20">
            <section class="card-dark">
                <p class="text-[13px] text-zinc-400">Terakhir disimpan</p>
                <p class="mt-1 text-xl font-bold text-white">{{ ($draft->draft_disimpan_at ?? $draft->updated_at)->diffForHumans() }}</p>
                <p class="mt-2 text-sm text-zinc-400">Draft belum dikirim. Dosen wali belum bisa melihatnya.</p>
                <a href="{{ route('mahasiswa.pengajuan.create', $draft->kuota) }}" class="btn-light mt-5 w-full">Lanjutkan & kirim →</a>
            </section>
            @if ($draft->status === 'draft')
                <form method="POST" action="{{ route('mahasiswa.draft.destroy') }}" class="card"
                    onsubmit="return confirm('Hapus draft ini? Isian dan berkas yang sudah diunggah ikut terhapus.')">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm text-zinc-600">Ingin memilih tempat lain dari awal?</p>
                    <button class="btn-ghost mt-3 w-full hover:text-red-700">Hapus draft</button>
                </form>
            @endif
        </aside>
    </div>
@endif
@endsection
