<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Profil akun untuk semua role. Data akademik/kepegawaian dibaca dari SIAKAD (read-only). */
class ProfilController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('mahasiswa.dosenWali.user', 'dosen', 'instansi');

        $jumlahWali = $user->dosen?->mahasiswaWali()->count();

        return view('profil.index', compact('user', 'jumlahWali'));
    }

    /** Mahasiswa hanya boleh mengubah no. HP dan keahlian. */
    public function update(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Hanya mahasiswa yang dapat mengubah data ini.');

        $data = $request->validate([
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'keahlian' => ['nullable', 'string', 'max:1000'],
        ], [
            'no_hp.regex' => 'No. HP hanya boleh berisi angka, spasi, + atau -.',
        ]);

        $mahasiswa->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
