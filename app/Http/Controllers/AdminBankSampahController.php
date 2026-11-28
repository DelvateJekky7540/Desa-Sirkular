<?php

namespace App\Http\Controllers;

use App\Models\BankSampah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminBankSampahController extends Controller
{
    public function index(Request $request): View
    {
        $daftarBank = BankSampah::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('nama_bank')
            ->paginate(20)
            ->withQueryString();

        return view('admin.peta', ['daftarBank' => $daftarBank]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_bank' => ['required', 'string', 'max:30', 'unique:bank_sampah,kode_bank'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'penanggung_jawab' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'alamat' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'jam_operasional' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in([BankSampah::STATUS_AKTIF, BankSampah::STATUS_NONAKTIF])],
        ]);

        BankSampah::query()->create($data);

        return back()->with('status', 'Bank sampah berhasil ditambahkan.');
    }

    public function show(BankSampah $bankSampah): View
    {
        return view('admin.peta', ['bank' => $bankSampah]);
    }

    public function update(Request $request, BankSampah $bankSampah): RedirectResponse
    {
        $data = $request->validate([
            'kode_bank' => ['required', 'string', 'max:30', Rule::unique('bank_sampah', 'kode_bank')->ignore($bankSampah)],
            'nama_bank' => ['required', 'string', 'max:100'],
            'penanggung_jawab' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'alamat' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'jam_operasional' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in([BankSampah::STATUS_AKTIF, BankSampah::STATUS_NONAKTIF])],
        ]);

        $bankSampah->update($data);

        return back()->with('status', 'Bank sampah berhasil diperbarui.');
    }

    public function destroy(BankSampah $bankSampah): RedirectResponse
    {
        if ($bankSampah->setoran()->exists()) {
            return back()->withErrors(['bank_sampah' => 'Bank sampah tidak dapat dihapus karena memiliki setoran.']);
        }

        $bankSampah->delete();

        return back()->with('status', 'Bank sampah berhasil dihapus.');
    }
}
