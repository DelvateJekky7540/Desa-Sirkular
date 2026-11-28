<?php

namespace App\Http\Controllers;

use App\Models\Saldo;
use App\Models\Setoran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response as ResponseFacade;
use Illuminate\View\View;

class AdminLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $tanggalDari = $request->date('tanggal_dari');
        $tanggalSampai = $request->date('tanggal_sampai');

        $setoranQuery = Setoran::query()
            ->when($tanggalDari, fn ($query) => $query->whereDate('tanggal_setoran', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($query) => $query->whereDate('tanggal_setoran', '<=', $tanggalSampai));

        $laporan = [
            'total_setoran' => (clone $setoranQuery)->count(),
            'total_berat' => (float) (clone $setoranQuery)->sum('total_berat'),
            'total_nilai' => (float) (clone $setoranQuery)->sum('total_nilai'),
            'per_bank' => (clone $setoranQuery)->selectRaw('bank_sampah_id, COUNT(*) as jumlah, SUM(total_berat) as berat, SUM(total_nilai) as nilai')
                ->groupBy('bank_sampah_id')
                ->with('bankSampah')
                ->get(),
            'per_jenis' => Setoran::query()
                ->join('detail_setoran', 'detail_setoran.setoran_id', '=', 'setoran.id')
                ->when($tanggalDari, fn ($query) => $query->whereDate('setoran.tanggal_setoran', '>=', $tanggalDari))
                ->when($tanggalSampai, fn ($query) => $query->whereDate('setoran.tanggal_setoran', '<=', $tanggalSampai))
                ->selectRaw('detail_setoran.jenis_sampah_id, SUM(detail_setoran.berat) as berat, SUM(detail_setoran.subtotal) as nilai')
                ->groupBy('detail_setoran.jenis_sampah_id')
                ->get(),
            'saldo_masyarakat' => Saldo::query()->with('masyarakat.user')->orderByDesc('jumlah_saldo')->limit(100)->get(),
        ];

        return view('admin.dashboard', ['laporan' => $laporan]);
    }

    public function export(Request $request)
    {
        $data = Setoran::query()
            ->with(['masyarakat.user', 'bankSampah', 'detailSampah.jenisSampah'])
            ->when($request->filled('tanggal_dari'), fn ($query) => $query->whereDate('tanggal_setoran', '>=', $request->date('tanggal_dari')))
            ->when($request->filled('tanggal_sampai'), fn ($query) => $query->whereDate('tanggal_setoran', '<=', $request->date('tanggal_sampai')))
            ->orderByDesc('tanggal_setoran')
            ->get();

        $lines = [[
            'Kode Setoran', 'Tanggal', 'Masyarakat', 'Bank Sampah', 'Status', 'Berat', 'Nilai',
        ]];

        foreach ($data as $setoran) {
            $lines[] = [
                $setoran->kode_setoran,
                $setoran->tanggal_setoran->toDateString(),
                $setoran->masyarakat?->user?->nama,
                $setoran->bankSampah?->nama_bank,
                $setoran->status,
                $setoran->total_berat,
                $setoran->total_nilai,
            ];
        }

        $stream = fopen('php://temp', 'r+');
        foreach ($lines as $line) {
            fputcsv($stream, $line);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return ResponseFacade::make($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-setoran.csv"',
        ]);
    }
}
