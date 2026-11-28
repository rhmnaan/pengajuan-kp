@extends('layouts.app')
@section('title', 'Data Master')
@section('content')
<div class="mb-6">
    <p class="k">Staff administrasi · simulasi data SIAKAD</p>
    <h1 class="page-title">Data master</h1>
</div>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-1 rounded-xl border border-zinc-200 bg-white p-1 text-sm font-medium">
        @foreach (['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'instansi' => 'Instansi'] as $key => $label)
            <a href="{{ route('staff.master.index', ['tab' => $key]) }}"
               class="rounded-lg px-3.5 py-1.5 {{ $tab === $key ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }} ({{ $jumlah[$key] }})</a>
        @endforeach
    </div>
    <form method="GET" class="flex gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input name="q" value="{{ $cari }}" placeholder="{{ ['mahasiswa' => 'Nama atau NIM', 'dosen' => 'Nama atau NIP', 'instansi' => 'Nama atau kota'][$tab] }}..." class="input w-64">
        <button class="btn-dark">Cari</button>
    </form>
</div>

<section class="card overflow-hidden p-0">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    @if ($tab === 'mahasiswa')
                        <th class="px-5 py-3">Mahasiswa</th><th class="px-5 py-3">Prodi</th><th class="px-5 py-3">Smt</th><th class="px-5 py-3">SKS</th><th class="px-5 py-3">IPK</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Dosen wali</th>
                    @elseif ($tab === 'dosen')
                        <th class="px-5 py-3">Dosen</th><th class="px-5 py-3">NIP</th><th class="px-5 py-3">Prodi</th><th class="px-5 py-3">Mahasiswa wali</th>
                    @else
                        <th class="px-5 py-3">Instansi</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Kota</th><th class="px-5 py-3">Contact person</th><th class="px-5 py-3">Akun</th>
                    @endif
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($data as $d)
                    <tr class="align-top">
                        @if ($tab === 'mahasiswa')
                            <td class="whitespace-nowrap px-5 py-3"><p class="font-semibold">{{ $d->user->name }}</p><p class="k">{{ $d->nim }} · {{ $d->angkatan }}</p></td>
                            <td class="px-5 py-3">{{ $d->prodi }}</td>
                            <td class="px-5 py-3">{{ $d->semester }}</td>
                            <td class="px-5 py-3">{{ $d->sks_lulus }}</td>
                            <td class="px-5 py-3">{{ $d->ipk }}</td>
                            <td class="px-5 py-3"><span class="pill {{ $d->status_akademik === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-200 text-zinc-700' }}">{{ ucfirst($d->status_akademik) }}</span></td>
                            <td class="px-5 py-3">{{ $d->dosenWali?->user?->name ?? '-' }}</td>
                        @elseif ($tab === 'dosen')
                            <td class="whitespace-nowrap px-5 py-3"><p class="font-semibold">{{ $d->user->name }}</p><p class="k">{{ $d->user->email }}</p></td>
                            <td class="px-5 py-3">{{ $d->nip }}</td>
                            <td class="px-5 py-3">{{ $d->prodi }}</td>
                            <td class="px-5 py-3">{{ $d->mahasiswa_wali_count }} orang</td>
                        @else
                            <td class="px-5 py-3"><p class="font-semibold">{{ $d->nama }}</p><p class="k">{{ $d->email ?: '-' }}</p></td>
                            <td class="px-5 py-3">{{ \App\Models\Instansi::KATEGORI_LABEL[$d->kategori] ?? $d->kategori }}</td>
                            <td class="px-5 py-3">{{ $d->kota ?: '-' }}</td>
                            <td class="px-5 py-3">{{ $d->contact_person ?: '-' }}</td>
                            <td class="px-5 py-3">{{ $d->user?->email ?? 'Tanpa akun' }}</td>
                        @endif
                        <td class="whitespace-nowrap px-5 py-3 text-right"><a href="{{ route('staff.master.edit', [$tab, $d->id]) }}" class="btn-ghost px-3 py-1.5">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-zinc-500">Data tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
