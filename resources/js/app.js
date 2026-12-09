document.querySelectorAll('[data-region-form]').forEach((form) => {
    const regions = JSON.parse(form.dataset.regions);
    const provinceSelect = form.querySelector('[name="province"]');
    const citySelect = form.querySelector('[name="city"]');
    const oldCity = form.querySelector('[data-old-city]').value;

    const updateCities = (selectedCity = '') => {
        const cities = regions[provinceSelect.value] ?? [];
        citySelect.replaceChildren(new Option(
            cities.length ? 'Pilih kota / kabupaten' : 'Pilih provinsi terlebih dahulu',
            '',
        ));

        cities.forEach((city) => {
            citySelect.add(new Option(city, city, false, city === selectedCity));
        });

        citySelect.disabled = cities.length === 0;
    };

    provinceSelect.addEventListener('change', () => updateCities());
    citySelect.addEventListener('change', () => {
        const matchingProvince = Object.entries(regions)
            .find(([, cities]) => cities.includes(citySelect.value))?.[0];

        if (matchingProvince && matchingProvince !== provinceSelect.value) {
            provinceSelect.value = matchingProvince;
            updateCities(citySelect.value);
        }
    });

    updateCities(oldCity);
});

document.querySelectorAll('[data-toast]').forEach((toast) => {
    const dismiss = () => {
        toast.classList.add('is-hiding');
        window.setTimeout(() => toast.remove(), 250);
    };

    const autoDismissTimer = window.setTimeout(dismiss, 4500);

    toast.querySelector('.toast-close')?.addEventListener('click', () => {
        window.clearTimeout(autoDismissTimer);
        dismiss();
    });
});

document.querySelectorAll('[data-password-field]').forEach((field) => {
    const input = field.querySelector('input');
    const toggle = field.querySelector('.password-toggle');

    if (!input || !toggle) {
        return;
    }

    if (toggle.hasAttribute('onclick')) {
        return;
    }

    toggle.addEventListener('click', () => {
        const eyeClosed = field.querySelector('.icon-eye-closed');
        const eyeOpen = field.querySelector('.icon-eye-open');

        if (input.type === 'password') {
            input.type = 'text';
            toggle.setAttribute('aria-pressed', 'true');
            toggle.setAttribute('aria-label', 'Sembunyikan password');
            if (eyeClosed) eyeClosed.setAttribute('hidden', '');
            if (eyeOpen) eyeOpen.removeAttribute('hidden');
        } else {
            input.type = 'password';
            toggle.setAttribute('aria-pressed', 'false');
            toggle.setAttribute('aria-label', 'Lihat password');
            if (eyeClosed) eyeClosed.removeAttribute('hidden');
            if (eyeOpen) eyeOpen.setAttribute('hidden', '');
        }
    });
});

// Cart Drawer
const cartDrawer = document.getElementById('cartDrawer');
const cartDrawerOverlay = document.getElementById('cartDrawerOverlay');
const openCartDrawerBtn = document.getElementById('openCartDrawerBtn');
const closeCartDrawerBtn = document.getElementById('closeCartDrawerBtn');
const browseProductsBtn = document.getElementById('browseProductsBtn');

function openCartDrawer() {
    if (cartDrawer) {
        cartDrawer.classList.add('active');
        cartDrawer.setAttribute('aria-hidden', 'false');
        cartDrawer.style.display = '';
    }
    if (cartDrawerOverlay) {
        cartDrawerOverlay.classList.add('active');
        cartDrawerOverlay.setAttribute('aria-hidden', 'false');
        cartDrawerOverlay.style.display = '';
    }
    document.body.style.overflow = 'hidden';
}

function closeCartDrawer() {
    if (cartDrawer) {
        cartDrawer.classList.remove('active', 'open', 'is-open', 'show');
        cartDrawer.setAttribute('aria-hidden', 'true');
        cartDrawer.style.display = '';
    }
    if (cartDrawerOverlay) {
        cartDrawerOverlay.classList.remove('active', 'open', 'is-open', 'show');
        cartDrawerOverlay.setAttribute('aria-hidden', 'true');
        cartDrawerOverlay.style.display = '';
    }
    document.body.classList.remove('cart-open', 'drawer-open', 'overflow-hidden');
    document.body.style.overflow = '';
}

window.openCartDrawer = openCartDrawer;
window.closeCartDrawer = closeCartDrawer;

if (openCartDrawerBtn) {
    openCartDrawerBtn.addEventListener('click', (e) => {
        if (!window.location.pathname.includes('/checkout')) {
            e.preventDefault();
            openCartDrawer();
        }
    });
}

document.querySelectorAll('[data-open-cart]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        openCartDrawer();
    });
});

if (closeCartDrawerBtn) {
    closeCartDrawerBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        closeCartDrawer();
    });
}

// Delegasi event untuk memastikan tombol close di drawer selalu tertangkap
document.addEventListener('click', (e) => {
    const closeEl = e.target.closest(
        '#closeCartDrawerBtn, #closeCartDrawer, #closeCartBtn, .close-cart, .cart-close, .drawer-close, [data-close-cart]'
    );
    if (closeEl) {
        e.preventDefault();
        e.stopPropagation();
        closeCartDrawer();
    }
}, true);

