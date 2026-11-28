@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="k">Pemberitahuan perubahan status pengajuan, surat, dan bimbingan</p>
        <h1 class="page-title">Notifikasi</h1>
    </div>
    @if ($belumDibaca)
        <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
            @csrf
            <button class="btn-ghost">Tandai semua sudah dibaca</button>
        </form>
    @endif
</div>

<div class="mb-4 flex gap-1 self-start rounded-xl border border-zinc-200 bg-white p-1 text-sm font-medium" style="width: fit-content">
    @foreach (['semua' => "Semua ({$total})", 'belum' => "Belum dibaca ({$belumDibaca})"] as $key => $label)
        <a href="{{ route('notifikasi.index', $key === 'semua' ? [] : ['filter' => $key]) }}"
           class="rounded-lg px-3.5 py-1.5 {{ $filter === $key ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
    @endforeach
</div>

<section class="card p-0">
    @forelse ($notifikasi as $n)
        <div class="flex items-start gap-4 border-t border-zinc-100 px-5 py-4 first:border-t-0 {{ $n->read_at ? '' : 'bg-zinc-50' }}">
            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $n->read_at ? 'bg-zinc-300' : 'bg-red-500' }}" title="{{ $n->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}"></span>
            <div class="min-w-0 flex-1">
                <p class="{{ $n->read_at ? 'font-medium text-zinc-700' : 'font-semibold text-zinc-900' }}">{{ $n->data['judul'] ?? 'Notifikasi' }}</p>
                @if (! empty($n->data['pesan']))
                    <p class="mt-0.5 text-sm text-zinc-600">{{ $n->data['pesan'] }}</p>
                @endif
                <p class="k mt-1">{{ $n->created_at->translatedFormat('d M Y, H:i') }} · {{ $n->created_at->diffForHumans() }}</p>
            </div>
            @if (! empty($n->data['url']))
                {{-- Membuka halaman terkait sekaligus menandai dibaca --}}
                <form method="POST" action="{{ route('notifikasi.baca', $n->id) }}" class="shrink-0">
                    @csrf
                    <button class="btn-ghost px-3 py-1.5">Buka →</button>
                </form>
            @elseif (! $n->read_at)
                <form method="POST" action="{{ route('notifikasi.baca', $n->id) }}" class="shrink-0">
                    @csrf
                    <button class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-zinc-500 hover:bg-white hover:text-zinc-900">Tandai dibaca</button>
                </form>
            @endif
        </div>
    @empty
        <div class="px-5 py-12 text-center">
            <p class="font-semibold">{{ $filter === 'belum' ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi' }}</p>
            <p class="k mt-1">Notifikasi muncul setiap kali ada perubahan yang perlu Anda ketahui.</p>
        </div>
    @endforelse
</section>

@if ($notifikasi->hasPages())
    <div class="mt-4 flex items-center justify-between text-sm">
        <span class="k">Halaman {{ $notifikasi->currentPage() }} dari {{ $notifikasi->lastPage() }}</span>
        <div class="flex gap-2">
            @if ($notifikasi->previousPageUrl())<a href="{{ $notifikasi->previousPageUrl() }}" class="btn-ghost">← Sebelumnya</a>@endif
            @if ($notifikasi->nextPageUrl())<a href="{{ $notifikasi->nextPageUrl() }}" class="btn-ghost">Berikutnya →</a>@endif
        </div>
    </div>
@endif
@endsection
