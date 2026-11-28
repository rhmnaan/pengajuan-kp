@extends('layouts.app')
@section('title', 'Masuk · Sistem KP Terpadu')
@section('content')
<div class="mx-auto mt-6 grid max-w-4xl gap-3 md:mt-14 md:grid-cols-5">
    {{-- Panel kiri --}}
    <section class="card-dark flex flex-col justify-between gap-10 p-7 md:col-span-2">
        <div class="flex items-center gap-2.5 font-bold">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-white text-sm text-zinc-900">K</span>
            KP Terpadu
        </div>
        <div>
            <h1 class="text-3xl font-bold leading-tight tracking-tight text-white">Daftar, pantau, dan selesaikan KP di satu tempat.</h1>
            <div class="mt-6 grid grid-cols-3 gap-2 text-center text-xs text-zinc-400">
                <div class="rounded-xl bg-white/5 p-3"><p class="text-lg font-bold text-white">1</p>Cek syarat</div>
                <div class="rounded-xl bg-white/5 p-3"><p class="text-lg font-bold text-white">2</p>Pilih kuota</div>
                <div class="rounded-xl bg-white/5 p-3"><p class="text-lg font-bold text-white">3</p>Pantau surat</div>
            </div>
        </div>
    </section>

    {{-- Form --}}
    <form method="POST" action="{{ url('/login') }}" class="card space-y-4 p-7 md:col-span-3">
        @csrf
        <div class="mb-2">
            <h2 class="text-2xl font-bold tracking-tight">Masuk</h2>
            <p class="k mt-1">Gunakan akun kampus Anda.</p>
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" placeholder="nama@kampus.ac.id">
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input id="password" name="password" type="password" required class="input">
        </div>
        <label class="flex items-center gap-2 text-sm text-zinc-600"><input type="checkbox" name="remember" class="h-4 w-4 accent-zinc-900"> Ingat saya</label>
        <button class="btn-dark w-full">Masuk</button>
        <p class="rounded-xl bg-zinc-100 px-3 py-2.5 text-xs text-zinc-500">Akun demo: intan@student.kampus.ac.id / siti@kampus.ac.id · password: <code class="font-semibold text-zinc-700">password</code></p>
    </form>
</div>
@endsection
