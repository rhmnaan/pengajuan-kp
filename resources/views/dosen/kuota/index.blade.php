@extends('layouts.app')

@section('title', 'KP Internal')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="page-title">KP Internal</h1>
            <!-- <p class="mt-1 text-sm text-zinc-500">
                @if ($dosen)
                {{ $dosen->prodi }} · NIP {{ $dosen->nip }} — Kelola topik, kuota, proposal, dan publikasi KP internal.
                @else
                Kelola topik, kuota, kewajiban proposal, serta publikasi atau penutupan KP internal.
                @endif
            </p> -->
        </div>

        <button type="button" onclick="openCreateModal()" @disabled(!$dosen || ! $periode)
            title="{{ $periode ? '' : 'Di luar masa periode KP' }}"
            class="btn-dark disabled:cursor-not-allowed disabled:opacity-50">
            + Tambah Kuota
        </button>
    </div>

    {{-- Peringatan data prasyarat --}}
    @if (!$dosen)
    <div class="card border-amber-300 bg-amber-50 text-sm text-amber-900">
        Akun Anda belum terhubung ke tabel <code class="font-semibold">dosen</code>. Pastikan terdapat baris pada tabel
        <code class="font-semibold">dosen</code> dengan <code class="font-semibold">user_id</code> sesuai akun yang
        sedang login.
    </div>
    @endif

@if ($periode)
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm">
        <span><b class="text-emerald-700">Periode {{ $periode->nama }} sedang berjalan.</b> Kuota bisa ditambah dan diubah sampai {{ $periode->tanggal_tutup->translatedFormat('d F Y') }}.</span>
    </div>
@else
    <div class="rounded-2xl border border-amber-200 bg-white px-4 py-3 text-sm text-zinc-700">
        <b class="text-amber-800">Di luar masa periode KP.</b> Tambah, ubah, dan publikasi kuota dinonaktifkan.
        {{ $berikutnya ? 'Periode '.$berikutnya->nama.' dibuka mulai '.$berikutnya->tanggal_buka->translatedFormat('d F Y').'.' : 'Tunggu Koordinator KP membuka periode baru.' }}
        Kuota yang sudah ada tetap bisa ditutup.
    </div>
