<?php

namespace App\Http\Controllers;

use App\Models\Setoran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSetoranController extends Controller
{
    public function index(Request $request): View
    {
        $daftarSetoran = Setoran::query()
            ->with(['masyarakat.user', 'bankSampah', 'detailSampah.jenisSampah'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('masyarakat_id'), fn ($query) => $query->where('masyarakat_id', $request->integer('masyarakat_id')))
            ->when($request->filled('bank_sampah_id'), fn ($query) => $query->where('bank_sampah_id', $request->integer('bank_sampah_id')))
            ->when($request->filled('tanggal_dari'), fn ($query) => $query->whereDate('tanggal_setoran', '>=', $request->date('tanggal_dari')))
            ->when($request->filled('tanggal_sampai'), fn ($query) => $query->whereDate('tanggal_setoran', '<=', $request->date('tanggal_sampai')))
            ->orderByDesc('tanggal_setoran')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.dashboard', ['daftarSetoran' => $daftarSetoran]);
    }

    public function show(Setoran $setoran): View
    {
        $setoran->load(['masyarakat.user', 'bankSampah', 'petugas', 'detailSampah.jenisSampah', 'mutasiSaldo']);

        return view('admin.dashboard', ['setoran' => $setoran]);
    }

    public function konfirmasi(Setoran $setoran): RedirectResponse
    {
        if (! $setoran->konfirmasi()) {
            throw ValidationException::withMessages([
                'setoran' => 'Setoran hanya dapat dikonfirmasi setelah ditimbang dan belum dikonfirmasi atau dibatalkan.',
            ]);
        }

        return back()->with('status', 'Setoran berhasil dikonfirmasi dan saldo telah diperbarui.');
    }

    public function batal(Setoran $setoran): RedirectResponse
    {
        DB::transaction(function () use ($setoran) {
            $setoranTerkunci = Setoran::query()->whereKey($setoran->id)->lockForUpdate()->firstOrFail();

            if (in_array($setoranTerkunci->status, [Setoran::STATUS_DIKONFIRMASI, Setoran::STATUS_DIBATALKAN], true)) {
                throw ValidationException::withMessages([
                    'setoran' => 'Setoran yang sudah dikonfirmasi atau dibatalkan tidak dapat dibatalkan lagi.',
                ]);
            }

            $setoranTerkunci->update(['status' => Setoran::STATUS_DIBATALKAN]);
        });

        return back()->with('status', 'Setoran berhasil dibatalkan.');
    }
}