if (cartDrawerOverlay) {
    cartDrawerOverlay.addEventListener('click', (e) => {
        if (e.target === cartDrawerOverlay) {
            closeCartDrawer();
        }
    });
}

if (browseProductsBtn) {
    browseProductsBtn.addEventListener('click', closeCartDrawer);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && cartDrawer?.classList.contains('active')) {
        closeCartDrawer();
    }
});

if (cartDrawer?.classList.contains('active')) {
    document.body.style.overflow = 'hidden';
}

// ── Input jumlah manual (qty-manual-input) ──────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    function formatRupiah(num) {
        return 'Rp ' + num.toLocaleString('id-ID');
    }

    function recalcCartTotal() {
        const totalEl = document.getElementById('cart-total-amount');
        const labelEl = document.getElementById('cart-total-label');
        if (!totalEl) return;

        let total = 0, totalQty = 0;
        document.querySelectorAll('.qty-manual-input[data-price]').forEach((inp) => {
            if (inp.closest('#cartDrawer')) return;
            total    += parseInt(inp.dataset.price, 10) * (parseInt(inp.value, 10) || 0);
            totalQty += parseInt(inp.value, 10) || 0;
        });

        totalEl.textContent = formatRupiah(total);
        if (labelEl) labelEl.textContent = 'Total produk (' + totalQty + ' bal)';
    }

    function recalcDrawerTotal() {
        const totalEl = document.getElementById('drawer-total-amount');
        const labelEl = document.getElementById('drawer-total-label');
        if (!totalEl) return;

        let total = 0, totalQty = 0;
        document.querySelectorAll('#cartDrawer .qty-manual-input[data-price]').forEach((inp) => {
            total    += parseInt(inp.dataset.price, 10) * (parseInt(inp.value, 10) || 0);
            totalQty += parseInt(inp.value, 10) || 0;
        });

        totalEl.textContent = formatRupiah(total);
        if (labelEl) labelEl.textContent = 'Total (' + totalQty + ' bal):';
    }

    // Update subtotal & total langsung saat input berubah / tombol stepper ditekan
    function handleQtyLiveUpdate(input) {
        const price = parseInt(input.dataset.price || '0', 10);
        const qty   = parseInt(input.value, 10) || 0;

        const subtotalCell = input.closest('tr')?.querySelector('[data-subtotal]');
        if (subtotalCell) {
            subtotalCell.textContent = formatRupiah(price * qty);
        }

        recalcCartTotal();
        recalcDrawerTotal();
    }

    document.addEventListener('input', (e) => {
        if (e.target.classList.contains('qty-manual-input')) {
            handleQtyLiveUpdate(e.target);
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('qty-manual-input')) {
            handleQtyLiveUpdate(e.target);
        }
    });

    function initQtyManualInputs() {
        document.querySelectorAll('.qty-manual-input').forEach((input) => {
            if (input.dataset.qtyInited) return;
            input.dataset.qtyInited = '1';

            let originalValue = input.value;
            let submitTimer = null;

            const confirmBtn = document.createElement('button');
            confirmBtn.type = 'button';
            confirmBtn.textContent = '✓';
            confirmBtn.className = 'qty-confirm-btn';
            confirmBtn.setAttribute('aria-label', 'Konfirmasi jumlah');
            confirmBtn.style.display = 'none';
            input.closest('form')?.after(confirmBtn);

            const showConfirm = (show) => {
                confirmBtn.style.display = show ? 'inline-flex' : 'none';
            };

            const submitIfChanged = () => {
                window.clearTimeout(submitTimer);
                const val = parseInt(input.value, 10);
                if (isNaN(val) || val < 1) {
                    input.value = originalValue;
                    handleQtyLiveUpdate(input);
                    showConfirm(false);
                    return;
                }
                if (String(val) !== originalValue) {
                    input.value = val;
                    originalValue = String(val);
                    handleQtyLiveUpdate(input);
                    input.closest('form')?.submit();
                } else {
                    showConfirm(false);
                }
            };

            input.addEventListener('input', () => {
                handleQtyLiveUpdate(input);
                showConfirm(input.value !== originalValue);
            });

            confirmBtn.addEventListener('mousedown', (e) => {
                e.preventDefault();
            });
            confirmBtn.addEventListener('click', submitIfChanged);

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    submitIfChanged();
                }
                if (e.key === 'Escape') {
                    window.clearTimeout(submitTimer);
                    input.value = originalValue;
                    handleQtyLiveUpdate(input);
                    showConfirm(false);
                    input.blur();
                }
            });

            // Beri jeda singkat 250ms saat blur agar klik tombol +/- atau ✓ tidak menabrak submit langsung
            input.addEventListener('blur', () => {
                submitTimer = window.setTimeout(submitIfChanged, 250);
            });
        });
    }

    initQtyManualInputs();
});