@extends('layouts.app')

@section('title', 'Form Pembayaran')

@section('content')
    <section class="section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.pesanan.index') }}">Pesanan Saya</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}">#{{ $pesanan->id_pesanan }}</a>
                <span aria-hidden="true">/</span>
                <span class="breadcrumb__current">Pembayaran</span>
            </nav>

            <div class="payment-page__heading">
                <h1>FORM PEMBAYARAN</h1>
                <p>Silakan pilih metode dan lakukan pembayaran.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert--danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="panel payment-page__summary" aria-labelledby="payment-summary-title">
                <h2 id="payment-summary-title">Rincian Transaksi</h2>
                <dl>
                    <div>
                        <dt>ID Pesanan:</dt>
                        <dd>PSN-{{ $pesanan->tgl_pesanan?->format('Y') ?? now()->format('Y') }}-{{ str_pad($pesanan->id_pesanan, 3, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                    <div>
                        <dt>Tanggal Transaksi:</dt>
                        <dd>{{ $pesanan->tgl_pesanan?->format('Y/m/d') }}</dd>
                    </div>
                    <div class="payment-page__amount">
                        <dt>Total Bayar:</dt>
                        <dd>{{ $pesanan->total_rupiah }}</dd>
                    </div>
                </dl>
            </section>

            <fieldset class="panel payment-page__methods">
                <legend>Metode Pembayaran</legend>
                <p>Pilih pembayaran online melalui Midtrans atau bayar tunai setelah sepatu selesai dan dikembalikan.</p>
                <label class="payment-method">
                    <input type="radio" name="payment_method" value="bca_va"
                           @checked($metodeMidtransAktif === 'BCA Virtual Account' || ! $metodeMidtransAktif)>
                    <span>BCA Virtual Account</span>
                </label>
                <label class="payment-method">
                    <input type="radio" name="payment_method" value="qris"
                           @checked($metodeMidtransAktif === 'QRIS')>
                    <span>QRIS</span>
                </label>
                @unless ($metodeMidtransAktif)
                    <label class="payment-method">
                        <input type="radio" name="payment_method" value="cod">
                        <span>Bayar di Tempat </span>
                    </label>
                @endunless
                <p id="midtrans-status" class="form-hint" role="status" aria-live="polite"></p>
                <div class="form-actions">
                    <button type="button" id="midtrans-pay" class="btn btn--primary">
                        {{ $metodeMidtransAktif ? 'Lanjutkan Pembayaran' : 'Bayar Sekarang' }}
                    </button>
                    <button type="button" id="cod-pay" class="btn btn--primary"
                            style="display: none;" hidden>
                        Pesan dengan Bayar di Tempat
                    </button>
                    <button type="button" id="midtrans-retry" class="btn btn--ghost"
                            style="display: none;" hidden>
                        Coba Lagi
                    </button>
                    <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}"
                       class="btn btn--ghost">Kembali</a>
                </div>
            </fieldset>

            @if ($midtransClientKey)
                <script src="{{ $midtransSnapUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
            @endif
            <script>
                (() => {
                    const midtransEnabled = @json((bool) $midtransClientKey);
                    const hasPendingMidtrans = @json((bool) $metodeMidtransAktif);
                    const paymentUrl = @json($midtransTransactionUrl);
                    const confirmPaymentUrl = @json(route('customer.pembayaran.midtrans.confirm', $pesanan->id_pesanan));
                    const cashOnDeliveryUrl = @json($cashOnDeliveryUrl);
                    const orderUrl = @json($pesananUrl);
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                    const statusElement = document.getElementById('midtrans-status');
                    const payButton = document.getElementById('midtrans-pay');
                    const codButton = document.getElementById('cod-pay');
                    const retryButton = document.getElementById('midtrans-retry');
                    const methodInputs = document.querySelectorAll('input[name="payment_method"]');

                    function setButtonVisibility(button, visible) {
                        button.hidden = !visible;
                        button.style.display = visible ? '' : 'none';
                    }

                    function selectedMethod() {
                        return document.querySelector('input[name="payment_method"]:checked').value;
                    }

                    function updateMethodButtons() {
                        const isCod = selectedMethod() === 'cod';

                        setButtonVisibility(payButton, !isCod);
                        setButtonVisibility(codButton, isCod);
                        payButton.disabled = !isCod && !midtransEnabled;

                        if (!isCod && !midtransEnabled) {
                            statusElement.textContent = 'Pembayaran online belum dikonfigurasi. Silakan hubungi administrator.';
                        } else {
                            statusElement.textContent = isCod
                                ? 'Pembayaran tunai dilakukan saat sepatu selesai dan dikembalikan.'
                                : (hasPendingMidtrans
                                    ? 'Transaksi belum dibayar. Klik Lanjutkan Pembayaran untuk membuka kembali Snap.'
                                    : '');
                        }
                    }

                    function openSnap(token, method, orderId) {
                        if (!window.snap) {
                            statusElement.textContent = 'Layanan pembayaran belum termuat. Periksa koneksi internet lalu coba lagi.';
                            retryButton.textContent = 'Muat Ulang Pembayaran';
                            setButtonVisibility(retryButton, true);
                            retryButton.onclick = () => window.location.reload();
                            return;
                        }

                        setButtonVisibility(retryButton, false);
                        window.snap.pay(token, {
                            uiMode: method === 'qris' ? 'qr' : 'auto',
                            onSuccess: async () => {
                                statusElement.textContent = 'Pembayaran berhasil di Midtrans. Memverifikasi status pesanan...';

                                try {
                                    const response = await fetch(confirmPaymentUrl, {
                                        method: 'POST',
                                        headers: {
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken,
                                        },
                                        body: JSON.stringify({ order_id: orderId }),
                                    });
                                    const result = await response.json();

                                    if (!response.ok || result.payment_status !== 'terverifikasi') {
                                        throw new Error(result.message || 'Status pembayaran masih menunggu konfirmasi Midtrans.');
                                    }

                                    statusElement.textContent = 'Pembayaran terverifikasi. Mengarahkan ke detail pesanan...';
                                } catch (error) {
                                    statusElement.textContent = `${error.message || 'Konfirmasi pembayaran belum diterima.'} Jangan membayar ulang; status akan diperbarui setelah notifikasi Midtrans diterima.`;
                                    await new Promise((resolve) => setTimeout(resolve, 2500));
                                }

                                window.location.href = orderUrl;
                            },
                            onPending: () => {
                                alert('Pembayaran tertunda. Status akan diperbarui setelah konfirmasi Midtrans.');
                                window.location.href = orderUrl;
                            },
                            onError: () => {
                                alert('Pembayaran gagal. Anda dapat mencoba kembali.');
                                statusElement.textContent = 'Pembayaran gagal. Silakan coba kembali.';
                                retryButton.textContent = 'Coba Lagi';
                                setButtonVisibility(retryButton, true);
                                retryButton.onclick = () => startPayment(method);
                            },
                            onClose: () => {
                                statusElement.textContent = 'Popup ditutup sebelum pembayaran selesai.';
                                retryButton.textContent = 'Lanjutkan Pembayaran';
                                setButtonVisibility(retryButton, true);
                                retryButton.onclick = () => openSnap(token, method, orderId);
                            },
                        });
                    }

                    async function startPayment(method) {
                        payButton.disabled = true;
                        methodInputs.forEach((input) => {
                            input.disabled = true;
                        });
                        setButtonVisibility(retryButton, false);
                        statusElement.textContent = 'Menyiapkan pembayaran...';

                        try {
                            const response = await fetch(paymentUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({ payment_method: method }),
                            });
                            const result = await response.json();

                            if (!response.ok) {
                                throw new Error(result.message || 'Pembayaran tidak dapat disiapkan.');
                            }

                            statusElement.textContent = '';
                            openSnap(result.snap_token, method, result.order_id);
                        } catch (error) {
                            statusElement.textContent = error.message || 'Terjadi kesalahan saat menyiapkan pembayaran.';
                            alert(statusElement.textContent);
                        } finally {
                            payButton.disabled = !midtransEnabled;
                            methodInputs.forEach((input) => {
                                input.disabled = false;
                            });
                        }
                    }

                    async function submitCashOnDelivery() {
                        codButton.disabled = true;
                        methodInputs.forEach((input) => {
                            input.disabled = true;
                        });
                        statusElement.textContent = 'Mencatat metode Bayar di Tempat...';

                        try {
                            const response = await fetch(cashOnDeliveryUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                            });

                            const result = await response.json();

                            if (!response.ok) {
                                throw new Error(result.message || 'Pesanan tidak dapat menggunakan Bayar di Tempat.');
                            }

                            window.location.href = result.redirect_url || orderUrl;
                        } catch (error) {
                            statusElement.textContent = error.message || 'Gagal mencatat Bayar di Tempat.';
                            alert(statusElement.textContent);
                        } finally {
                            codButton.disabled = false;
                            methodInputs.forEach((input) => {
                                input.disabled = false;
                            });
                        }
                    }

                    methodInputs.forEach((input) => {
                        input.addEventListener('change', updateMethodButtons);
                    });
                    payButton.addEventListener('click', () => startPayment(selectedMethod()));
                    codButton.addEventListener('click', submitCashOnDelivery);
                    updateMethodButtons();
                })();
            </script>

        </div>
    </section>
@endsection
