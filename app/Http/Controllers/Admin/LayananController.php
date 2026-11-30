<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLayananRequest;
use App\Http\Requests\UpdateLayananRequest;
use App\Models\Layanan;
use RuntimeException;
use Illuminate\Support\Facades\Storage;

class LayananController extends Controller
{
    /**
     * Menampilkan daftar layanan (kelola layanan).
     */
    public function index()
    {
        $layanans = Layanan::orderBy('id_layanan')->get();

        return view('admin.layanan.index', compact('layanans'));
    }

    /**
     * Form tambah layanan.
     */
    public function create()
    {
        return view('admin.layanan.create');
    }

    /**
     * Menyimpan layanan baru.
     */
    public function store(StoreLayananRequest $request)
    {
        $data = $request->validated();
        $data['gambar'] = null;

        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar')->store('layanan', 'public');

            if ($gambar === false) {
                throw new RuntimeException('Foto layanan gagal disimpan.');
            }

            $data['gambar'] = $gambar;
        }

        Layanan::create($data);

        return redirect()
            ->route('admin.layanan.index')
            ->with('status', 'Layanan baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail layanan.
     */
    public function show(Layanan $layanan)
    {
        return view('admin.layanan.show', compact('layanan'));
    }

    /**
     * Form ubah layanan.
     */
    public function edit(Layanan $layanan)
    {
        return view('admin.layanan.edit', compact('layanan'));
    }

    /**
     * Menyimpan perubahan layanan.
     */
    public function update(UpdateLayananRequest $request, Layanan $layanan)
    {
        $data = $request->validated();
        $gambarLama = $layanan->gambar;

        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar')->store('layanan', 'public');

            if ($gambar === false) {
                throw new RuntimeException('Foto layanan gagal disimpan.');
            }

            $data['gambar'] = $gambar;
        }

        $layanan->update($data);

        if ($request->hasFile('gambar') && $gambarLama) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()
            ->route('admin.layanan.index')
            ->with('status', 'Data layanan berhasil diperbarui.');
    }

    /**
     * Menghapus layanan.
     */
    public function destroy(Layanan $layanan)
    {
        $gambar = $layanan->gambar;
        $layanan->delete();

        if ($gambar) {
            Storage::disk('public')->delete($gambar);
        }

        return redirect()
            ->route('admin.layanan.index')
            ->with('status', 'Layanan berhasil dihapus.');
    }
}
