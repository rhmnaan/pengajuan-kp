@extends('layouts.app')
@section('title', 'Form Pendaftaran KP')
@section('content')
@php
    $eksternal = $kuota->jenis === 'eksternal';
    $lama = $pengajuanLama;
    $tempatSama = $lama && (int) $lama->kuota_id === (int) $kuota->id;
    // Data kerja praktik (bagian B) hanya diisi ulang dari DRAFT yang disimpan di tempat yang sama
    // (termasuk revisi yang sudah disimpan sebagai draft). Selain itu isian dikosongkan.
    $tglSama = $tempatSama && $lama->punyaDraft();
    $isi = fn (string $kolom, $default = null) => old($kolom, $tglSama ? ($lama->{$kolom} ?? $default) : $default);
    $proposalLama = $tempatSama ? $lama->berkas->firstWhere('jenis', 'proposal') : null;
    $cvLama = $lama?->berkas->firstWhere('jenis', 'cv');
@endphp
<a href="{{ route('mahasiswa.kuota', ['jenis' => $kuota->jenis]) }}" class="back">← Kembali ke daftar kuota</a>
<h1 class="page-title mt-2 mb-6">Form Pendaftaran KP {{ ucfirst($kuota->jenis) }}</h1>

@if ($errors->any())
    <div class="mb-4 rounded-2xl border border-red-200 bg-white p-4 text-sm">
        <p class="font-semibold text-red-700">Periksa kembali isian berikut:</p>
        <ul class="mt-1 list-inside list-disc text-zinc-700">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

@if ($tglSama)
    <div class="mb-4 rounded-2xl border border-zinc-200 bg-white p-4 text-sm text-zinc-700">
        <b>Melanjutkan draft</b> yang tersimpan {{ ($lama->draft_disimpan_at ?? $lama->updated_at)->diffForHumans() }}.
    </div>
@endif

