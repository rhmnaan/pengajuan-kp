<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\PeriodeKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KuotaInternalController extends Controller
{
    public function index(): View
    {
        $dosen = DB::table('dosen')->where('user_id', Auth::id())->first();

        $kuotaList = collect();
        if ($dosen) {$kuotaList = DB::table('kuota_kp as k')
                ->leftJoin('periode_kp as p', 'p.id', '=', 'k.periode_id')
                ->where('k.dosen_id', $dosen->id)
                ->where('k.jenis', 'internal')
                ->select([
                    'k.*',
                    'p.nama as nama_periode',
                    'p.status as status_periode',
                ])
                ->orderByDesc('k.created_at')
                ->get();
        }

        $periodes = DB::table('periode_kp')
            ->orderByDesc('tanggal_buka')
            ->get();

        // Input kuota hanya dibuka selama masa periode KP
        $periode = PeriodeKp::berjalan();
        $berikutnya = PeriodeKp::berikutnya();

        return view('dosen.kuota.index', compact('dosen', 'kuotaList', 'periodes', 'periode', 'berikutnya'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dosen = DB::table('dosen')->where('user_id', Auth::id())->firstOrFail();
        if (! $periode = PeriodeKp::berjalan()) {
            return back()->with('error', 'Di luar masa periode KP. Kuota hanya bisa diinput saat periode dibuka Koordinator KP.');
        }

        $validated =$request->validate([
            'judul'           => ['required', 'string', 'max:255'],
            'deskripsi'       => ['nullable', 'string'],
            'skill_dibutuhkan'=> ['nullable', 'string'],
            'jumlah_kuota'    => ['required', 'integer', 'min:1', 'max:65535'],
            'wajib_proposal'  => ['required', 'boolean'],
            'mode'            => ['required', 'in:luring,daring,hybrid'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['required', 'in:draft,dipublikasikan,ditutup'],
        ]);

        DB::table('kuota_kp')->insert([
            'periode_id'       => $periode->id,
            'jenis'            => 'internal',
            'instansi_id'      => null,
            'dosen_id'         => $dosen->id,
            'judul'            => $validated['judul'],
            'deskripsi'        => $validated['deskripsi'] ?? null,
            'skill_dibutuhkan' => $validated['skill_dibutuhkan'] ?? null,
            'jumlah_kuota'     => $validated['jumlah_kuota'],
            'kuota_terisi'     => 0,
            'wajib_proposal'   => (bool) $validated['wajib_proposal'],
            'mode'             => $validated['mode'],
            'tanggal_mulai'    => $validated['tanggal_mulai'],
            'tanggal_selesai'  => $validated['tanggal_selesai'],
            'status'           => $validated['status'],
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return back()->with('success', 'Topik kuota internal berhasil ditambahkan.');
    }

    public function update(Request $request, int$id): RedirectResponse
    {
        $dosen = DB::table('dosen')->where('user_id', Auth::id())->firstOrFail();

        $kuota = DB::table('kuota_kp')
            ->where('id', $id)
            ->where('dosen_id', $dosen->id)
            ->where('jenis', 'internal')
            ->firstOrFail();
        if ((int) $kuota->periode_id !== (int) PeriodeKp::berjalan()?->id) {
            return back()->with('error', 'Kuota ini bukan milik periode yang sedang berjalan, tidak bisa diubah.');
        }

        $validated =$request->validate([
            'judul'           => ['required', 'string', 'max:255'],
            'deskripsi'       => ['nullable', 'string'],
            'skill_dibutuhkan'=> ['nullable', 'string'],
            'jumlah_kuota'    => ['required', 'integer', 'min:' . max(1, (int) $kuota->kuota_terisi), 'max:65535'],
            'wajib_proposal'  => ['required', 'boolean'],
            'mode'            => ['required', 'in:luring,daring,hybrid'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['required', 'in:draft,dipublikasikan,ditutup'],
        ]);

        DB::table('kuota_kp')
            ->where('id', $kuota->id)
            ->update([
                'judul'            => $validated['judul'],
                'deskripsi'        => $validated['deskripsi'] ?? null,
                'skill_dibutuhkan' => $validated['skill_dibutuhkan'] ?? null,
                'jumlah_kuota'     => $validated['jumlah_kuota'],
                'wajib_proposal'   => (bool) $validated['wajib_proposal'],
                'mode'             => $validated['mode'],
                'tanggal_mulai'    => $validated['tanggal_mulai'],
                'tanggal_selesai'  => $validated['tanggal_selesai'],
                'status'           => $validated['status'],
                'updated_at'       => now(),
            ]);

        return back()->with('success', 'Topik kuota internal berhasil diperbarui.');
    }

    public function updateStatus(Request $request, int$id): RedirectResponse
    {
        $dosen = DB::table('dosen')->where('user_id', Auth::id())->firstOrFail();

        $kuota = DB::table('kuota_kp')
            ->where('id', $id)
            ->where('dosen_id', $dosen->id)
            ->where('jenis', 'internal')
            ->firstOrFail();

        $validated =$request->validate([
            'status' => ['required', 'in:draft,dipublikasikan,ditutup'],
        ]);
        // Menutup kuota selalu boleh; membuka/mempublikasikan hanya di masa periode
        if ($validated['status'] !== 'ditutup' && (int) $kuota->periode_id !== (int) PeriodeKp::berjalan()?->id) {
            return back()->with('error', 'Di luar masa periode KP. Kuota hanya bisa diinput saat periode dibuka Koordinator KP.');
        }

        DB::table('kuota_kp')
            ->where('id', $kuota->id)
            ->update([
                'status'     => $validated['status'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Status kuota berhasil diubah menjadi "' . $validated['status'] . '".');
    }
}