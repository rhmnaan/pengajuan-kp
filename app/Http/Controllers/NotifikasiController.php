<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Daftar notifikasi milik pengguna yang sedang login (semua role). */
class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'belum' ? 'belum' : 'semua';

        $notifikasi = ($filter === 'belum' ? $user->unreadNotifications() : $user->notifications())
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('notifikasi.index', [
            'notifikasi' => $notifikasi,
            'filter' => $filter,
            'belumDibaca' => $user->unreadNotifications()->count(),
            'total' => $user->notifications()->count(),
        ]);
    }

    public function baca(Request $request, string $id): RedirectResponse
    {
        // Hanya notifikasi milik sendiri; milik orang lain → 404
        $notif = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notif->markAsRead();

        $url = $notif->data['url'] ?? null;

        return $url ? redirect($url) : back();
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
