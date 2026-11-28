<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Instansi;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data master (simulasi SIAKAD): mahasiswa, dosen, instansi. Staff bisa melihat dan memperbarui. */
class MasterController extends Controller
{
    private const TIPE = [
        'mahasiswa' => Mahasiswa::class,
        'dosen' => Dosen::class,
        'instansi' => Instansi::class,
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TIPE) ? $request->query('tab') : 'mahasiswa';
        $cari = trim((string) $request->query('q'));

        $data = match ($tab) {
            'mahasiswa' => Mahasiswa::with('user', 'dosenWali.user')
                ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nim', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))))
                ->orderBy('nim')->get(),
            'dosen' => Dosen::with('user')->withCount('mahasiswaWali')
                ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nip', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))))
                ->orderBy('nip')->get(),
            'instansi' => Instansi::with('user')
                ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kota', 'like', "%{$cari}%")))
                ->orderBy('nama')->get(),
        };

        $jumlah = collect(self::TIPE)->map(fn ($kelas) => $kelas::count());

        return view('staff.master.index', compact('tab', 'cari', 'data', 'jumlah'));
    }

    public function edit(string $tipe, int $id): View
    {
        $model = $this->cari($tipe, $id);
        $dosenList = $tipe === 'mahasiswa' ? Dosen::with('user')->get()->sortBy('user.name') : collect();

        return view('staff.master.edit', compact('tipe', 'model', 'dosenList'));
    }

    public function update(Request $request, string $tipe, int $id): RedirectResponse
    {
        $model = $this->cari($tipe, $id);

        $rules = match ($tipe) {
            'mahasiswa' => [
                'name' => ['required', 'string', 'max:255'],
                'nim' => ['required', 'string', 'max:20', Rule::unique('mahasiswa', 'nim')->ignore($model->id)],
                'prodi' => ['required', 'string', 'max:100'],
                'angkatan' => ['required', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
                'semester' => ['required', 'integer', 'min:1', 'max:14'],
                'sks_lulus' => ['required', 'integer', 'min:0', 'max:200'],
                'ipk' => ['required', 'numeric', 'min:0', 'max:4'],
                'status_akademik' => ['required', Rule::in(['aktif', 'cuti', 'nonaktif'])],
                'dosen_wali_id' => ['nullable', 'exists:dosen,id'],
            ],
            'dosen' => [
                'name' => ['required', 'string', 'max:255'],
                'nip' => ['required', 'string', 'max:30', Rule::unique('dosen', 'nip')->ignore($model->id)],
                'prodi' => ['required', 'string', 'max:100'],
            ],
            'instansi' => [
                'nama' => ['required', 'string', 'max:255'],
                'kategori' => ['required', Rule::in(array_keys(Instansi::KATEGORI_LABEL))],
                'alamat' => ['nullable', 'string', 'max:1000'],
                'kota' => ['nullable', 'string', 'max:100'],
                'telepon' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'website' => ['nullable', 'string', 'max:255'],
                'contact_person' => ['nullable', 'string', 'max:255'],
                'jabatan_cp' => ['nullable', 'string', 'max:255'],
            ],
        };

        $data = $request->validate($rules);

        DB::transaction(function () use ($model, $data) {
            // Nama mahasiswa/dosen disimpan di tabel users
            if (array_key_exists('name', $data)) {
                $model->user->update(['name' => $data['name']]);
                unset($data['name']);
            }
            $model->update($data);
        });

        return redirect()->route('staff.master.index', ['tab' => $tipe])->with('success', 'Data berhasil diperbarui.');
    }

    private function cari(string $tipe, int $id): Model
    {
        abort_unless(array_key_exists($tipe, self::TIPE), 404);

        return self::TIPE[$tipe]::with('user')->findOrFail($id);
    }
}
