<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasyarakatRequest;
use App\Http\Requests\UpdateMasyarakatRequest;
use App\Models\Masyarakat;
use App\Models\Saldo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminMasyarakatController extends Controller
{
    public function index(Request $request): View
    {
        $daftarMasyarakat = Masyarakat::query()
            ->with(['user', 'saldo'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = trim((string) $request->q);
                $query->where('kode_nasabah', 'like', '%'.$q.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('nama', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%'));
            })
            ->orderBy('kode_nasabah')
            ->paginate(20)
            ->withQueryString();

        return view('admin.dashboard', ['daftarMasyarakat' => $daftarMasyarakat]);
    }

    public function show(Masyarakat $masyarakat): View
    {
        $masyarakat->load(['user', 'saldo.mutasiSaldo.setoran', 'setoran.detailSampah.jenisSampah']);

        return view('admin.dashboard', ['masyarakat' => $masyarakat]);
    }

    public function store(StoreMasyarakatRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'nama' => $data['nama'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_MASYARAKAT,
                'no_hp' => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            $masyarakat = Masyarakat::query()->create([
                'user_id' => $user->id,
                'kode_nasabah' => $data['kode_nasabah'] ?? $this->kodeNasabahBerikutnya(),
            ]);

            Saldo::query()->create([
                'masyarakat_id' => $masyarakat->id,
                'jumlah_saldo' => 0,
            ]);
        });

        return redirect()->route('admin.masyarakat.index')->with('status', 'Akun masyarakat berhasil dibuat.');
    }

    public function update(UpdateMasyarakatRequest $request, Masyarakat $masyarakat): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $masyarakat) {
            $masyarakat->user()->update([
                'nama' => $data['nama'],
                'username' => $data['username'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            $masyarakat->update([
                'kode_nasabah' => $data['kode_nasabah'] ?? $masyarakat->kode_nasabah,
            ]);
        });

        return redirect()->route('admin.masyarakat.index')->with('status', 'Data masyarakat berhasil diperbarui.');
    }

    public function destroy(Masyarakat $masyarakat): RedirectResponse
    {
        if ($masyarakat->setoran()->exists()) {
            return back()->withErrors(['masyarakat' => 'Masyarakat tidak dapat dihapus karena memiliki riwayat setoran.']);
        }

        DB::transaction(function () use ($masyarakat) {
            $userId = $masyarakat->user_id;
            $masyarakat->delete();
            User::query()->whereKey($userId)->delete();
        });

        return redirect()->route('admin.masyarakat.index')->with('status', 'Akun masyarakat berhasil dihapus.');
    }

    public function resetPassword(Request $request, Masyarakat $masyarakat): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $masyarakat->user()->update([
            'password' => Hash::make($request->string('password')->toString()),
        ]);

        return back()->with('status', 'Password masyarakat berhasil direset.');
    }

    private function kodeNasabahBerikutnya(): string
    {
        $urutan = Masyarakat::query()->count() + 1;

        return 'NS-'.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }
}
