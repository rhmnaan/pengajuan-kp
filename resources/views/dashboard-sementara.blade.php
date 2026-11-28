@extends('layouts.app')
@section('content')
<div class="grid gap-3 md:grid-cols-3">
    <section class="card md:col-span-2">
        <p class="k">{{ auth()->user()->roleLabel() }}</p>
        <h1 class="page-title">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-zinc-600">Halaman untuk peran <b>{{ auth()->user()->roleLabel() }}</b> belum dibuat.</p>
    </section>
    <section class="card-dark">
        <p class="text-[13px] text-zinc-400">Yang sudah tersedia</p>
        <ul class="mt-2 space-y-1.5 text-sm text-white">
            <li>· Halaman Mahasiswa</li>
            <li>· Persetujuan Dosen Wali</li>
            <li>· Halaman Instansi</li>
            <li>· Halaman Koordinator Prodi</li>
            <li>· Halaman Koordinator KP</li>
        </ul>
    </section>
</div>
@endsection
