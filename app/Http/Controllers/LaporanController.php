<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Http\Requests\StoreLaporanRequest;
use App\Models\LaporanPemesanan;
use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    // Tampilkan form tambah laporan
    public function create(string $layananSlug)
    {
        $layanan = Layanan::bySlug($layananSlug)->firstOrFail();

        return view('laporan.create', compact('layanan'));
    }

    // Simpan laporan baru ke database
    public function store(StoreLaporanRequest $request)
    {
        $data = $request->validated();
        $data['kode_laporan'] = LaporanPemesanan::generateKode();
        $data['user_id'] = auth()->id();

        LaporanPemesanan::create($data);

        return redirect()
            ->route('layanan.show', Layanan::find($data['layanan_id'])->slug)
            ->with('success', 'Laporan berhasil ditambahkan.');
    }

    // Tampilkan detail laporan
    public function show(LaporanPemesanan $laporan)
    {
        $laporan->load(['layanan', 'user']);

        return view('laporan.show', compact('laporan'));
    }

    // Tampilkan form edit laporan
    public function edit(LaporanPemesanan $laporan)
    {
        $laporan->load('layanan');

        return view('laporan.edit', compact('laporan'));
    }

    // Update laporan ke database
    public function update(StoreLaporanRequest $request, LaporanPemesanan $laporan)
    {
        $laporan->update($request->validated());

        return redirect()
            ->route('laporan.show', $laporan)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    // Hapus laporan dari database
    public function destroy(LaporanPemesanan $laporan)
    {
        $slug = $laporan->layanan->slug;
        $laporan->delete();

        return redirect()
            ->route('layanan.show', $slug)
            ->with('success', 'Laporan berhasil dihapus.');
    }

    // Ekspor Excel per layanan (mengikuti filter yang aktif)
    public function exportExcel(Request $request, string $slug)
    {
        $layanan = Layanan::bySlug($slug)->firstOrFail();

        $validated = $request->validate([
            'periode' => 'nullable|in:bulanan,tahunan',
            'year' => 'nullable|integer|min:2000|max:2100',
            'month' => 'nullable|required_if:periode,bulanan|integer|min:1|max:12',
            'status' => ['nullable', Rule::in(LaporanPemesanan::STATUS_OPTIONS)],
            'search' => 'nullable|string|max:100',
        ]);

        // Default tahunan agar tautan lama (tanpa parameter periode) tetap berfungsi
        $periode = $validated['periode'] ?? 'tahunan';
        $year = (int) ($validated['year'] ?? now()->year);
        $month = $periode === 'bulanan' ? (int) $validated['month'] : null;

        $filters = [
            'search' => $validated['search'] ?? null,
            'status' => $validated['status'] ?? null,
            'year' => $year,
            'month' => $month,
        ];

        $periodeLabel = $periode === 'bulanan'
            ? $this->namaBulan($month).'-'.$year
            : 'Tahun-'.$year;

        $namaFile = 'Laporan-'.$layanan->slug.'-'.$periodeLabel.'.xlsx';

        return Excel::download(new LaporanExport($layanan, $filters), $namaFile);
    }

    // Nama bulan Indonesia untuk penamaan file ekspor
    private function namaBulan(int $bulan): string
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$bulan];
    }
}
