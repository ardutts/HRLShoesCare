(function () {
    // --- Logout confirmation ---
    var logoutDialog = document.getElementById('logout-confirmation');

    if (logoutDialog && typeof logoutDialog.showModal === 'function') {
        document.addEventListener('submit', function (event) {
            if (!event.target.matches('[data-logout-form]')) {
                return;
            }

            event.preventDefault();
            logoutDialog.showModal();
        });

        logoutDialog.addEventListener('click', function (event) {
            if (event.target.closest('[data-logout-cancel]')) {
                logoutDialog.close();
            }
        });
    }

    // --- Password toggle ---
    document.addEventListener('click', function (event) {
        var tombol = event.target.closest('[data-toggle-password]');

        if (!tombol) {
            return;
        }

        var field = tombol.closest('.password-field');
        var input = field
            ? field.querySelector('input[type="password"], input[type="text"]')
            : null;

        if (!input) {
            return;
        }

        var tampilkan = input.type === 'password';

        input.type = tampilkan ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', tampilkan ? 'true' : 'false');
        tombol.setAttribute(
            'aria-label',
            tampilkan ? 'Sembunyikan password' : 'Tampilkan password'
        );
    });

    var simulationPanel = document.getElementById('payment-simulation');
    if (simulationPanel) {
        var paymentMethods = document.querySelectorAll('input[name="metode_pembayaran"]');
        var simulationMethod = 'E-Wallet / QRIS (Verifikasi Manual)';

        function updateSimulationPanel() {
            var selectedMethod = document.querySelector('input[name="metode_pembayaran"]:checked');
            simulationPanel.hidden = !selectedMethod || selectedMethod.value !== simulationMethod;
        }

        paymentMethods.forEach(function (method) {
            method.addEventListener('change', updateSimulationPanel);
        });
        updateSimulationPanel();
    }

    // --- Header scroll hide/show ---
    var header = document.querySelector('.site-header');

    if (!header) {
        return;
    }

    var lastScrollY = window.scrollY;
    var ticking = false;
    var headerHeight = header.offsetHeight;
    var hideThreshold = 50;
    var fullyHiddenThreshold = headerHeight + 20;

    function updateHeader() {
        var currentScrollY = window.scrollY;
        var delta = currentScrollY - lastScrollY;

        if (currentScrollY <= hideThreshold) {
            header.classList.remove('site-header--hidden');
            header.style.transform = 'translateY(0)';
        } else if (delta > 0) {
            var progress = Math.min((currentScrollY - hideThreshold) / (fullyHiddenThreshold - hideThreshold), 1);
            header.style.transform = 'translateY(' + (-progress * headerHeight) + 'px)';

            if (progress >= 1) {
                header.classList.add('site-header--hidden');
            }
        } else {
            header.classList.remove('site-header--hidden');
            header.style.transform = 'translateY(0)';
        }

        lastScrollY = currentScrollY;
        ticking = false;
    }

    function onScroll() {
        if (!ticking) {
            window.requestAnimationFrame(updateHeader);
            ticking = true;
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });

    window.addEventListener('resize', function () {
        headerHeight = header.offsetHeight;
    });

    // --- Cart Sidebar ---
    var cartToggle = document.getElementById('cart-toggle');
    var cartSidebar = document.getElementById('cart-sidebar');
    var cartOverlay = document.getElementById('cart-overlay');
    var cartClose = document.getElementById('cart-close');
    var cartBadge = document.getElementById('cart-badge');
    var cartList = document.getElementById('cart-list');
    var cartEmpty = document.getElementById('cart-empty');
    var cartCheckout = document.getElementById('cart-checkout');
    var cartTotal = document.getElementById('cart-total');

    if (!cartToggle || !cartSidebar) {
        return;
    }

    var page = document.body;

    function updateCartBadge(count) {
        if (cartBadge) {
            cartBadge.textContent = count;
            cartBadge.style.display = count > 0 ? 'flex' : 'none';
        }
    }

    function fetchCart() {
        return fetch(page.dataset.cartIndexUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memuat keranjang.');
            return res.json();
        });
    }

    function renderCart(data) {
        if (!cartList) return;
        if (data.items && data.items.length > 0) {
            var html = data.items.map(function (item) {
                return '<li class="cart-item" data-id="' + item.id_layanan + '">' +
                    '<div class="cart-item__info">' +
                        '<h4 class="cart-item__name">' + escapeHtml(item.nama_layanan) + '</h4>' +
                        '<p class="cart-item__price">Rp ' + formatRupiah(item.harga) + '</p>' +
                    '</div>' +
                    '<div class="cart-item__actions">' +
                        '<div class="cart-qty">' +
                            '<button type="button" class="cart-qty__btn" data-action="decrease" aria-label="Kurangi">−</button>' +
                            '<input type="number" class="cart-qty__input" value="' + item.jumlah + '" min="1" max="99" readonly>' +
                            '<button type="button" class="cart-qty__btn" data-action="increase" aria-label="Tambah">+</button>' +
                        '</div>' +
                        '<p class="cart-item__subtotal">Rp ' + formatRupiah(item.subtotal) + '</p>' +
                        '<button type="button" class="cart-item__remove" aria-label="Hapus">' +
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                                '<polyline points="3 6 5 6 21 6"></polyline>' +
                                '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
                            '</svg>' +
                        '</button>' +
                    '</div>' +
                '</li>';
            }).join('');
            cartList.innerHTML = html;
        } else {
            cartList.innerHTML = '';
        }
        if (cartEmpty) cartEmpty.hidden = Boolean(data.items && data.items.length > 0);
        if (cartCheckout) {
            cartCheckout.hidden = !(data.items && data.items.length > 0);
        }
        if (cartTotal) cartTotal.textContent = formatRupiah(data.total || 0);
        updateCartBadge(data.count || 0);
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatRupiah(angka) {
        return Number(angka).toLocaleString('id-ID');
    }

    function openCart() {
        cartSidebar.classList.add('is-open');
        cartToggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        fetchCart().then(renderCart).catch(function (error) { alert(error.message); });
    }

    function closeCart() {
        cartSidebar.classList.remove('is-open');
        cartToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    cartToggle.addEventListener('click', function (e) {
        e.preventDefault();
        if (cartSidebar.classList.contains('is-open')) {
            closeCart();
        } else {
            openCart();
        }
    });

    if (cartClose) cartClose.addEventListener('click', closeCart);
    if (cartOverlay) cartOverlay.addEventListener('click', closeCart);

    // Cart item actions (delegated)
    if (cartList) {
        cartList.addEventListener('click', function (e) {
            var btn = e.target.closest('.cart-qty__btn');
            if (btn) {
                var item = btn.closest('.cart-item');
                var id = item ? item.dataset.id : null;
                var input = item ? item.querySelector('.cart-qty__input') : null;
                if (!id || !input) return;

                var current = parseInt(input.value, 10) || 0;
                var next = btn.dataset.action === 'increase' ? current + 1 : current - 1;
                if (next < 1) next = 1;
                if (next > 99) next = 99;

                updateCartItem(id, next);
            }

            var removeBtn = e.target.closest('.cart-item__remove');
            if (removeBtn) {
                var item = removeBtn.closest('.cart-item');
                var id = item ? item.dataset.id : null;
                if (id) {
                    removeCartItem(id);
                }
            }
        });
    }

    function updateCartItem(id, jumlah) {
        fetch(page.dataset.cartUpdateUrl.replace('__ID__', encodeURIComponent(id)), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ jumlah: jumlah })
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memperbarui keranjang.');
            return res.json();
        }).then(renderCart).catch(function (error) { alert(error.message); });
    }

    function removeCartItem(id) {
        fetch(page.dataset.cartDestroyUrl.replace('__ID__', encodeURIComponent(id)), {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal menghapus layanan dari keranjang.');
            return res.json();
        }).then(renderCart).catch(function (error) { alert(error.message); });
    }

    // Add to cart buttons (delegated)
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add-to-cart]');
        if (!btn) return;

        var id = btn.dataset.idLayanan;
        var jumlah = parseInt(btn.dataset.jumlah || '1', 10);

        if (!id) return;

        btn.disabled = true;
        var originalText = btn.textContent;
        btn.textContent = 'Ditambahkan...';

        fetch(page.dataset.cartStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                id_layanan: id,
                jumlah: jumlah
            })
        }).then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) throw new Error(data.message || 'Gagal menambah ke keranjang.');
                return data;
            });
        })
        .then(function (data) {
            if (data.success) {
                renderCart(data);
                if (btn.dataset.directCheckout === 'true') {
                    window.location.href = page.dataset.checkoutUrl;
                } else if (!cartSidebar.classList.contains('is-open')) {
                    openCart();
                }
            } else {
                alert(data.message || 'Gagal menambah ke keranjang.');
            }
        }).catch(function (error) {
            alert(error.message || 'Terjadi kesalahan saat menambahkan layanan.');
        }).finally(function () {
            btn.disabled = false;
            btn.textContent = originalText;
        });
    });

    // Initialize cart badge on load
    fetchCart().then(function (data) {
        updateCartBadge(data.count || 0);
    }).catch(function (error) { alert(error.message); });
})();