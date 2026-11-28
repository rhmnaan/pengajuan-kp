<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sistem KP Terpadu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    {{-- Tailwind lewat CDN: cukup untuk demo, tanpa npm --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
        }
        @layer components {
            /* Kartu bento */
            .card { @apply rounded-2xl border border-zinc-200 bg-white p-5; }
            .card-dark { @apply rounded-2xl bg-zinc-900 p-5 text-zinc-100; }
            .card-title { @apply text-base font-semibold tracking-tight text-zinc-900; }
            .k { @apply text-[13px] text-zinc-500; }
            /* Tombol */
            .btn-dark, .btn-light, .btn-ghost, .btn-danger { @apply inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition; }
            .btn-dark { @apply bg-zinc-900 text-white hover:bg-zinc-700; }
            .btn-light { @apply bg-white text-zinc-900 hover:bg-zinc-200; }
            .btn-ghost { @apply border border-zinc-300 bg-white text-zinc-800 hover:bg-zinc-100; }
            .btn-danger { @apply bg-red-600 text-white hover:bg-red-700; }
            /* Form */
            .label { @apply mb-1.5 block text-sm font-medium text-zinc-800; }
            .input { @apply w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-[15px] text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:outline-none focus:ring-4 focus:ring-zinc-900/10 disabled:border-zinc-200 disabled:bg-zinc-100 disabled:text-zinc-600; }
            .file { @apply block w-full text-sm text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-zinc-700; }
            /* Lain-lain */
            .pill { @apply inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold; }
            .chip { @apply inline-flex items-center rounded-lg bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700; }
            .back { @apply inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900; }
            .page-title { @apply text-3xl font-bold tracking-tight text-zinc-900; }
        }
    </style>
</head>

<body class="min-h-screen bg-zinc-100 font-sans text-zinc-900 antialiased">
    @auth
    @php
    $role = auth()->user()->role;
    $menu = match ($role) {
    'mahasiswa' => [
    ['Beranda', 'mahasiswa.dashboard', 'mahasiswa.dashboard'],
    ['Daftar KP', 'mahasiswa.kuota', 'mahasiswa.kuota'],
    ['Draft', 'mahasiswa.draft', 'mahasiswa.draft'],
    ['Tugas', 'mahasiswa.tugas', 'mahasiswa.tugas*'],
    ['Logbook', 'mahasiswa.logbook', 'mahasiswa.logbook*'],
    ['Laporan', 'mahasiswa.laporan', 'mahasiswa.laporan*'],
    ['Nilai', 'mahasiswa.nilai', 'mahasiswa.nilai'],
    ['Riwayat', 'mahasiswa.riwayat', 'mahasiswa.riwayat'],
    ],
    'dosen' => [
    ['Persetujuan', 'dosen.persetujuan.index', 'dosen.persetujuan.*'],
    ['KP Internal', 'dosen.kuota.index', 'dosen.kuota.*'],
    ['Konfirmasi Internal', 'dosen.konfirmasi.index', 'dosen.konfirmasi.*'],
    ['Bimbingan', 'dosen.bimbingan.index', 'dosen.bimbingan.*'],
    ],
    'instansi' => [
    ['Profil', 'instansi.profil.index', 'instansi.profil.*'],
    ['Kuota KP', 'instansi.kuota.index', 'instansi.kuota.*'],
    ['Pengajuan Masuk', 'instansi.pengajuan.index', 'instansi.pengajuan.*'],
    ['Mahasiswa KP', 'instansi.mahasiswa.index', 'instansi.mahasiswa.*'],
    ],
    'koordinator_prodi' => [
    ['Surat Menunggu TTD', 'korprodi.surat.index', 'korprodi.surat.*'],
    ['Riwayat Surat', 'korprodi.riwayat', 'korprodi.riwayat'],
    ],
    'dekanat' => [
    ['Surat Siap Terbit', 'dekanat.surat.index', 'dekanat.surat.*'],
    ['Arsip Surat', 'dekanat.arsip', 'dekanat.arsip'],
    ],
    'staff' => [
    ['Arsip Berkas', 'staff.arsip.index', 'staff.arsip.*'],
    ['Data Master', 'staff.master.index', 'staff.master.*'],
    ],
    'koordinator_kp' => [
    ['Periode KP', 'koordinator.periode.index', 'koordinator.periode.*'],
    ['Monitoring Kuota', 'koordinator.kuota.index', 'koordinator.kuota.*'],
    ['Monitoring Pengajuan', 'koordinator.pengajuan.index', 'koordinator.pengajuan.*'],
    ['Pre-check Laporan', 'koordinator.precheck.index', 'koordinator.precheck.*'],
    ['Verifikasi Nilai', 'koordinator.verifikasi.index', 'koordinator.verifikasi.*'],
    ],
    default => [],
    };
    // Role selain mahasiswa memakai dashboard umum sebagai beranda
    if ($role !== 'mahasiswa') {
    array_unshift($menu, ['Beranda', 'dashboard', 'dashboard']);
    }
    $belumDibaca = auth()->user()->unreadNotifications()->count();
    $nama = auth()->user()->name;
    $inisial = collect(explode(' ', $nama))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0,
    1)))->join('');
    @endphp
    <header class="sticky top-0 z-20 border-b border-zinc-200/70 bg-zinc-100/85 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-bold tracking-tight">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-zinc-900 text-sm text-white">K</span>
                <span class="hidden sm:inline">KP Terpadu</span>
            </a>

            @if ($menu)
            <nav
                class="order-last flex w-full gap-1 overflow-x-auto rounded-xl border border-zinc-200 bg-white p-1 sm:order-none sm:w-auto">
                @foreach ($menu as [$label, $route, $pattern])
                <a href="{{ route($route) }}"
                    class="whitespace-nowrap rounded-lg px-3.5 py-1.5 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' }}">{{ $label }}</a>
                @endforeach
            </nav>
            @endif

            <div class="flex items-center gap-3">
                <div class="hidden text-right leading-tight sm:block">
                    <p class="text-sm font-semibold">{{ $nama }}</p>
                    <p class="text-xs text-zinc-500">{{ auth()->user()->roleLabel() }}</p>
                </div>
                <a href="{{ route('notifikasi.index') }}" title="Notifikasi"
                    class="relative grid h-9 w-9 place-items-center rounded-full {{ request()->routeIs('notifikasi.*') ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-white hover:text-zinc-900' }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    @if ($belumDibaca)
                    <span class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>
                    @endif
                    <span class="sr-only">{{ $belumDibaca }} notifikasi belum dibaca</span>
                </a>
                <a href="{{ route('profil') }}" title="Profil"
                    class="grid h-9 w-9 place-items-center rounded-full text-sm font-bold {{ request()->routeIs('profil*') ? 'bg-zinc-900 text-white' : 'bg-zinc-200 text-zinc-700 hover:bg-zinc-300' }}">{{ $inisial }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-zinc-500 hover:bg-white hover:text-red-600"
                        title="Keluar">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <main class="mx-auto max-w-6xl px-4 py-8">
        @include('partials.flash')
        @yield('content')
    </main>
</body>

</html>