<form method="POST" action="{{ route('mahasiswa.pengajuan.store', $kuota) }}" enctype="multipart/form-data" class="grid items-start gap-3 lg:grid-cols-3">
    @csrf

    {{-- Ringkasan kuota (menempel di samping pada layar lebar) --}}
    <aside class="card-dark lg:sticky lg:top-20 lg:order-last">
        <p class="text-[13px] text-zinc-400">Kuota yang dipilih</p>
        <h2 class="mt-1 text-xl font-bold leading-snug text-white">{{ $kuota->judul }}</h2>
        <p class="mt-1 text-sm text-zinc-400">{{ $kuota->pembuka() }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-white/5 p-3"><dt class="text-xs text-zinc-400">Sisa kuota</dt><dd class="text-lg font-bold text-white">{{ $kuota->sisa() }}</dd></div>
            <div class="rounded-xl bg-white/5 p-3"><dt class="text-xs text-zinc-400">Mode</dt><dd class="text-lg font-bold capitalize text-white">{{ $kuota->mode }}</dd></div>
            <div class="col-span-2 rounded-xl bg-white/5 p-3"><dt class="text-xs text-zinc-400">Periode</dt><dd class="font-semibold text-white">{{ $kuota->tanggal_mulai->format('d M Y') }} – {{ $kuota->tanggal_selesai->format('d M Y') }}</dd></div>
        </dl>
        @if (! $eksternal)<p class="mt-4 text-sm text-zinc-400">Dosen ini akan menjadi pembimbing lapangan Anda.</p>@endif
        <button name="aksi" value="kirim" class="btn-light mt-5 hidden w-full lg:flex">Kirim pengajuan</button>
        <button name="aksi" value="draft" formnovalidate class="mt-2 hidden w-full cursor-pointer items-center justify-center rounded-xl border border-white/20 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10 lg:flex">Simpan draft</button>
        <p class="mt-2 hidden text-center text-xs text-zinc-500 lg:block">Draft tidak dikirim ke dosen wali.</p>
    </aside>

    <div class="space-y-3 lg:col-span-2">
        {{-- A. Identitas (otomatis dari SIAKAD) --}}
        <section class="card">
            <h2 class="card-title">A. Identitas mahasiswa</h2>
            <p class="k mb-4">Kolom abu-abu diambil otomatis dari SIAKAD dan akun kampus.</p>
            <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
                @foreach ([
                    'Nama' => $mhs->user->name, 'NIM' => $mhs->nim, 'Email' => $mhs->user->email,
                    'Prodi' => $mhs->prodi, 'Semester' => $mhs->semester, 'SKS lulus' => $mhs->sks_lulus,
                    'IPK' => $mhs->ipk, 'Status' => $mhs->status_akademik, 'Dosen wali' => $mhs->dosenWali?->user?->name,
                ] as $label => $val)
                    <div>
                        <label class="k mb-1.5 block">{{ $label }}</label>
                        <input value="{{ $val }}" disabled class="input">
                    </div>
                @endforeach
                <div>
                    <label class="label" for="no_hp">No. HP / WhatsApp *</label>
                    <input id="no_hp" name="no_hp" value="{{ old('no_hp', $mhs->no_hp) }}" required class="input">
                </div>
                <div class="sm:col-span-1 md:col-span-2">
                    <label class="label" for="keahlian">Keahlian / skill</label>
                    <input id="keahlian" name="keahlian" value="{{ old('keahlian', $mhs->keahlian) }}" placeholder="contoh: Laravel, UI/UX, jaringan" class="input">
                </div>
            </div>
        </section>

        {{-- B. Data KP --}}
        <section class="card space-y-4">
            <h2 class="card-title">B. Data kerja praktik</h2>
            <div>
                <label class="label" for="judul_usulan">{{ $eksternal ? 'Usulan judul / topik KP' : 'Judul rencana kegiatan pada topik ini' }} *</label>
                <input id="judul_usulan" name="judul_usulan" value="{{ $isi('judul_usulan') }}" required class="input">
            </div>
            @if ($eksternal)
                <div>
                    <label class="label" for="rencana_kegiatan">Rencana kegiatan singkat *</label>
                    <textarea id="rencana_kegiatan" name="rencana_kegiatan" rows="3" class="input">{{ $isi('rencana_kegiatan') }}</textarea>
                </div>
            @else
                <div>
                    <label class="label" for="alasan_memilih">Alasan memilih topik ini *</label>
                    <textarea id="alasan_memilih" name="alasan_memilih" rows="3" class="input">{{ $isi('alasan_memilih') }}</textarea>
                </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="tanggal_mulai">Tanggal mulai *</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $tglSama ? $lama->tanggal_mulai->format('Y-m-d') : $kuota->tanggal_mulai->format('Y-m-d')) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="tanggal_selesai">Tanggal selesai *</label>
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $tglSama ? $lama->tanggal_selesai->format('Y-m-d') : $kuota->tanggal_selesai->format('Y-m-d')) }}" required class="input">
                </div>
            </div>
        </section>

        {{-- C. Berkas --}}
        <section class="card space-y-4">
            <div>
                <h2 class="card-title">C. Unggah berkas</h2>
                <p class="k">KRS dan transkrip tidak perlu diunggah, diambil otomatis dari SIAKAD.</p>
            </div>
            @if ($kuota->wajib_proposal)
                <div class="rounded-xl border border-dashed border-zinc-300 p-4">
                    <label class="label" for="proposal">Proposal KP (PDF, maks 5 MB) * <span class="chip ml-1">diminta oleh {{ $eksternal ? 'instansi' : 'dosen' }}</span></label>
                    <input id="proposal" type="file" name="proposal" accept="application/pdf" @unless($proposalLama) required @endunless class="file">
                    @if ($proposalLama)<p class="k mt-2">Sudah diunggah: <b>{{ $proposalLama->nama_file }}</b>. Unggah lagi hanya jika ingin mengganti.</p>@endif
                </div>
            @endif
            <div class="rounded-xl border border-dashed border-zinc-300 p-4">
                <label class="label" for="cv">CV / portofolio (PDF, maks 2 MB) <span class="font-normal text-zinc-400">opsional</span></label>
                <input id="cv" type="file" name="cv" accept="application/pdf" class="file">
                @if ($cvLama)<p class="k mt-2">Sudah diunggah: <b>{{ $cvLama->nama_file }}</b>.</p>@endif
            </div>
        </section>

        {{-- D. Pernyataan --}}
        <section class="card">
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="pernyataan" value="1" class="mt-0.5 h-4 w-4 accent-zinc-900" {{ old('pernyataan') ? 'checked' : '' }}>
                <span>Data yang saya isi benar, dan saya bersedia mengikuti ketentuan KP, termasuk sanksi jika mengundurkan diri setelah diterima.</span>
            </label>
        </section>

        <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row lg:hidden">
            <button name="aksi" value="draft" formnovalidate class="btn-ghost w-full sm:w-auto">Simpan draft</button>
            <button name="aksi" value="kirim" class="btn-dark w-full sm:w-auto">Kirim pengajuan</button>
        </div>
    </div>
</form>
@endsection
