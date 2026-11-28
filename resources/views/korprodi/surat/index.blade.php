@extends('layouts.app')

@section('title', 'Surat Menunggu TTD')
@section('content')
<div class="mb-6">
    <p class="k">Koordinator Prodi · penandatanganan surat pengantar</p>
    <h1 class="page-title">Surat menunggu TTD</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Siap ditandatangani</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $menunggu->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">surat sudah di-TTE dosen wali</p>
    </section>
    <section class="card">
        <p class="k">Menunggu dosen wali</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $draft->count() }}</p>
        <p class="k mt-1">draft belum bisa ditandatangani</p>
    </section>
    <section class="card">
        <p class="k">Riwayat</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $riwayat }}</p>
        <p class="k mt-1">surat sudah ditandatangani</p>
    </section>
</div>

<section class="card mb-4 overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Siap ditandatangani</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Instansi tujuan</th>
                    <th class="px-5 py-3">Judul pengajuan</th>
                    <th class="px-5 py-3">TTE dosen wali</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($menunggu as $s)
                    @php $p = $s->pengajuan; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $p?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-medium">{{ $p?->kuota?->instansi?->nama ?? '-' }}</p>
                            <p class="k mt-1">{{ $s->nomor_surat ?: 'Tanpa nomor' }}</p>
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <p>{{ $p?->judul_usulan ?? '-' }}</p>
                            <p class="k mt-1">{{ $p?->kuota?->judul ?? '-' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill bg-emerald-100 text-emerald-800">Sudah</span>
                            <p class="k mt-1">{{ optional($s->ttd_dosen_wali_at)->format('d M Y H:i') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('korprodi.surat.show', $s) }}" class="btn-dark px-3 py-1.5">Tinjau & TTE →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada surat yang siap ditandatangani.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Masih menunggu TTE dosen wali</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Instansi tujuan</th>
                    <th class="px-5 py-3">Judul pengajuan</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($draft as $s)
                    @php $p = $s->pengajuan; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $p?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">{{ $p?->kuota?->instansi?->nama ?? '-' }}</td>
                        <td class="max-w-sm px-5 py-4">{{ $p?->judul_usulan ?? '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill bg-zinc-200 text-zinc-800">Draft</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('korprodi.surat.show', $s) }}" class="btn-ghost px-3 py-1.5">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada draft.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
