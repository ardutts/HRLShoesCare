<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\Voucher;

class VoucherController extends Controller
{
    /**
     * Daftar voucher promo.
     */
    public function index()
    {
        $vouchers = Voucher::orderByDesc('id_voucher')->get();

        return view('admin.voucher.index', compact('vouchers'));
    }

    /**
     * Form tambah voucher.
     */
    public function create()
    {
        return view('admin.voucher.create');
    }

    /**
     * Menyimpan voucher baru.
     */
    public function store(StoreVoucherRequest $request)
    {
        Voucher::create($this->dataVoucher($request));

        return redirect()
            ->route('admin.voucher.index')
            ->with('status', 'Voucher baru berhasil ditambahkan.');
    }

    /**
     * Detail voucher.
     */
    public function show(Voucher $voucher)
    {
        return view('admin.voucher.show', compact('voucher'));
    }

    /**
     * Form ubah voucher.
     */
    public function edit(Voucher $voucher)
    {
        return view('admin.voucher.edit', compact('voucher'));
    }

    /**
     * Menyimpan perubahan voucher.
     */
    public function update(UpdateVoucherRequest $request, Voucher $voucher)
    {
        $voucher->update($this->dataVoucher($request));

        return redirect()
            ->route('admin.voucher.index')
            ->with('status', 'Data voucher berhasil diperbarui.');
    }

    /**
     * Menghapus voucher.
     */
    public function destroy(Voucher $voucher)
    {
       if ($voucher->pesanan()->exists()) {
            return redirect()
                ->route('admin.voucher.index')
                ->with('error', 'Voucher tidak dapat dihapus karena sudah digunakan pada pesanan.');
        }

        $voucher->delete();

        return redirect()
            ->route('admin.voucher.index')
            ->with('status', 'Voucher berhasil dihapus.');
    }

    /**
     * Menyusun data voucher dari request (min_transaksi opsional).
     *
     * @return array<string, mixed>
     */
    private function dataVoucher($request): array
    {
        return [
            'kode_promo' => $request->input('kode_promo'),
            'tipe_diskon' => $request->input('tipe_diskon'),
            'nilai_diskon' => (int) $request->input('nilai_diskon'),
            'min_transaksi' => (int) $request->input('min_transaksi', 0),
            'tgl_mulai' => $request->input('tgl_mulai'),
            'tgl_berakhir' => $request->input('tgl_berakhir'),
        ];
    }
}
