{{-- Ditampilkan di halaman tugas/logbook/laporan/nilai jika mahasiswa belum diterima KP --}}
<section class="card py-12 text-center">
    <p class="text-lg font-semibold">Belum ada KP yang berjalan</p>
    <p class="k mx-auto mt-1 max-w-md">{{ $pesan ?? 'Halaman ini aktif setelah pengajuan Anda diterima instansi atau dosen.' }}</p>
    <a href="{{ route('mahasiswa.dashboard') }}" class="btn-dark mt-5">Lihat status pengajuan →</a>
</section>
