@extends('layouts.app')
@section('title', 'Kelola Mahasiswa Bimbingan')
@section('content')
@php
    $m = $pengajuan->mahasiswa;
    $peranMonev = array_keys(array_filter(['dosen_wali' => $peran['pembimbing'], 'pembimbing_lapangan' => $peran['lapangan']]));
    $labelMonev = ['dosen_wali' => 'Dosen pembimbing', 'pembimbing_lapangan' => 'Pembimbing lapangan'];
    $formNilai = array_keys(array_filter(['dosen_pembimbing' => $peran['pembimbing'], 'pembimbing_lapangan' => $peran['lapangan']]));
    $judulNilai = ['dosen_pembimbing' => 'Nilai dosen pembimbing', 'pembimbing_lapangan' => 'Nilai pembimbing lapangan'];
@endphp
<a href="{{ route('dosen.bimbingan.index') }}" class="back">← Mahasiswa bimbingan</a>
<div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="k">KP {{ $pengajuan->jenis }} · {{ $pengajuan->kuota->pembuka() }} · {{ $pengajuan->kuota->judul }}</p>
        <h1 class="page-title">{{ $m->user->name }} <span class="font-medium text-zinc-400">· {{ $m->nim }}</span></h1>
        <div class="mt-2 flex flex-wrap gap-1">
            @if ($peran['pembimbing'])<span class="chip">Anda: dosen pembimbing</span>@endif
            @if ($peran['lapangan'])<span class="chip">Anda: pembimbing lapangan</span>@endif
        </div>
    </div>
    <span class="pill {{ $pengajuan->statusWarna() }}">{{ $pengajuan->statusLabel() }}</span>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <section class="card-dark col-span-2">
        <p class="text-[13px] text-zinc-400">Judul pengajuan</p>
        <p class="mt-1 text-xl font-bold leading-tight tracking-tight text-white">{{ $pengajuan->judul_usulan }}</p>
        <p class="mt-3 text-sm text-zinc-400">{{ $pengajuan->tanggal_mulai->format('d M Y') }} – {{ $pengajuan->tanggal_selesai->format('d M Y') }}</p>
    </section>
    <section class="card">
        <p class="k">Logbook</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $logbook->count() }}</p>
        <p class="k mt-1">{{ $monev->count() }} umpan balik total</p>
    </section>
    <section class="card">
        <p class="k">Nilai akhir</p>
        <p class="mt-1 text-3xl font-bold tracking-tight">{{ $nilaiAkhir ? number_format($nilaiAkhir->nilai_angka, 2) . ' · ' . $nilaiAkhir->nilai_huruf : '-' }}</p>
        <p class="k mt-1">{{ $nilaiAkhir ? str_replace('_', ' ', $nilaiAkhir->status_verifikasi) : 'menunggu kedua penilai' }}</p>
    </section>
</div>

@unless ($bisaDikelola)
    <div class="card mb-4 bg-zinc-50 text-sm text-zinc-600">KP ini sudah {{ strtolower($pengajuan->statusLabel()) }}. Data hanya bisa dilihat.</div>
@endunless

