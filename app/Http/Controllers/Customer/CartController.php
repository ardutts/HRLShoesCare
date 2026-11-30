<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Menampilkan isi keranjang (untuk AJAX/partial).
     */
    public function index(Request $request)
    {
        $cart = $this->getCart($request);
        $items = $this->getCartItems($cart);

        return response()->json([
            'items' => $items,
            'total' => $this->calculateTotal($items),
            'count' => array_sum(array_column($items, 'jumlah')),
        ]);
    }

    /**
     * Menambah layanan ke keranjang.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_layanan' => ['required', 'integer', 'exists:layanan,id_layanan'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $layanan = Layanan::findOrFail($request->id_layanan);

        if ((float) $layanan->harga <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan ini belum dapat dipesan.',
            ], 422);
        }

        $cart = $this->getCart($request);
        $key = $layanan->id_layanan;

        if (isset($cart[$key])) {
            $cart[$key]['jumlah'] = min(99, $cart[$key]['jumlah'] + $request->jumlah);
        } else {
            $cart[$key] = [
                'id_layanan' => $layanan->id_layanan,
                'nama_layanan' => $layanan->nama_layanan,
                'harga' => (float) $layanan->harga,
                'jumlah' => $request->jumlah,
            ];
        }

        $request->session()->put('cart', $cart);

        $items = $this->getCartItems($cart);

        return response()->json([
            'success' => true,
            'message' => 'Ditambahkan ke keranjang.',
            'items' => $items,
            'total' => $this->calculateTotal($items),
            'count' => array_sum(array_column($items, 'jumlah')),
        ]);
    }

    /**
     * Memperbarui jumlah item di keranjang.
     */
    public function update(Request $request, $idLayanan)
    {
        $request->validate([
            'jumlah' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart = $this->getCart($request);
        $key = (int) $idLayanan;

        if (!isset($cart[$key])) {
            return response()->json(['success' => false, 'message' => 'Item tidak ditemukan.'], 404);
        }

        if ($request->jumlah === 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['jumlah'] = $request->jumlah;
        }

        $request->session()->put('cart', $cart);
        $items = $this->getCartItems($cart);

        return response()->json([
            'success' => true,
            'items' => $items,
            'total' => $this->calculateTotal($items),
            'count' => array_sum(array_column($items, 'jumlah')),
        ]);
    }

    /**
     * Menghapus item dari keranjang.
     */
    public function destroy(Request $request, $idLayanan)
    {
        $cart = $this->getCart($request);
        $key = (int) $idLayanan;

        unset($cart[$key]);
        $request->session()->put('cart', $cart);
        $items = $this->getCartItems($cart);

        return response()->json([
            'success' => true,
            'items' => $items,
            'total' => $this->calculateTotal($items),
            'count' => array_sum(array_column($items, 'jumlah')),
        ]);
    }

    /**
     * Mengosongkan keranjang.
     */
    public function clear(Request $request)
    {
        $request->session()->forget('cart');
        return response()->json(['success' => true, 'items' => [], 'total' => 0, 'count' => 0]);
    }

    /**
     * Mengambil keranjang dari session.
     */
    private function getCart(Request $request): array
    {
        return $request->session()->get('cart', []);
    }
    
    private function getCartItems(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $layananIds = array_keys($cart);
        $layanans = Layanan::whereIn('id_layanan', $layananIds)
            ->get()
            ->keyBy('id_layanan');

        $items = [];
        foreach ($cart as $key => $item) {
            $layanan = $layanans->get($key);
            if (! $layanan || (float) $layanan->harga <= 0) {
                continue;
            }
            $items[] = [
                'id_layanan' => $layanan->id_layanan,
                'nama_layanan' => $layanan->nama_layanan,
                'harga' => (float) $layanan->harga,
                'jumlah' => $item['jumlah'],
                'subtotal' => (float) $layanan->harga * $item['jumlah'],
            ];
        }
        return $items;
    }

    private function calculateTotal(array $items): float
    {
        return array_sum(array_column($items, 'subtotal'));
    }
}