@extends('layouts.app')

@section('title', 'Arsip Surat')
@section('content')
<div class="mb-6">
    <p class="k">Dekanat · surat pengantar yang sudah terbit</p>
    <h1 class="page-title">Arsip surat</h1>
</div>

<form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label for="q" class="label">Cari</label>
        <input id="q" name="q" value="{{ $cari }}" placeholder="Nomor surat, nama/NIM mahasiswa, atau instansi..." class="input">
    </div>
    <div>
        <label for="status" class="label">Status surat</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach (['terbit' => 'Terbit (belum dikirim)', 'dikirim' => 'Dikirim ke instansi'] as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button class="btn-dark">Terapkan filter</button>
        <a href="{{ route('dekanat.arsip') }}" class="btn-ghost">Reset</a>
    </div>
</form>

<section class="card overflow-hidden p-0">
    <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4">
        <h2 class="card-title">Daftar surat</h2>
        <span class="k">{{ $surat->count() }} surat</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-5 py-3">Nomor surat</th>
                    <th class="px-5 py-3">Mahasiswa</th>
                    <th class="px-5 py-3">Instansi</th>
                    <th class="px-5 py-3">Terbit</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($surat as $s)
                    @php $p = $s->pengajuan; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold text-zinc-900">{{ $s->nomor_surat ?: '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <p class="font-medium">{{ $p?->mahasiswa?->user?->name ?? '-' }}</p>
                            <p class="k mt-1">NIM {{ $p?->mahasiswa?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4">{{ $s->instansi?->nama ?? '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ optional($s->terbit_at)->format('d M Y') ?: '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($s->status === 'dikirim')
                                <span class="pill bg-emerald-100 text-emerald-800">Dikirim</span>
                            @else
                                <span class="pill bg-zinc-200 text-zinc-800">Terbit</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <a href="{{ route('dekanat.surat.show', $s) }}" class="btn-ghost px-3 py-1.5">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">{{ $cari !== '' || $status ? 'Tidak ada surat yang cocok dengan filter.' : 'Belum ada surat yang terbit.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
