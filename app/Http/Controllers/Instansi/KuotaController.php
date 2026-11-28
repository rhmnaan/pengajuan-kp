<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use App\Models\KuotaKp;
use App\Models\PeriodeKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuotaController extends Controller
{
    private function instansi(Request $request): Instansi
    {
        return $request->user()->instansi()->firstOrFail();
    }

    public function index(Request $request): View
    {
        $instansi = $this->instansi($request);
        $cari = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['draft', 'dipublikasikan', 'ditutup'], true) ? $request->query('status') : null;
        $periodeId = (int) $request->query('periode_id') ?: null;

        $semua = KuotaKp::where('instansi_id', $instansi->id)->where('jenis', 'eksternal')->get();

        $kuota = KuotaKp::where('instansi_id', $instansi->id)
            ->where('jenis', 'eksternal')
            ->with('periode')
            ->when($cari !== '', fn($q) => $q->where(fn($w) => $w
                ->where('judul', 'like', "%{$cari}%")
                ->orWhere('deskripsi', 'like', "%{$cari}%")
                ->orWhere('skill_dibutuhkan', 'like', "%{$cari}%")))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($periodeId, fn($q) => $q->where('periode_id', $periodeId))
            ->orderByDesc('created_at')
            ->get();

        return view('instansi.kuota.index', [
            'instansi' => $instansi,
            'kuota' => $kuota,
            'semua' => $semua,
            'periodes' => PeriodeKp::orderByDesc('tanggal_buka')->get(),
            // Input kuota hanya dibuka selama masa periode KP
            'periode' => PeriodeKp::berjalan(),
            'berikutnya' => PeriodeKp::berikutnya(),
            'cari' => $cari,
            'status' => $status,
            'periodeId' => $periodeId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $instansi = $this->instansi($request);
        if (! $periode = PeriodeKp::berjalan()) {
            return back()->with('error', 'Di luar masa periode KP. Kuota hanya bisa diinput saat periode dibuka Koordinator KP.');
        }
        $data = $this->validateKuota($request);

        KuotaKp::create($data + [
            'periode_id' => $periode->id,
            'jenis' => 'eksternal',
            'instansi_id' => $instansi->id,
            'dosen_id' => null,
            'kuota_terisi' => 0,
        ]);

        return back()->with('success', 'Posisi KP berhasil ditambahkan.');
    }

    public function update(Request $request, KuotaKp $kuota): RedirectResponse
    {
        $instansi = $this->instansi($request);
        abort_unless((int) $kuota->instansi_id === (int) $instansi->id && $kuota->jenis === 'eksternal', 403);
        if (! $kuota->bisaDiubah(PeriodeKp::berjalan())) {
            return back()->with('error', 'Kuota ini bukan milik periode yang sedang berjalan, tidak bisa diubah.');
        }

        $data = $this->validateKuota($request, (int) $kuota->kuota_terisi);
        $kuota->update($data);

        return back()->with('success', 'Posisi KP berhasil diperbarui.');
    }

    public function updateStatus(Request $request, KuotaKp $kuota): RedirectResponse
    {
        $instansi = $this->instansi($request);
        abort_unless((int) $kuota->instansi_id === (int) $instansi->id && $kuota->jenis === 'eksternal', 403);

        $data = $request->validate(['status' => ['required', 'in:draft,dipublikasikan,ditutup']]);
        // Menutup kuota selalu boleh; membuka/mempublikasikan hanya di masa periode
        if ($data['status'] !== 'ditutup' && ! $kuota->bisaDiubah(PeriodeKp::berjalan())) {
            return back()->with('error', 'Di luar masa periode KP. Kuota hanya bisa diinput saat periode dibuka Koordinator KP.');
        }
        $kuota->update(['status' => $data['status']]);

        return back()->with('success', 'Status posisi berhasil diubah.');
    }

    private function validateKuota(Request $request, int $terisi = 0): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'skill_dibutuhkan' => ['nullable', 'string', 'max:1000'],
            'jumlah_kuota' => ['required', 'integer', 'min:' . max(1, $terisi), 'max:65535'],
            'wajib_proposal' => ['required', 'boolean'],
            'mode' => ['required', 'in:luring,daring,hybrid'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:draft,dipublikasikan,ditutup'],
        ]);
    }
}
