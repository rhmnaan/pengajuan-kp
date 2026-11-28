@php
    $editing = isset($item);
    $val = fn(string $key, mixed $default = null) => old($key, $editing ? $item->{$key} : $default);
@endphp
<form method="POST" action="{{ $editing ? route('instansi.kuota.update', $item) : route('instansi.kuota.store') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="sm:col-span-2 lg:col-span-3">
        <label class="label" for="judul-{{ $editing ? $item->id : 'baru' }}">Judul posisi</label>
        <input id="judul-{{ $editing ? $item->id : 'baru' }}" name="judul" value="{{ $val('judul') }}" class="input" placeholder="Contoh: Asisten Divisi Data" required>
        @error('judul')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label" for="periode-{{ $editing ? $item->id : 'baru' }}">Periode KP</label>
        {{-- Kuota selalu masuk ke periode yang sedang berjalan --}}
        <input id="periode-{{ $editing ? $item->id : 'baru' }}" value="{{ $periode?->nama }}" class="input" disabled>
    </div>

    <div>
        <label class="label" for="jumlah-{{ $editing ? $item->id : 'baru' }}">Jumlah kuota</label>
        <input id="jumlah-{{ $editing ? $item->id : 'baru' }}" type="number" min="1" name="jumlah_kuota" value="{{ $val('jumlah_kuota', 1) }}" class="input" required>
        @error('jumlah_kuota')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label" for="wajib-{{ $editing ? $item->id : 'baru' }}">Wajib proposal</label>
        <select id="wajib-{{ $editing ? $item->id : 'baru' }}" name="wajib_proposal" class="input">
            <option value="0" @selected((string) $val('wajib_proposal', '0') === '0')>Tidak</option>
            <option value="1" @selected((string) $val('wajib_proposal', '0') === '1')>Ya</option>
        </select>
    </div>

    <div>
        <label class="label" for="mode-{{ $editing ? $item->id : 'baru' }}">Mode KP</label>
        <select id="mode-{{ $editing ? $item->id : 'baru' }}" name="mode" class="input">
            @foreach (['luring' => 'Luring', 'daring' => 'Daring', 'hybrid' => 'Hybrid'] as $key => $label)
                <option value="{{ $key }}" @selected($val('mode', 'luring') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="label" for="status-{{ $editing ? $item->id : 'baru' }}">Status</label>
        <select id="status-{{ $editing ? $item->id : 'baru' }}" name="status" class="input">
            @foreach (['draft' => 'Draft', 'dipublikasikan' => 'Dipublikasikan', 'ditutup' => 'Ditutup'] as $key => $label)
                <option value="{{ $key }}" @selected($val('status', 'draft') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="label" for="mulai-{{ $editing ? $item->id : 'baru' }}">Tanggal mulai</label>
        <input id="mulai-{{ $editing ? $item->id : 'baru' }}" type="date" name="tanggal_mulai" value="{{ optional($val('tanggal_mulai'))->format('Y-m-d') ?: $val('tanggal_mulai') }}" class="input" required>
    </div>

    <div>
        <label class="label" for="selesai-{{ $editing ? $item->id : 'baru' }}">Tanggal selesai</label>
        <input id="selesai-{{ $editing ? $item->id : 'baru' }}" type="date" name="tanggal_selesai" value="{{ optional($val('tanggal_selesai'))->format('Y-m-d') ?: $val('tanggal_selesai') }}" class="input" required>
    </div>

    <div class="sm:col-span-2 lg:col-span-3">
        <label class="label" for="skill-{{ $editing ? $item->id : 'baru' }}">Skill dibutuhkan</label>
        <input id="skill-{{ $editing ? $item->id : 'baru' }}" name="skill_dibutuhkan" value="{{ $val('skill_dibutuhkan') }}" class="input" placeholder="Contoh: Python, SQL, komunikasi">
    </div>

    <div class="sm:col-span-2 lg:col-span-3">
        <label class="label" for="deskripsi-{{ $editing ? $item->id : 'baru' }}">Deskripsi</label>
        <textarea id="deskripsi-{{ $editing ? $item->id : 'baru' }}" name="deskripsi" rows="3" class="input">{{ $val('deskripsi') }}</textarea>
    </div>

    <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-3">
        <button class="btn-dark">{{ $editing ? 'Simpan perubahan' : 'Tambah posisi' }}</button>
        @if ($editing)
            <a href="{{ route('instansi.kuota.index') }}" class="btn-ghost">Batal</a>
        @endif
    </div>
</form>
