<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class WargaSaldoController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->role === User::ROLE_MASYARAKAT, 403);

        $masyarakat = $user->masyarakat()->with(['saldo.mutasiSaldo.setoran'])->firstOrFail();

        return view('warga.beranda', [
            'saldo' => $masyarakat->saldo,
            'mutasiSaldo' => $masyarakat->saldo?->mutasiSaldo()
                ->with('setoran')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }
}