@endif


    {{-- Error validasi --}}
    @if ($errors->any())
    <div class="card border-red-300 bg-red-50 text-sm text-red-800">
        <p class="font-semibold">Periksa kembali isian form:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Kartu Ringkasan --}}
    @php
    $totalTopik = $kuotaList->count();
    $totalKuota = (int) $kuotaList->sum('jumlah_kuota');
    $totalTerisi = (int) $kuotaList->sum('kuota_terisi');
    $sisaKuota = max(0, $totalKuota - $totalTerisi);
    @endphp
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="card">
            <p class="k">Total Topik Internal</p>
            <p class="mt-2 text-2xl font-bold text-zinc-900">{{ $totalTopik }}</p>
        </div>
        <div class="card">
            <p class="k">Kapasitas Kuota</p>
            <p class="mt-2 text-2xl font-bold text-zinc-900">{{ $totalKuota }} <span
                    class="text-sm font-normal text-zinc-500">mahasiswa</span></p>
        </div>
        <div class="card-dark">
            <p class="text-[13px] text-zinc-400">Terisi / Sisa Kuota</p>
            <p class="mt-2 text-2xl font-bold text-white">{{ $totalTerisi }} / {{ $sisaKuota }} <span
                    class="text-sm font-normal text-zinc-300">sisa</span></p>
        </div>
    </div>

    {{-- Tabel Daftar Topik --}}
    <div class="card overflow-hidden p-0">
        <div class="border-b border-zinc-200 px-5 py-4">
            <h2 class="card-title">Daftar Topik Kuota Internal</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="px-5 py-3">Topik &amp; Skill</th>
                        <th class="px-5 py-3">Periode &amp; Mode</th>
                        <th class="px-5 py-3">Proposal</th>
                        <th class="px-5 py-3">Kuota</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($kuotaList as $item)
                    @php
                    $sisa = max(0, (int) $item->jumlah_kuota - (int) $item->kuota_terisi);
                    $skills = array_values(array_filter(array_map('trim', explode(',', (string) ($item->skill_dibutuhkan
                    ?? '')))));
                    @endphp
                    <tr class="align-top">
                        <td class="max-w-sm px-5 py-4">
                            <div class="font-semibold text-zinc-900">{{ $item->judul }}</div>
                            @if ($item->deskripsi)
                            <p class="mt-1 line-clamp-2 text-xs text-zinc-500">{{ $item->deskripsi }}</p>
                            @endif
                            @if (!empty($skills))
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($skills as $skill)
                                <span class="chip">{{ $skill }}</span>
                                @endforeach
                            </div>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="font-medium text-zinc-900">
                                {{ $item->nama_periode ?? ('Periode #' . $item->periode_id) }}
                            </div>
                            <div class="mt-1 text-xs capitalize text-zinc-500">
                                Mode: {{ $item->mode }} · {{ $item->tanggal_mulai }} s/d {{ $item->tanggal_selesai }}
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($item->wajib_proposal)
                            <span class="pill bg-amber-100 text-amber-800">Wajib Proposal</span>
                            @else
                            <span class="pill bg-zinc-100 text-zinc-700">Tidak Wajib</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="font-semibold text-zinc-900">{{ $item->kuota_terisi }} /
                                {{ $item->jumlah_kuota }}</div>
                            <div class="text-xs text-zinc-500">Sisa: {{ $sisa }}</div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($item->status === 'dipublikasikan')
                            <span class="pill bg-emerald-100 text-emerald-800">Dipublikasikan</span>
                            @elseif ($item->status === 'ditutup')
                            <span class="pill bg-red-100 text-red-700">Ditutup</span>
                            @else
                            <span class="pill bg-zinc-200 text-zinc-800">Draft</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            @if ($periode && (int) $item->periode_id === (int) $periode->id)
                                <button type="button" data-item='@json($item)'
                                    onclick="openEditModal(JSON.parse(this.dataset.item))"
                                    class="btn-ghost px-3 py-1.5 text-xs">
                                    Edit
                                </button>
                            @else
                                <span class="text-xs text-zinc-400" title="Hanya kuota pada periode yang sedang berjalan yang bisa diubah">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-zinc-500">
                            Belum ada topik kuota internal. Klik <strong>+ Tambah Kuota Internal</strong> untuk
                            menambahkan topik baru.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Topik Kuota Internal --}}
