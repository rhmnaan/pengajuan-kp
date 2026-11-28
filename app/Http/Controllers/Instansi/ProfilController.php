<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    private function instansi(Request $request): Instansi
    {
        return $request->user()->instansi()->firstOrFail();
    }

    public function index(Request $request): View
    {
        return view('instansi.profil.index', ['instansi' => $this->instansi($request)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $instansi = $this->instansi($request);

        $data = $request->validate([
            'alamat' => ['nullable', 'string', 'max:1000'],
            'kota' => ['nullable', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'jabatan_cp' => ['nullable', 'string', 'max:100'],
        ]);

        $instansi->update($data);

        return back()->with('success', 'Profil instansi berhasil diperbarui.');
    }
}
