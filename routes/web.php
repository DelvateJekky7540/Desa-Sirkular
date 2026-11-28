<?php

use App\Http\Controllers\AdminBankSampahController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminJenisSampahController;
use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AdminMasyarakatController;
use App\Http\Controllers\AdminPetaController;
use App\Http\Controllers\AdminSetoranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankPenerimaanController;
use App\Http\Controllers\BankPenimbanganController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MitraKatalogController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\WargaDashboardController;
use App\Http\Controllers\WargaEstimasiController;
use App\Http\Controllers\WargaRiwayatController;
use App\Http\Controllers\WargaSaldoController;
use App\Http\Controllers\WargaSetoranController;
use App\Models\BankSampah;
use App\Models\JenisSampah;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/tracking', [TrackingController::class, 'form'])->name('tracking.form');
Route::get('/tracking/{kode_setoran}', [TrackingController::class, 'show'])
    ->where('kode_setoran', '[A-Za-z0-9\-]+')
    ->name('tracking.show');

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/register', [AuthController::class, 'register'])->name('register')->middleware('throttle:10,1');
Route::post('/login/demo/{peran}', [AuthController::class, 'demo'])
    ->where('peran', 'admin|bank|warga|mitra')
    ->name('login.demo')
    ->middleware('throttle:5,1');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/peta', [AdminPetaController::class, 'index'])->name('peta');
        Route::resource('masyarakat', AdminMasyarakatController::class)->except(['create', 'edit']);
        Route::post('/masyarakat/{masyarakat}/reset-password', [AdminMasyarakatController::class, 'resetPassword'])->name('masyarakat.reset-password');
        Route::resource('bank-sampah', AdminBankSampahController::class)
            ->parameters(['bank-sampah' => 'bankSampah'])
            ->except(['create', 'edit']);
        Route::resource('jenis-sampah', AdminJenisSampahController::class)
            ->parameters(['jenis-sampah' => 'jenisSampah'])
            ->except(['create', 'edit']);
        Route::get('/setoran', [AdminSetoranController::class, 'index'])->name('setoran.index');
        Route::get('/setoran/{setoran}', [AdminSetoranController::class, 'show'])->name('setoran.show');
        Route::post('/setoran/{setoran}/konfirmasi', [AdminSetoranController::class, 'konfirmasi'])->name('setoran.konfirmasi');
        Route::post('/setoran/{setoran}/batal', [AdminSetoranController::class, 'batal'])->name('setoran.batal');
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/export', [AdminLaporanController::class, 'export'])->name('laporan.export');
    });

Route::middleware(['auth', 'role:bank,petugas'])
    ->prefix('bank')
    ->name('bank.')
    ->group(function () {
        Route::get('/penerimaan', [BankPenerimaanController::class, 'index'])->name('penerimaan');
        Route::post('/penerimaan', [BankPenerimaanController::class, 'store'])->name('penerimaan.store');
        Route::get('/penimbangan', [BankPenimbanganController::class, 'index'])->name('penimbangan');
        Route::post('/penimbangan/{setoran}', [BankPenimbanganController::class, 'store'])->name('penimbangan.store');
    });

Route::redirect('/warga', '/warga/beranda');

Route::middleware(['auth', 'role:masyarakat'])
    ->prefix('warga')
    ->name('warga.')
    ->group(function () {
        Route::get('/estimasi', [WargaEstimasiController::class, 'index'])->name('estimasi');
        Route::get('/beranda', [WargaDashboardController::class, 'index'])->name('beranda');
        Route::get('/setor', [WargaSetoranController::class, 'index'])->name('setor');
        Route::post('/setor', [WargaSetoranController::class, 'store'])->name('setor.store');
        Route::get('/riwayat', [WargaRiwayatController::class, 'index'])->name('riwayat');
        Route::get('/riwayat/{setoran}', [WargaRiwayatController::class, 'show'])->name('riwayat.show');
        Route::get('/saldo', [WargaSaldoController::class, 'index'])->name('saldo');
        Route::view('/edukasi', 'warga.edukasi')->name('edukasi');
    });

Route::middleware(['auth', 'role:mitra'])
    ->prefix('mitra')
    ->name('mitra.')
    ->group(function () {
        Route::get('/katalog', [MitraKatalogController::class, 'index'])->name('katalog');
        Route::get('/penawaran', function () {
            return view('mitra.penawaran', [
                'jenisTerpilih' => JenisSampah::query()->find((int) request('jenis')),
                'bankTerpilih' => BankSampah::query()->find((int) request('bank')),
            ]);
        })->name('penawaran');
    });