<div id="kuotaModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs">
    <div class="card max-h-[90vh] w-full max-w-2xl overflow-y-auto p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-zinc-200 pb-3">
            <h3 id="modalTitle" class="text-lg font-bold text-zinc-900">Tambah Kuota Internal</h3>
            <button type="button" onclick="closeModal()"
                class="rounded-lg px-2 py-1 text-sm font-semibold text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900">
                ✕
            </button>
        </div>

        <form id="kuotaForm" method="POST" action="{{ route('dosen.kuota.store') }}" class="mt-4 space-y-4">
            @csrf
            <div id="methodSpoof"></div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="field_periode_id" class="label">Periode KP</label>
                    {{-- Kuota selalu masuk ke periode yang sedang berjalan --}}
                    <input id="field_periode_id" value="{{ $periode?->nama }}" class="input" disabled>
                </div>

                <div>
                    <label for="field_status" class="label">Status</label>
                    <select name="status" id="field_status" required class="input">
                        <option value="draft">Draft</option>
                        <option value="dipublikasikan">Dipublikasikan</option>
                        <option value="ditutup">Ditutup</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="field_judul" class="label">Judul Topik</label>
                <input type="text" name="judul" id="field_judul" required
                    placeholder="Contoh: Pengembangan Sistem Informasi Manajemen Praktikum" class="input">
            </div>

            <div>
                <label for="field_deskripsi" class="label">Deskripsi (Opsional)</label>
                <textarea name="deskripsi" id="field_deskripsi" rows="3"
                    placeholder="Jelaskan fokus topik, aktivitas KP, dan luaran yang diharapkan..."
                    class="input"></textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="field_skill_dibutuhkan" class="label">Skill Dibutuhkan</label>
                    <input type="text" name="skill_dibutuhkan" id="field_skill_dibutuhkan"
                        placeholder="Laravel, MySQL, Tailwind" class="input">
                </div>

                <div>
                    <label for="field_jumlah_kuota" class="label">Jumlah Kuota</label>
                    <input type="number" name="jumlah_kuota" id="field_jumlah_kuota" min="1" max="65535" value="2"
                        required class="input">
                </div>

                <div>
                    <label for="field_mode" class="label">Mode Pelaksanaan</label>
                    <select name="mode" id="field_mode" required class="input">
                        <option value="luring">Luring</option>
                        <option value="daring">Daring</option>
                        <option value="hybrid">Hybrid</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="field_tanggal_mulai" class="label">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" id="field_tanggal_mulai" required class="input">
                </div>

                <div>
                    <label for="field_tanggal_selesai" class="label">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" id="field_tanggal_selesai" required class="input">
                </div>

                <div>
                    <label for="field_wajib_proposal" class="label">Wajib Proposal</label>
                    <select name="wajib_proposal" id="field_wajib_proposal" required class="input">
                        <option value="1">Ya (Wajib)</option>
                        <option value="0">Tidak Wajib</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 pt-4">
                <button type="button" onclick="closeModal()" class="btn-ghost">
                    Batal
                </button>
                <button type="submit" class="btn-dark">
                    Simpan Topik
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const kuotaModal = document.getElementById('kuotaModal');
const kuotaForm = document.getElementById('kuotaForm');
const methodSpoof = document.getElementById('methodSpoof');
const modalTitle = document.getElementById('modalTitle');

function openCreateModal() {
    modalTitle.textContent = 'Tambah Kuota Internal';
    kuotaForm.action = "{{ route('dosen.kuota.store') }}";
    methodSpoof.innerHTML = '';
    kuotaForm.reset();
    document.getElementById('field_jumlah_kuota').value = 2;
    document.getElementById('field_mode').value = 'luring';
    document.getElementById('field_status').value = 'dipublikasikan';
    document.getElementById('field_wajib_proposal').value = '0';
    kuotaModal.classList.remove('hidden');
    kuotaModal.classList.add('flex');
}

function openEditModal(item) {
    modalTitle.textContent = 'Edit Kuota Internal';
    kuotaForm.action = `/dosen/kuota/${item.id}`;
    methodSpoof.innerHTML = `<input type="hidden" name="_method" value="PUT">`;
    document.getElementById('field_judul').value = item.judul ?? '';
    document.getElementById('field_deskripsi').value = item.deskripsi ?? '';
    document.getElementById('field_skill_dibutuhkan').value = item.skill_dibutuhkan ?? '';
    document.getElementById('field_jumlah_kuota').value = item.jumlah_kuota ?? 1;
    document.getElementById('field_mode').value = item.mode ?? 'luring';
    document.getElementById('field_tanggal_mulai').value = (item.tanggal_mulai ?? '').slice(0, 10);
    document.getElementById('field_tanggal_selesai').value = (item.tanggal_selesai ?? '').slice(0, 10);
    document.getElementById('field_wajib_proposal').value = item.wajib_proposal ? '1' : '0';
    document.getElementById('field_status').value = item.status ?? 'draft';
    kuotaModal.classList.remove('hidden');
    kuotaModal.classList.add('flex');
}

function closeModal() {
    kuotaModal.classList.add('hidden');
    kuotaModal.classList.remove('flex');
}
</script>
@endsection