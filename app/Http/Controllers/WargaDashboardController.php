<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class WargaDashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->role === User::ROLE_MASYARAKAT, 403);

        $masyarakat = $user->masyarakat()->with(['saldo'])->firstOrFail();
        $setoranTerbaru = $masyarakat->setoran()
            ->with(['bankSampah', 'detailSampah.jenisSampah'])
            ->orderByDesc('tanggal_setoran')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('warga.beranda', [
            'masyarakat' => $masyarakat,
            'saldo' => $masyarakat->saldo,
            'jumlahSetoran' => $masyarakat->setoran()->count(),
            'setoranTerbaru' => $setoranTerbaru,
        ]);
    }
}
