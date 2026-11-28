<?php

namespace App\Http\Controllers;

use App\Models\Setoran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WargaRiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->role === User::ROLE_MASYARAKAT, 403);

        $masyarakat = $user->masyarakat()->firstOrFail();
        $daftarSetoran = $masyarakat->setoran()
            ->with(['bankSampah', 'detailSampah.jenisSampah'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('tanggal_dari'), fn ($query) => $query->whereDate('tanggal_setoran', '>=', $request->date('tanggal_dari')))
            ->when($request->filled('tanggal_sampai'), fn ($query) => $query->whereDate('tanggal_setoran', '<=', $request->date('tanggal_sampai')))
            ->orderByDesc('tanggal_setoran')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('warga.riwayat', ['daftarSetoran' => $daftarSetoran]);
    }

    public function show(Setoran $setoran): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->role === User::ROLE_MASYARAKAT, 403);

        abort_unless($setoran->masyarakat_id === $user->masyarakat?->id, 404);
        $setoran->load(['bankSampah', 'detailSampah.jenisSampah', 'mutasiSaldo']);

        return view('warga.riwayat', ['setoran' => $setoran]);
    }
}
