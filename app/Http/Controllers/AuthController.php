<?php

namespace App\Http\Controllers;

use App\Models\Masyarakat;
use App\Models\Saldo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(Request $request): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email belum diisi. Isi email akunmu dulu.',
            'email.email' => 'Format email belum benar. Contoh yang benar: nama@desa.id.',
            'password.required' => 'Kata sandi belum diisi. Isi dulu sebelum masuk.',
        ]);

        if (! Auth::attempt($data)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi belum cocok. Periksa lagi isianmu.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->tujuanDashboard($request->user()));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ]);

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
                'kode_nasabah' => $this->kodeNasabahBaru(),
            ]);

            Saldo::query()->create([
                'masyarakat_id' => $masyarakat->id,
                'jumlah_saldo' => 0,
            ]);
        });

        return redirect()->route('login')->with('status', 'Pendaftaran berhasil. Silakan masuk.');
    }

    public function demo(Request $request, string $peran): RedirectResponse
    {
        abort_if(app()->environment('production'), 404);

        $role = match ($peran) {
            'admin' => User::ROLE_ADMIN,
            'bank' => User::ROLE_BANK,
            'warga' => User::ROLE_MASYARAKAT,
            'mitra' => User::ROLE_MITRA,
            default => null,
        };
        abort_unless($role !== null, 404);

        $user = User::query()->where('role', $role)->orderBy('id')->first();
        if ($user === null) {
            return back()->withErrors(['demo' => 'Akun demo '.$peran.' belum tersedia pada lingkungan uji.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($this->tujuanDashboard($user));
    }

    private function kodeNasabahBaru(): string
    {
        $urutan = Masyarakat::query()->count() + 1;

        return 'NS-'.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    /**
     * Halaman pertama per pengguna setelah masuk.
     * Petugas ditaruh di antrean penimbangan karena tugas utamanya menimbang setoran.
     */
    private function tujuanDashboard(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_BANK => route('bank.penerimaan'),
            User::ROLE_MASYARAKAT => route('warga.beranda'),
            User::ROLE_MITRA => route('mitra.katalog'),
            User::ROLE_PETUGAS => route('bank.penimbangan'),
            default => route('landing'),
        };
    }
}