<div class="grid items-start gap-3 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <section class="card">
            <h2 class="card-title mb-4">Data mahasiswa</h2>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]">
                <dt class="k">Prodi / semester</dt><dd class="font-medium">{{ $m->prodi }} · semester {{ $m->semester }}</dd>
                <dt class="k">No. HP</dt><dd>{{ $m->no_hp ?? '-' }}</dd>
                <dt class="k">Dosen pembimbing</dt><dd>{{ $pengajuan->dosenPembimbing?->user?->name ?? $m->dosenWali?->user?->name ?? '-' }}</dd>
                <dt class="k">Pembimbing lapangan</dt><dd>{{ $pengajuan->pembimbingLapangan?->name ?? '-' }}</dd>
                @if ($pengajuan->rencana_kegiatan)<dt class="k">Rencana kegiatan</dt><dd>{{ $pengajuan->rencana_kegiatan }}</dd>@endif
                <dt class="k">Berkas</dt>
                <dd class="flex flex-wrap gap-2">
                    @forelse ($pengajuan->berkas as $b)
                        <a href="{{ asset('storage/'.$b->path) }}" target="_blank" class="chip hover:bg-zinc-200">{{ strtoupper(str_replace('_', ' ', $b->jenis)) }} · {{ $b->nama_file }}</a>
                    @empty
                        <span class="text-zinc-500">-</span>
                    @endforelse
                </dd>
            </dl>
        </section>

        {{-- ================= Monev: logbook + umpan balik ================= --}}
        <section class="card">
            <h2 class="card-title mb-1">Logbook & monev</h2>
            <p class="k mb-4">Baca logbook mingguan mahasiswa dan beri umpan balik per minggu.</p>
            <div class="space-y-3 text-sm">
                @forelse ($logbook as $l)
                    <div class="rounded-xl border border-zinc-200 p-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-semibold">Minggu {{ $l->minggu_ke }}</p>
                            <p class="k">{{ \Carbon\Carbon::parse($l->tanggal)->format('d M Y') }}</p>
                        </div>
                        <p class="mt-1 text-zinc-700">{{ $l->kegiatan }}</p>
                        @if ($l->kendala)<p class="k mt-1">Kendala: {{ $l->kendala }}</p>@endif
                        @if ($l->dokumentasi)<a href="{{ asset('storage/'.$l->dokumentasi) }}" target="_blank" class="k mt-1 inline-block underline">Lihat dokumentasi</a>@endif

                        @foreach ($monevPerLogbook[$l->id] ?? [] as $v)
                            <div class="mt-3 rounded-lg bg-zinc-50 p-3">
                                <p class="text-xs font-semibold text-zinc-500">{{ $labelMonev[$v->peran] ?? $v->peran }} · {{ $v->nama_penilai }} · {{ \Carbon\Carbon::parse($v->created_at)->format('d M Y H:i') }}</p>
                                <p class="mt-1 text-zinc-800">{{ $v->umpan_balik }}</p>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <p class="text-zinc-500">Mahasiswa belum mengisi logbook.</p>
                @endforelse
            </div>

            @php $umum = $monev->whereNull('logbook_id'); @endphp
            @if ($umum->isNotEmpty())
                <h3 class="mt-5 mb-2 text-sm font-semibold">Umpan balik umum</h3>
                <div class="space-y-2 text-sm">
                    @foreach ($umum as $v)
                        <div class="rounded-lg bg-zinc-50 p-3">
                            <p class="text-xs font-semibold text-zinc-500">{{ $labelMonev[$v->peran] ?? $v->peran }} · {{ $v->nama_penilai }} · {{ \Carbon\Carbon::parse($v->created_at)->format('d M Y H:i') }}</p>
                            <p class="mt-1 text-zinc-800">{{ $v->umpan_balik }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($bisaDikelola)
                <form method="POST" action="{{ route('dosen.bimbingan.monev', $pengajuan) }}" class="mt-4 grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="label" for="logbook_id">Terkait logbook</label>
                        <select id="logbook_id" name="logbook_id" class="input">
                            <option value="">Umum</option>
                            @foreach ($logbook as $l)
                                <option value="{{ $l->id }}" @selected((string) old('logbook_id') === (string) $l->id)>Minggu {{ $l->minggu_ke }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        @if (count($peranMonev) > 1)
                            <label class="label" for="peran_monev">Sebagai</label>
                            <select id="peran_monev" name="peran" class="input">
                                @foreach ($peranMonev as $pm)
                                    <option value="{{ $pm }}" @selected(old('peran') === $pm)>{{ $labelMonev[$pm] }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="peran" value="{{ $peranMonev[0] }}">
                            <p class="label">Sebagai</p>
                            <p class="input bg-zinc-50">{{ $labelMonev[$peranMonev[0]] }}</p>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="umpan_balik">Umpan balik</label>
                        <textarea id="umpan_balik" name="umpan_balik" rows="3" class="input" placeholder="Tulis umpan balik untuk mahasiswa" required>{{ old('umpan_balik') }}</textarea>
                    </div>
                    <div class="sm:col-span-2"><button class="btn-dark">Kirim umpan balik</button></div>
                </form>
            @endif
        </section>

        {{-- ================= Tugas (khusus pembimbing lapangan internal) ================= --}}
        @if ($peran['lapangan'] || $tugas->isNotEmpty())
            <section class="card">
                <h2 class="card-title mb-1">Tugas KP</h2>
                <p class="k mb-3">{{ $peran['lapangan'] ? 'Anda pembimbing lapangan KP internal ini, jadi Anda yang memberi tugas.' : 'Tugas dari pembimbing lapangan.' }}</p>
                <div class="space-y-2 text-sm">
                    @forelse ($tugas as $t)
                        <div class="rounded-xl border border-zinc-200 p-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="font-semibold">{{ $t->judul }}</p>
                                <span class="chip capitalize">{{ $t->status }}</span>
                            </div>
                            @if ($t->deskripsi)<p class="mt-1 text-zinc-700">{{ $t->deskripsi }}</p>@endif
                            <p class="k mt-1">
                                Diberikan {{ \Carbon\Carbon::parse($t->created_at)->format('d M Y') }}
                                @if ($t->tenggat) · Tenggat {{ \Carbon\Carbon::parse($t->tenggat)->format('d M Y') }}@endif
                            </p>
                        </div>
                    @empty
                        <p class="text-zinc-500">Belum ada tugas.</p>
                    @endforelse
                </div>

                @if ($peran['lapangan'] && $bisaDikelola)
                    <form method="POST" action="{{ route('dosen.bimbingan.tugas', $pengajuan) }}" class="mt-4 grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="label" for="judul">Judul tugas</label>
                            <input id="judul" name="judul" value="{{ old('judul') }}" class="input" placeholder="Contoh: Rancang ERD modul penilaian" required>
                        </div>
                        <div>
                            <label class="label" for="tenggat">Tenggat</label>
                            <input id="tenggat" type="date" name="tenggat" value="{{ old('tenggat') }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="deskripsi">Deskripsi</label>
                            <input id="deskripsi" name="deskripsi" value="{{ old('deskripsi') }}" class="input" placeholder="Opsional">
                        </div>
                        <div class="sm:col-span-2"><button class="btn-dark">Beri tugas</button></div>
                    </form>
                @endif
            </section>
        @endif
    </div>

    {{-- ================= Input nilai ================= --}}
    <aside class="space-y-3">
        @foreach ($formNilai as $pn)
            @php
                $nilaiSaya = $penilaian[$pn] ?? null;
                $detailSaya = $nilaiSaya ? ($detail[$nilaiSaya->id] ?? collect())->values() : collect();
                $bobotText = collect($aspek[$pn])->map(fn ($a) => strtolower($a['aspek']) . ' ' . $a['bobot'] . '%')->join(', ');
            @endphp
            <section class="card">
                <h2 class="card-title mb-1">{{ $judulNilai[$pn] }}</h2>
                <p class="k mb-4">Bobot: {{ $bobotText }}.</p>
                @if ($bisaDikelola && ! $nilaiTerkunci)
                    <form method="POST" action="{{ route('dosen.bimbingan.nilai', $pengajuan) }}" class="space-y-3" oninput="hitung{{ $loop->index }}()">
                        @csrf
                        <input type="hidden" name="peran" value="{{ $pn }}">
                        @foreach ($aspek[$pn] as $i => $a)
                            <div>
                                <label class="label" for="nilai-{{ $pn }}-{{ $i }}">{{ $a['aspek'] }} <span class="font-normal text-zinc-400">({{ $a['bobot'] }}%)</span></label>
                                <input id="nilai-{{ $pn }}-{{ $i }}" type="number" min="0" max="100" step="0.01" name="nilai[{{ $i }}]" data-bobot="{{ $a['bobot'] }}"
                                    value="{{ old('peran') === $pn ? old('nilai.' . $i) : $detailSaya->get($i)?->nilai }}" class="input nilai-{{ $loop->parent->index }}" placeholder="0–100" required>
                            </div>
                        @endforeach
                        <p class="k">Total: <span id="total-{{ $loop->index }}" class="font-semibold text-zinc-900">{{ $nilaiSaya ? number_format($nilaiSaya->nilai_total, 2) : '-' }}</span></p>
                        <button class="btn-dark w-full">{{ $nilaiSaya ? 'Perbarui nilai' : 'Simpan nilai' }}</button>
                    </form>
                    <script>
                        function hitung{{ $loop->index }}() {
                            let t = 0;
                            document.querySelectorAll('.nilai-{{ $loop->index }}').forEach(el => t += (parseFloat(el.value) || 0) * el.dataset.bobot / 100);
                            document.getElementById('total-{{ $loop->index }}').textContent = t.toFixed(2);
                        }
                    </script>
                @else
                    @if ($nilaiSaya)
                        <dl class="space-y-1 text-sm">
                            @foreach ($detailSaya as $d)
                                <div class="flex justify-between gap-2"><dt class="text-zinc-600">{{ $d->aspek }} ({{ $d->bobot }}%)</dt><dd class="font-semibold">{{ $d->nilai }}</dd></div>
                            @endforeach
                            <div class="flex justify-between gap-2 border-t border-zinc-200 pt-2"><dt>Total</dt><dd class="font-bold">{{ number_format($nilaiSaya->nilai_total, 2) }}</dd></div>
                        </dl>
                    @else
                        <p class="text-sm text-zinc-500">Belum dinilai.</p>
                    @endif
                    @if ($nilaiTerkunci)<p class="k mt-3">Nilai sudah disahkan Koordinator KP.</p>@endif
                @endif
            </section>
        @endforeach

        <section class="card">
            <h2 class="card-title mb-3">Rekap nilai</h2>
            <dl class="space-y-2 text-sm">
                @foreach (['pembimbing_lapangan' => 'Pembimbing lapangan', 'dosen_pembimbing' => 'Dosen pembimbing'] as $key => $label)
                    <div class="flex justify-between gap-2">
                        <dt class="text-zinc-600">{{ $label }}</dt>
                        <dd class="font-semibold">{{ isset($penilaian[$key]) ? number_format($penilaian[$key]->nilai_total, 2) : 'belum' }}</dd>
                    </div>
                @endforeach
                <div class="flex justify-between gap-2 border-t border-zinc-200 pt-2">
                    <dt>Nilai akhir</dt>
                    <dd class="font-bold">{{ $nilaiAkhir ? number_format($nilaiAkhir->nilai_angka, 2) . ' (' . $nilaiAkhir->nilai_huruf . ')' : '-' }}</dd>
                </div>
            </dl>
            <p class="k mt-3">Nilai akhir = rata-rata kedua penilai, lalu diverifikasi Koordinator KP.</p>
        </section>
    </aside>
</div>
@endsection
