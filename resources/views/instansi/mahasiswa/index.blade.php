@extends('layouts.app')

@section('title', 'Mahasiswa KP')
@section('content')
<div class="mb-6">
    <p class="k">Instansi · mahasiswa yang diterima dan sedang menjalani KP</p>
    <h1 class="page-title">Mahasiswa KP</h1>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Total mahasiswa</p>
        <p class="mt-1 text-5xl font-bold leading-none tracking-tight text-white">{{ $semua->count() }}</p>
        <p class="mt-3 text-sm text-zinc-400">diterima di instansi Anda</p>
    </section>
    <section class="card">
        <p class="k">Sedang berjalan</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->where('status', 'berjalan')->count() }}</p>
        <p class="k mt-1">aktif KP</p>
    </section>
    <section class="card">
        <p class="k">Selesai</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $semua->whereIn('status', ['terverifikasi', 'selesai'])->count() }}</p>
        <p class="k mt-1">nilai sudah disahkan</p>
    </section>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nama mahasiswa atau judul..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach ($statusList as $val)
                <option value="{{ $val }}" @selected($status === $val)>{{ \App\Models\PengajuanKp::STATUS_LABEL[$val] ?? $val }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('instansi.mahasiswa.index') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar mahasiswa KP</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Judul / Posisi</th>
                    <th class="px-5 py-3">Periode</th>
                    <th class="px-5 py-3">Tugas</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($pengajuan as $p)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold text-zinc-900">{{ $p->mahasiswa->user->name }}</p>
                            <p class="k mt-1">NIM {{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="max-w-sm px-5 py-4">
                            <p class="font-medium">{{ $p->judul_usulan }}</p>
                            <p class="k mt-1">{{ $p->kuota->judul }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p>{{ $p->tanggal_mulai->format('d M Y') }}</p>
                            <p class="k mt-1">s.d. {{ $p->tanggal_selesai->format('d M Y') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-semibold">{{ \DB::table('tugas_kp')->where('pengajuan_id', $p->id)->count() }} tugas</p>
                            <p class="k mt-1">{{ \DB::table('penilaian')->where('pengajuan_id', $p->id)->where('peran', 'pembimbing_lapangan')->exists() ? 'sudah dinilai' : 'belum dinilai' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="pill {{ $p->statusWarna() }}">{{ $p->statusLabel() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('instansi.mahasiswa.show', $p) }}" class="btn-dark px-3 py-1.5">Kelola →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">Tidak ada mahasiswa yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
