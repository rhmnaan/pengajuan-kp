@extends('layouts.app')
@section('title', 'Tugas KP')
@section('content')
<div class="mb-6">
    <p class="k">Tugas dari pembimbing lapangan</p>
    <h1 class="page-title">Tugas KP</h1>
</div>

@if (! $pengajuan)
    @include('mahasiswa.partials.belum-kp')
@else
    @php $bisaUbah = in_array($pengajuan->status, \App\Models\PengajuanKp::STATUS_PELAKSANAAN, true); @endphp
    <div class="mb-4 grid grid-cols-3 gap-3">
        @foreach (\App\Models\TugasKp::STATUS_LABEL as $key => $label)
            <section class="{{ $key === 'diberikan' ? 'card-dark' : 'card' }}">
                <p class="{{ $key === 'diberikan' ? 'text-[13px] text-zinc-400' : 'k' }}">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold tracking-tight {{ $key === 'diberikan' ? 'text-white' : '' }}">{{ $tugas->where('status', $key)->count() }}</p>
            </section>
        @endforeach
    </div>

    <section class="card p-0">
        @forelse ($tugas as $t)
            <div class="flex flex-wrap items-start gap-4 border-t border-zinc-100 px-5 py-4 first:border-t-0">
                <div class="min-w-0 flex-1">
                    <p class="font-semibold {{ $t->status === 'selesai' ? 'text-zinc-500 line-through' : '' }}">{{ $t->judul }}</p>
                    @if ($t->deskripsi)<p class="mt-0.5 text-sm text-zinc-600">{{ $t->deskripsi }}</p>@endif
                    <p class="k mt-1">
                        Dari {{ $t->pemberi?->name ?? '-' }}
                        @if ($t->tenggat) · tenggat <span class="{{ $t->terlambat() ? 'font-semibold text-red-600' : '' }}">{{ $t->tenggat->format('d M Y') }}{{ $t->terlambat() ? ' (terlambat)' : '' }}</span>@endif
                    </p>
                </div>
                @if ($bisaUbah)
                    <form method="POST" action="{{ route('mahasiswa.tugas.status', $t) }}" class="flex shrink-0 gap-1 rounded-xl border border-zinc-200 p-1 text-sm">
                        @csrf @method('PATCH')
                        @foreach (\App\Models\TugasKp::STATUS_LABEL as $key => $label)
                            <button name="status" value="{{ $key }}" class="rounded-lg px-3 py-1.5 font-medium {{ $t->status === $key ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100' }}">{{ $label }}</button>
                        @endforeach
                    </form>
                @else
                    <span class="chip">{{ \App\Models\TugasKp::STATUS_LABEL[$t->status] }}</span>
                @endif
            </div>
        @empty
            <p class="px-5 py-12 text-center text-sm text-zinc-500">Belum ada tugas dari pembimbing lapangan.</p>
        @endforelse
    </section>
@endif
@endsection
