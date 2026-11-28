@extends('layouts.app')

@section('title', 'Periode KP')
@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="k">Koordinator KP · pembukaan pendaftaran</p>
            <h1 class="page-title">Periode KP</h1>
        </div>
        <button type="button" onclick="openCreateModal()" class="btn-dark">+ Tambah Periode</button>
    </div>

    @if (! $aktif)
        <div class="card border-amber-300 bg-amber-50 text-sm text-amber-900">
            Belum ada periode yang <b>buka</b>. Mahasiswa belum dapat melihat dan memilih kuota KP sebelum periode dibuka.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <section class="card">
            <p class="k">Total periode</p>
            <p class="mt-1 text-3xl font-bold tracking-tight">{{ $periodes->count() }}</p>
        </section>
        <section class="card">
            <p class="k">Periode aktif</p>
            <p class="mt-1 truncate text-xl font-bold tracking-tight">{{ $aktif?->nama ?? '-' }}</p>
            <p class="k mt-1">{{ $aktif ? $aktif->tanggal_buka->format('d M Y').' – '.$aktif->tanggal_tutup->format('d M Y') : 'Belum dibuka' }}</p>
        </section>
        <section class="card-dark">
            <p class="text-[13px] text-zinc-400">Total kuota terdaftar</p>
            <p class="mt-1 text-3xl font-bold tracking-tight text-white">{{ $periodes->sum('kuota_count') }}</p>
            <p class="mt-1 text-sm text-zinc-400">posisi dari seluruh periode</p>
        </section>
    </div>

    <section class="card overflow-hidden p-0">
        <div class="border-b border-zinc-200 px-5 py-4">
            <h2 class="card-title">Daftar periode</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Masa pendaftaran</th>
                        <th class="px-5 py-3">Kuota</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($periodes as $periode)
                        <tr class="align-top">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-zinc-900">{{ $periode->nama }}</p>
                                <p class="k">Dibuka oleh {{ $periode->dibuka_oleh ? \App\Models\User::find($periode->dibuka_oleh)?->name : 'sistem' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                {{ $periode->tanggal_buka->format('d M Y') }} – {{ $periode->tanggal_tutup->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4">{{ $periode->kuota_count }} posisi</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($periode->status === 'buka')
                                    <span class="pill bg-emerald-100 text-emerald-800">Buka</span>
                                @else
                                    <span class="pill bg-zinc-200 text-zinc-800">Tutup</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" data-item='@json($periode)' onclick="openEditModal(JSON.parse(this.dataset.item))"
                                        class="btn-ghost px-3 py-1.5 text-xs">Edit</button>
                                    <form method="POST" action="{{ route('koordinator.periode.status', $periode) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="{{ $periode->status === 'buka' ? 'btn-ghost' : 'btn-dark' }} px-3 py-1.5 text-xs">
                                            {{ $periode->status === 'buka' ? 'Tutup' : 'Buka' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada periode KP.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Modal tambah / edit periode --}}
<div id="periodeModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs">
    <div class="card max-h-[90vh] w-full max-w-xl overflow-y-auto p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-zinc-200 pb-3">
            <h3 id="modalTitle" class="text-lg font-bold text-zinc-900">Tambah Periode KP</h3>
            <button type="button" onclick="closeModal()" class="rounded-lg px-2 py-1 text-sm font-semibold text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900">✕</button>
        </div>
        <form id="periodeForm" method="POST" action="{{ route('koordinator.periode.store') }}" class="mt-4 space-y-4">
            @csrf
            <div id="methodSpoof"></div>
            <div>
                <label for="field_nama" class="label">Nama periode</label>
                <input type="text" name="nama" id="field_nama" required maxlength="100" placeholder="Contoh: Ganjil 2026/2027" class="input">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="field_tanggal_buka" class="label">Tanggal buka</label>
                    <input type="date" name="tanggal_buka" id="field_tanggal_buka" required class="input">
                </div>
                <div>
                    <label for="field_tanggal_tutup" class="label">Tanggal tutup</label>
                    <input type="date" name="tanggal_tutup" id="field_tanggal_tutup" required class="input">
                </div>
            </div>
            <div>
                <label for="field_status" class="label">Status</label>
                <select name="status" id="field_status" required class="input">
                    <option value="buka">Buka</option>
                    <option value="tutup">Tutup</option>
                </select>
            </div>
            <p class="k">Membuka satu periode akan menutup periode lain yang sedang aktif.</p>
            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 pt-4">
                <button type="button" onclick="closeModal()" class="btn-ghost">Batal</button>
                <button type="submit" class="btn-dark">Simpan Periode</button>
            </div>
        </form>
    </div>
</div>

<script>
const periodeModal = document.getElementById('periodeModal');
const periodeForm = document.getElementById('periodeForm');
const methodSpoof = document.getElementById('methodSpoof');
const modalTitle = document.getElementById('modalTitle');

function openCreateModal() {
    modalTitle.textContent = 'Tambah Periode KP';
    periodeForm.action = "{{ route('koordinator.periode.store') }}";
    methodSpoof.innerHTML = '';
    periodeForm.reset();
    document.getElementById('field_status').value = 'buka';
    periodeModal.classList.remove('hidden');
    periodeModal.classList.add('flex');
}

function openEditModal(item) {
    modalTitle.textContent = 'Edit Periode KP';
    periodeForm.action = `/koordinator/periode/${item.id}`;
    methodSpoof.innerHTML = `<input type="hidden" name="_method" value="PUT">`;
    document.getElementById('field_nama').value = item.nama ?? '';
    document.getElementById('field_tanggal_buka').value = (item.tanggal_buka ?? '').slice(0, 10);
    document.getElementById('field_tanggal_tutup').value = (item.tanggal_tutup ?? '').slice(0, 10);
    document.getElementById('field_status').value = item.status ?? 'tutup';
    periodeModal.classList.remove('hidden');
    periodeModal.classList.add('flex');
}

function closeModal() {
    periodeModal.classList.add('hidden');
    periodeModal.classList.remove('flex');
}
</script>
@endsection
