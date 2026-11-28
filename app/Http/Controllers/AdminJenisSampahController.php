<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminJenisSampahController extends Controller
{
    public function index(Request $request): View
    {
        $daftarJenis = JenisSampah::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->paginate(20)
            ->withQueryString();

        return view('warga.estimasi', ['daftarJenis' => $daftarJenis]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_sampah' => ['required', 'string', 'max:100', 'unique:jenis_sampah,nama_sampah'],
            'kategori' => ['required', 'string', 'max:50'],
            'harga_per_kg' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:20'],
            'status' => ['required', Rule::in([JenisSampah::STATUS_AKTIF, JenisSampah::STATUS_NONAKTIF])],
        ]);

        JenisSampah::query()->create($data);

        return back()->with('status', 'Jenis sampah berhasil ditambahkan.');
    }

    public function show(JenisSampah $jenisSampah): View
    {
        return view('warga.estimasi', ['jenisSampah' => $jenisSampah]);
    }

    public function update(Request $request, JenisSampah $jenisSampah): RedirectResponse
    {
        $data = $request->validate([
            'nama_sampah' => ['required', 'string', 'max:100', Rule::unique('jenis_sampah', 'nama_sampah')->ignore($jenisSampah)],
            'kategori' => ['required', 'string', 'max:50'],
            'harga_per_kg' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:20'],
            'status' => ['required', Rule::in([JenisSampah::STATUS_AKTIF, JenisSampah::STATUS_NONAKTIF])],
        ]);

        $jenisSampah->update($data);

        return back()->with('status', 'Jenis sampah berhasil diperbarui.');
    }

    public function destroy(JenisSampah $jenisSampah): RedirectResponse
    {
        if ($jenisSampah->detailSetoran()->exists()) {
            return back()->withErrors(['jenis_sampah' => 'Jenis sampah tidak dapat dihapus karena memiliki rincian setoran.']);
        }

        $jenisSampah->delete();

        return back()->with('status', 'Jenis sampah berhasil dihapus.');
    }
}
