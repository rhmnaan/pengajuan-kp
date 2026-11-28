<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\PeriodeKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodeKpController extends Controller
{
    /** Daftar periode beserta jumlah kuota yang dibuka pada tiap periode. */
    public function index(): View
    {
        $periodes = PeriodeKp::withCount('kuota')->orderByDesc('tanggal_buka')->get();

        return view('koordinator.periode.index', [
            'periodes' => $periodes,
            'aktif' => $periodes->firstWhere('status', 'buka'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        if ($data['status'] === 'buka') {
            PeriodeKp::where('status', 'buka')->update(['status' => 'tutup']);
        }

        PeriodeKp::create($data + ['dibuka_oleh' => $request->user()->id]);

        return back()->with('success', 'Periode KP berhasil ditambahkan.');
    }

    public function update(Request $request, PeriodeKp $periode): RedirectResponse
    {
        $data = $this->validateData($request);

        if ($data['status'] === 'buka') {
            PeriodeKp::where('status', 'buka')->whereKeyNot($periode->id)->update(['status' => 'tutup']);
        }

        $periode->update($data);

        return back()->with('success', 'Periode KP berhasil diperbarui.');
    }

    /** Buka/tutup periode. Hanya satu periode yang boleh berstatus buka. */
    public function updateStatus(PeriodeKp $periode): RedirectResponse
    {
        $status = $periode->status === 'buka' ? 'tutup' : 'buka';

        if ($status === 'buka') {
            PeriodeKp::where('status', 'buka')->whereKeyNot($periode->id)->update(['status' => 'tutup']);
        }

        $periode->update(['status' => $status]);

        return back()->with('success', 'Status periode berhasil diubah menjadi "' . $status . '".');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after:tanggal_buka'],
            'status' => ['required', 'in:buka,tutup'],
        ], [
            'tanggal_tutup.after' => 'Tanggal tutup harus setelah tanggal buka.',
        ]);
    }
}
