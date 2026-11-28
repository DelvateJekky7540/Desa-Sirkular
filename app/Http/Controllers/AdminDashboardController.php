<?php

namespace App\Http\Controllers;

use App\Models\BankSampah;
use App\Models\JenisSampah;
use App\Models\Masyarakat;
use App\Models\Saldo;
use App\Models\Setoran;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        try {
            $ringkasan = $this->ringkasan();
            $setoranTerbaru = $this->setoranTerbaru();
            $dataError = null;
        } catch (Throwable $exception) {
            report($exception);

            $ringkasan = ['berat' => 0.0, 'beratKonfirmasi' => 0.0, 'nilai' => 0.0];
            $setoranTerbaru = collect();
            $dataError = 'Data laporan gagal dimuat. Coba muat ulang halaman.';
        }

        return view('admin.dashboard', [
            'ringkasan' => $ringkasan,
            'setoranTerbaru' => $setoranTerbaru,
            'dataError' => $dataError,
        ]);
    }

    /**
     * Strip angka kunci di atas laporan: total berat yang tercatat,
     * berat yang sudah dikonfirmasi masuk tabungan, dan nilai ekonomi setoran.
     *
     * @return array{berat: float, beratKonfirmasi: float, nilai: float}
     */
    private function ringkasan(): array
    {
        return [
            'totalMasyarakat' => Masyarakat::query()->count(),
            'totalBank' => BankSampah::query()->count(),
            'totalJenisAktif' => JenisSampah::query()->aktif()->count(),
            'totalSetoran' => Setoran::query()->count(),
            'setoranMenunggu' => Setoran::query()->where('status', Setoran::STATUS_MENUNGGU)->count(),
            'setoranDikonfirmasi' => Setoran::query()->where('status', Setoran::STATUS_DIKONFIRMASI)->count(),
            'berat' => (float) Setoran::query()->sum('total_berat'),
            'beratKonfirmasi' => (float) Setoran::query()->where('status', Setoran::STATUS_DIKONFIRMASI)->sum('total_berat'),
            'nilai' => (float) Setoran::query()->sum('total_nilai'),
            'saldoMasyarakat' => (float) Saldo::query()->sum('jumlah_saldo'),
        ];
    }

    /**
     * Setoran terbaru dari semua bank sampah untuk tabel monitoring.
     * Setoran dibatalkan tidak ikut: ia tidak pernah masuk rantai.
     *
     * @return Collection<int, Setoran>
     */
    private function setoranTerbaru(): Collection
    {
        return Setoran::query()
            ->with(['masyarakat.user', 'bankSampah'])
            ->where('status', '!=', Setoran::STATUS_DIBATALKAN)
            ->orderByDesc('tanggal_setoran')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }
}
