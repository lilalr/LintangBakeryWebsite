@extends('layouts.admin')

@section('title', 'Kasir')
@section('section', 'Kasir')

@section('content')

@php
    $fallbackPosImg = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&q=80';

    $resolvePosImage = function (?string $image) use ($fallbackPosImg): string {
        $img = trim((string) $image);

        if ($img === '') {
            return $fallbackPosImg;
        }
        if (\Illuminate\Support\Str::startsWith($img, ['http://', 'https://'])) {
            return $img;
        }
        if (\Illuminate\Support\Str::startsWith($img, ['storage/', '/storage/'])) {
            return asset(ltrim($img, '/'));
        }
        if (\Illuminate\Support\Str::startsWith($img, 'products/')) {
            return asset('storage/' . $img);
        }

        return file_exists(public_path('storage/' . $img))
            ? asset('storage/' . $img)
            : asset(ltrim($img, '/'));
    };
@endphp

<div class="content-heading">
    <div>
        <h1>Kasir toko</h1>
        <p>Aplikasi kasir penjualan langsung dengan perhitungan otomatis dan QRIS dinamis.</p>
    </div>
</div>

    <div class="pos-layout">
        {{-- Sisi Kiri: Katalog Produk --}}
        <div class="pos-catalog-panel">
            <div class="pos-search-bar" style="position: relative; display: flex; align-items: center;">
                <svg style="position: absolute; left: 14px; width: 16px; height: 16px; stroke: #9c8e84; fill: none; stroke-width: 2; pointer-events: none;" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="posSearch" class="pos-search-input" style="padding-left: 38px;" placeholder="Cari nama produk bakery...">
            </div>

            <div class="pos-products-grid" id="posProductsList">
                @forelse ($products as $p)
                    <div class="pos-product-card" 
                         data-id="{{ $p->id }}" 
                         data-name="{{ $p->name }}" 
                         data-price="{{ $p->price_per_bal }}"
                         data-price-kg="{{ $p->effectivePricePerKg() }}" 
                         data-stock="{{ $p->stock }}" 
                         data-category="{{ $p->category }}">
                        <img src="{{ $resolvePosImage($p->image) }}" 
                             alt="{{ $p->name }}" class="pos-product-img">
                        <div class="pos-product-info">
                            <span class="pos-product-name">{{ $p->name }}</span>
                            @php $kgPrice = $p->effectivePricePerKg(); @endphp
                            <span class="pos-product-stock {{ $p->stock <= 0 ? 'out' : '' }}">
                                {{ $p->stock > 0 ? 'Stok: '.$p->stock.' bal ('.($p->stock * 3).' kg)' : 'Stok Habis' }}
                            </span>
                            <span class="pos-product-price">Rp {{ number_format($p->price_per_bal, 0, ',', '.') }}/bal · Rp {{ number_format($kgPrice, 0, ',', '.') }}/kg</span>
                        </div>
                        <button type="button" class="pos-add-btn" {{ $p->stock <= 0 ? 'disabled' : '' }}>
                            {{ $p->stock > 0 ? '+ Tambah' : 'Habis' }}
                        </button>
                    </div>
                @empty
                    <div class="report-empty" style="grid-column: 1/-1;">Belum ada produk untuk penjualan kasir.</div>
                @endforelse
            </div>
        </div>

        {{-- Sisi Kanan: Keranjang & Pembayaran --}}
        <div class="pos-cart-panel">
            <div class="pos-cart-header">
                <h3>Keranjang Pesanan</h3>
                <button type="button" id="clearCartBtn" class="link-button" style="color:var(--muted); font-size:12px;">Hapus Semua</button>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="font-size: 11px; font-weight: 700; color: var(--muted); display:block; margin-bottom: 4px;">Nama Pembeli (Opsional)</label>
                <input type="text" id="buyerNameInput" value="" class="pos-search-input" style="min-height: 38px;" placeholder="Nama pembeli (kosongkan jika umum)...">
            </div>

            {{-- List item keranjang --}}
            <div class="pos-cart-items" id="cartItemsContainer">
                <div class="report-empty" style="padding: 24px 0;" id="emptyCartMessage">
                    <svg style="width: 28px; height: 28px; stroke: #a4968d; fill: none; stroke-width: 1.8; display: block; margin: 0 auto 8px;" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    Belum ada produk dipilih.<br><small class="muted">Klik produk di sebelah kiri untuk menambahkan.</small>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="pos-cart-summary">
                <div class="pos-summary-row">
                    <span>Subtotal (<span id="cartCount">0</span> item)</span>
                    <strong id="cartSubtotal">Rp 0</strong>
                </div>
                <div class="pos-summary-total">
                    <span>Total Tagihan</span>
                    <strong id="cartTotal" class="text-brown">Rp 0</strong>
                </div>
            </div>

            {{-- Pilihan Metode Pembayaran --}}
            <div style="margin-bottom: 8px;">
                <label style="font-size: 11px; font-weight: 700; color: var(--muted); display:block; margin-bottom: 6px;">Metode Pembayaran</label>
                <div class="pos-payment-methods">
                    <div class="pos-pay-opt active" data-method="cash">
                        <svg class="pay-opt-icon" viewBox="0 0 24 24"><rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
                        <span>Tunai</span>
                    </div>
                    <div class="pos-pay-opt" data-method="qris">
                        <svg class="pay-opt-icon" viewBox="0 0 24 24"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/></svg>
                        <span>QRIS Dinamis</span>
                    </div>
                    <div class="pos-pay-opt" data-method="edc">
                        <svg class="pay-opt-icon" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                        <span>Transfer / EDC</span>
                    </div>
                </div>
            </div>

            {{-- Tombol Bayar Sekarang --}}
            <button type="button" id="payNowBtn" class="button button-full" disabled>
                Pilih Produk Dulu
            </button>
        </div>
    </div>

{{-- MODAL 1: BAYAR TUNAI (CASH NUMPAD) --}}
<div class="pos-modal-overlay" id="cashModal">
    <div class="pos-modal-card">
        <div class="pos-modal-header">
            <h3>Bayar Tunai</h3>
            <button type="button" class="pos-close-btn" onclick="closeModals()">&times;</button>
        </div>

        <div class="numpad-display">
            <div class="numpad-box">
                <label>Total Tagihan</label>
                <strong id="modalCashTotal">Rp 0</strong>
            </div>
            <div class="numpad-box" style="background:#f1f8f3; border-color:#bce2c7;">
                <label style="color:#217346;">Kembalian</label>
                <strong id="modalCashChange" style="color:#1b633b;">Rp 0</strong>
            </div>
        </div>

        <div style="margin-bottom: 10px;">
            <label style="font-size: 11px; font-weight:700; color:var(--muted); display:block; margin-bottom:4px;">Uang Diterima (Rp)</label>
            <input type="text" id="receivedCashInput" class="pos-search-input" style="font-size: 20px; font-weight:800; text-align:right;" value="" placeholder="0">
        </div>

        <div class="quick-cash-row">
            <button type="button" class="quick-cash-btn" id="exactCashBtn">Uang Pas</button>
            <button type="button" class="quick-cash-btn quick-add-cash" data-val="50000">Rp 50.000</button>
            <button type="button" class="quick-cash-btn quick-add-cash" data-val="100000">Rp 100.000</button>
        </div>

        <div class="numpad-grid">
            <button type="button" class="numpad-btn num-key" data-key="1">1</button>
            <button type="button" class="numpad-btn num-key" data-key="2">2</button>
            <button type="button" class="numpad-btn num-key" data-key="3">3</button>
            <button type="button" class="numpad-btn num-key" data-key="4">4</button>
            <button type="button" class="numpad-btn num-key" data-key="5">5</button>
            <button type="button" class="numpad-btn num-key" data-key="6">6</button>
            <button type="button" class="numpad-btn num-key" data-key="7">7</button>
            <button type="button" class="numpad-btn num-key" data-key="8">8</button>
            <button type="button" class="numpad-btn num-key" data-key="9">9</button>
            <button type="button" class="numpad-btn num-key" data-key="0">0</button>
            <button type="button" class="numpad-btn num-key" data-key="000">000</button>
            <button type="button" class="numpad-btn" id="numpadBackspace" style="color:#c53030; display:flex; align-items:center; justify-content:center;">
                <svg style="width:20px; height:20px; stroke:currentColor; fill:none; stroke-width:2;" viewBox="0 0 24 24"><path d="m21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/><line x1="18" x2="12" y1="9" y2="15"/><line x1="12" x2="18" y1="9" y2="15"/></svg>
            </button>
        </div>

        <button type="button" id="confirmCashPaymentBtn" class="button button-full" style="margin-top: 10px;">
            Bayar & Cetak Transaksi
        </button>
    </div>
</div>

{{-- MODAL 2: QRIS DINAMIS MIDTRANS --}}
<div class="pos-modal-overlay" id="modal-qris">
    <div class="pos-modal-card" style="max-width: 380px; text-align: center; position: relative;">
        <button type="button" onclick="closeQrisModal()" class="pos-close-btn">&times;</button>
        
        <h3 style="font-size: 18px; font-weight: 700; color: #1a202c; margin-bottom: 8px;">QRIS Dinamis</h3>
        
        <div style="border: 2px solid #ef4444; border-radius: 10px; padding: 16px; background-color: #ffffff;">
            <span style="color: #dc2626; font-weight: 800; font-size: 20px; display: block; margin-bottom: 2px;">QRIS</span>
            <p style="font-size: 13px; font-weight: 600; color: #4a5568; margin-bottom: 4px;">LINTANG BAKERY</p>
            <p id="qris-total-display" style="font-size: 22px; font-weight: 800; color: #78350f; margin: 8px 0;">Rp 0</p>
            
            <div id="qris-loading" style="padding: 30px 0; color: #718096; font-weight: 500;">Meng-generate QRIS...</div>
            <img id="qris-image" src="" alt="QRIS Code" style="margin: 8px auto; width: 220px; height: 220px; object-fit: contain; display: none;">
            
            {{-- Banner Status Deteksi Otomatis --}}
            <div id="qris-status-banner" style="display: none; margin: 10px 0 6px; padding: 9px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; background: #fff8e6; color: #b7791f; border: 1px solid #f6e05e; align-items: center; justify-content: center; gap: 8px;">
                <span id="qris-spinner" style="width: 13px; height: 13px; border: 2px solid #b7791f; border-top-color: transparent; border-radius: 50%; display: inline-block; animation: pos-spin 1s linear infinite;"></span>
                <span id="qris-status-text">Menunggu pembayaran otomatis terdeteksi...</span>
            </div>

            <p style="font-size: 11px; color: #718096; margin-top: 8px;">Bisa BCA Mobile, GoPay, OVO, ShopeePay, DANA, dll.</p>
        </div>

        <button type="button" id="btnConfirmQris" onclick="confirmQrisPayment()" class="button button-full" style="margin-top: 14px; background-color: #16a34a; border-color: #16a34a; color: white; font-weight: 700;">
            ✓ Konfirmasi Pembayaran QRIS Berhasil
        </button>
    </div>
</div>

{{-- MODAL 3: POPUP NOTIFIKASI TRANSAKSI BERHASIL --}}
@if (session('success'))
<div class="pos-modal-overlay active" id="successModal">
    <div class="pos-modal-card" style="max-width: 430px; text-align: center; padding: 32px 26px; border-radius: 20px;">
        <div style="width: 72px; height: 72px; background: #e6f4ea; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #1e7e34; box-shadow: 0 0 0 8px #f1f8f3;">
            <svg style="width: 38px; height: 38px; stroke: currentColor; fill: none; stroke-width: 2.8;" viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <h2 style="font-size: 22px; font-weight: 800; color: var(--brown-dark); margin: 0 0 6px;">
            {{ session('trx_success') ? 'Transaksi Berhasil!' : 'Berhasil!' }}
        </h2>
        <p style="font-size: 13.5px; color: var(--muted); margin: 0 0 20px;">
            {{ session('success') }}
        </p>

        @if (session('trx_success'))
            @php $stx = session('trx_success'); @endphp
            <div style="background: #faf6f1; border: 1px solid #ebdccb; border-radius: 12px; padding: 14px 16px; text-align: left; margin-bottom: 22px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--muted);">No. Transaksi</span>
                    <strong style="color: var(--brown); font-family: monospace; font-size: 14px;">{{ $stx['code'] }}</strong>
                </div>
                @if (!empty($stx['buyer']) && $stx['buyer'] !== '-')
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--muted);">Pembeli</span>
                    <strong>{{ $stx['buyer'] }}</strong>
                </div>
                @endif
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--muted);">Metode Pembayaran</span>
                    <span style="text-transform: uppercase; font-weight: 700; color: var(--brown-dark);">{{ $stx['payment_method'] }}</span>
                </div>
                @if (!empty($stx['notes']))
                    <div style="background: #fff; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; font-size: 12px; color: #444; border: 1px dashed #d7c1ad; line-height: 1.4;">
                        {{ $stx['notes'] }}
                    </div>
                @endif
                <div style="display: flex; justify-content: space-between; padding-top: 8px; border-top: 1px solid #ebdccb; font-size: 15px;">
                    <span>Total Pembayaran</span>
                    <strong style="color: var(--brown-dark); font-size: 17px;">Rp {{ number_format($stx['total'], 0, ',', '.') }}</strong>
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-bottom: 8px;">
                <a href="{{ route('admin.transactions.receipt', $stx['id']) }}?print=1" target="_blank" class="button button-full" style="background:#8b4513; color:#fff; font-size: 14px; font-weight: 700; padding: 12px; border-radius: 10px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg style="width:16px; height:16px; fill:none; stroke:currentColor; stroke-width:2;" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    Cetak Struk Kasir
                </a>
            </div>
        @endif

        <button type="button" id="closeSuccessModalBtn" class="button button-full button-light" onclick="closeModals()" style="font-size: 14px; font-weight: 700; padding: 12px; border-radius: 10px;">
            {{ session('trx_success') ? 'Tutup & Transaksi Baru' : 'Tutup' }}
        </button>
    </div>
</div>
@endif

{{-- Hidden Form for Submitting POS Transaction --}}
<form id="posSubmitForm" method="post" action="{{ route('admin.transactions.store') }}" style="display:none;">
    @csrf
    <input type="hidden" name="buyer_name" id="submitBuyerName">
    <input type="hidden" name="date" id="submitDate" value="{{ date('Y-m-d') }}">
    <input type="hidden" name="payment_method" id="submitPaymentMethod">
    <input type="hidden" name="notes" id="submitNotes">
    <div id="submitItemsInputs"></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // POS Cart State
    let cart = [];
    let selectedPayment = 'cash';
    let receivedCash = 0;

    // Search Filter
    const searchInput = document.getElementById('posSearch');
    const productCards = document.querySelectorAll('.pos-product-card');

    function filterProducts() {
        const query = searchInput.value.toLowerCase().trim();

        productCards.forEach(card => {
            const name = card.dataset.name.toLowerCase();
            card.style.display = name.includes(query) ? 'flex' : 'none';
        });
    }

    searchInput.addEventListener('input', filterProducts);

    // Add to Cart
    productCards.forEach(card => {
        card.addEventListener('click', function() {
            const stock = parseInt(this.dataset.stock, 10);
            if (stock <= 0) return;

            const id = parseInt(this.dataset.id, 10);
            const name = this.dataset.name;
            const price = parseInt(this.dataset.price, 10);
            const priceKg = parseInt(this.dataset.priceKg, 10) || Math.round(price / 3);

            addToCart(id, name, price, priceKg, stock);
        });
    });

    const KG_PER_BAL = 3;

    function getUnitPrice(item) {
        return item.unit === 'kg' ? (item.priceKg || Math.round(item.price / KG_PER_BAL)) : item.price;
    }

    function getItemSubtotal(item) {
        if (item.unit === 'kg') {
            const fullBals = Math.floor(item.qty / KG_PER_BAL);
            const remKg = item.qty % KG_PER_BAL;
            const kgPrice = item.priceKg || Math.round(item.price / KG_PER_BAL);
            return (fullBals * item.price) + (remKg * kgPrice);
        }
        return item.price * item.qty;
    }

    function getNeededBalByProduct() {
        const map = {};
        cart.forEach(item => {
            const balEq = item.unit === 'kg' ? (item.qty / KG_PER_BAL) : item.qty;
            map[item.id] = (map[item.id] || 0) + balEq;
        });
        const rounded = {};
        Object.keys(map).forEach(pid => {
            rounded[pid] = Math.ceil(map[pid] - 1e-9);
        });
        return rounded;
    }

    function canAddOrIncrement(productId, stock, extraBal) {
        const current = getNeededBalByProduct();
        const usedWithoutCurrent = current[productId] || 0;
        return (usedWithoutCurrent + extraBal) <= stock;
    }

    function addToCart(id, name, price, priceKg, stock) {
        const existing = cart.find(item => item.id === id && item.unit === 'bal');
        if (existing) {
            if (canAddOrIncrement(id, stock, 1)) {
                existing.qty++;
            } else {
                alert('Stok tidak mencukupi! Maksimal ' + stock + ' bal.');
            }
        } else {
            if (!canAddOrIncrement(id, stock, 1)) {
                alert('Stok tidak mencukupi! Maksimal ' + stock + ' bal.');
                return;
            }
            cart.push({ id, name, price, priceKg, stock, unit: 'bal', qty: 1 });
        }
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartItemsContainer');
        const countSpan = document.getElementById('cartCount');
        const subtotalEl = document.getElementById('cartSubtotal');
        const totalEl = document.getElementById('cartTotal');
        const payBtn = document.getElementById('payNowBtn');

        if (cart.length === 0) {
            container.innerHTML = '<div class="report-empty" style="padding: 24px 0;"><svg style="width: 28px; height: 28px; stroke: #a4968d; fill: none; stroke-width: 1.8; display: block; margin: 0 auto 8px;" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>Belum ada produk dipilih.<br><small class="muted">Klik produk di sebelah kiri untuk menambahkan.</small></div>';
            countSpan.textContent = '0';
            subtotalEl.textContent = 'Rp 0';
            totalEl.textContent = 'Rp 0';
            payBtn.disabled = true;
            payBtn.textContent = 'Pilih Produk Dulu';
            return;
        }

        let total = 0;
        let totalItems = 0;
        let html = '';

        cart.forEach((item, index) => {
            const unitPrice = getUnitPrice(item);
            const itemSubtotal = getItemSubtotal(item);
            total += itemSubtotal;
            totalItems += item.qty;
            const unitLabel = item.unit === 'kg' ? 'kg' : 'bal';
            const balNote = item.unit === 'kg' ? ` (${Math.ceil(item.qty / KG_PER_BAL)} bal)` : '';

            html += `
                <div class="pos-cart-item">
                    <button type="button" class="pos-del-btn" onclick="removeItem(${index})" title="Hapus item" style="display: flex; align-items: center; justify-content: center;">
                        <svg style="width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2;" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                    </button>
                    <div class="pos-item-details">
                        <span class="pos-item-name">${item.name}</span>
                        <span class="pos-item-sub">Rp ${unitPrice.toLocaleString('id-ID')}/${unitLabel} &times; ${item.qty} ${unitLabel}${balNote} = <strong>Rp ${itemSubtotal.toLocaleString('id-ID')}</strong></span>
                        <div style="margin-top: 4px; display: inline-flex; gap: 4px;">
                            <button type="button" onclick="changeUnit(${index}, 'bal')" style="font-size: 11px; padding: 2px 7px; border-radius: 5px; border: 1px solid #d7c1ad; cursor: pointer; background: ${item.unit === 'bal' ? '#78350f' : '#fff'}; color: ${item.unit === 'bal' ? '#fff' : '#3e2723'};">Bal</button>
                            <button type="button" onclick="changeUnit(${index}, 'kg')" style="font-size: 11px; padding: 2px 7px; border-radius: 5px; border: 1px solid #d7c1ad; cursor: pointer; background: ${item.unit === 'kg' ? '#78350f' : '#fff'}; color: ${item.unit === 'kg' ? '#fff' : '#3e2723'};">Kg (3kg=1bal)</button>
                        </div>
                    </div>
                    <div class="pos-stepper">
                        <button type="button" class="pos-step-btn" onclick="changeQty(${index}, -1)">-</button>
                        <span class="pos-step-qty">${item.qty}</span>
                        <button type="button" class="pos-step-btn" onclick="changeQty(${index}, 1)">+</button>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        countSpan.textContent = totalItems;
        subtotalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        payBtn.disabled = false;
        payBtn.textContent = 'Bayar Sekarang (Rp ' + total.toLocaleString('id-ID') + ')';
    }

    window.removeItem = function(index) {
        cart.splice(index, 1);
        renderCart();
    };

    window.changeQty = function(index, delta) {
        const item = cart[index];
        const newQty = item.qty + delta;
        if (newQty <= 0) {
            cart.splice(index, 1);
            renderCart();
            return;
        }
        const currentBalEq = item.unit === 'kg' ? (item.qty / KG_PER_BAL) : item.qty;
        const newBalEq = item.unit === 'kg' ? (newQty / KG_PER_BAL) : newQty;
        const neededMap = getNeededBalByProduct();
        const otherBal = (neededMap[item.id] || 0) - Math.ceil(currentBalEq - 1e-9);
        const totalNeededAfter = otherBal + Math.ceil(newBalEq - 1e-9);
        if (totalNeededAfter > item.stock) {
            alert('Maksimal stok tersedia hanya ' + item.stock + ' bal.');
            return;
        }
        item.qty = newQty;
        renderCart();
    };

    window.changeUnit = function(index, newUnit) {
        const item = cart[index];
        if (!item || item.unit === newUnit) return;
        const prevUnit = item.unit;
        const prevQty = item.qty;
        const nextQty = newUnit === 'kg' ? (prevQty * KG_PER_BAL) : Math.max(1, Math.round(prevQty / KG_PER_BAL));

        item.unit = newUnit;
        item.qty = nextQty;
        const neededMap = getNeededBalByProduct();
        if ((neededMap[item.id] || 0) > item.stock) {
            item.unit = prevUnit;
            item.qty = prevQty;
            alert('Stok tidak mencukupi untuk konversi satuan ini (maksimal ' + item.stock + ' bal).');
        }
        renderCart();
    };

    document.getElementById('clearCartBtn').addEventListener('click', function() {
        cart = [];
        renderCart();
    });

    // Payment Method Selection
    const payOptions = document.querySelectorAll('.pos-pay-opt');
    payOptions.forEach(opt => {
        opt.addEventListener('click', function() {
            payOptions.forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            selectedPayment = opt.dataset.method;
        });
    });

    function getCartTotal() {
        return cart.reduce((sum, item) => sum + getItemSubtotal(item), 0);
    }

    // Pay Now Click Handler
    const payNowBtn = document.getElementById('payNowBtn');
    payNowBtn.addEventListener('click', function() {
        if (cart.length === 0) return;
        const total = getCartTotal();

        if (selectedPayment === 'cash') {
            openCashModal(total);
        } else if (selectedPayment === 'qris') {
            handleQrisPayment(total);
        } else {
            if (confirm(`Konfirmasi pembayaran EDC / Transfer sebesar Rp ${total.toLocaleString('id-ID')}?`)) {
                submitPosTransaction('edc', 'Pembayaran via EDC / Transfer Bank');
            }
        }
    });

    // CASH MODAL LOGIC
    function openCashModal(total) {
        document.getElementById('modalCashTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
        receivedCash = 0;
        updateCashDisplay(total);
        document.getElementById('cashModal').classList.add('active');
        setTimeout(() => {
            const input = document.getElementById('receivedCashInput');
            if (input) input.focus();
        }, 100);
    }

    function updateCashDisplay(total, updateInput = true) {
        const totalAmount = total || getCartTotal();
        const input = document.getElementById('receivedCashInput');
        if (updateInput) {
            input.value = receivedCash > 0 ? receivedCash.toLocaleString('id-ID') : '';
        }
        const changeEl = document.getElementById('modalCashChange');
        if (receivedCash === 0) {
            changeEl.textContent = 'Rp 0';
            changeEl.style.color = '#1b633b';
        } else {
            const change = receivedCash - totalAmount;
            if (change >= 0) {
                changeEl.textContent = 'Rp ' + change.toLocaleString('id-ID');
                changeEl.style.color = '#1b633b';
            } else {
                changeEl.textContent = 'Kurang Rp ' + Math.abs(change).toLocaleString('id-ID');
                changeEl.style.color = '#dc3545';
            }
        }
    }

    const cashInputEl = document.getElementById('receivedCashInput');
    cashInputEl.addEventListener('input', function() {
        const raw = this.value.replace(/\D/g, '');
        receivedCash = parseInt(raw, 10) || 0;
        updateCashDisplay(null, false);
    });

    cashInputEl.addEventListener('blur', function() {
        if (receivedCash > 0) {
            this.value = receivedCash.toLocaleString('id-ID');
        } else {
            this.value = '';
        }
    });

    document.getElementById('exactCashBtn').addEventListener('click', function() {
        receivedCash = getCartTotal();
        updateCashDisplay();
    });

    document.querySelectorAll('.quick-add-cash').forEach(btn => {
        btn.addEventListener('click', function() {
            receivedCash = parseInt(this.dataset.val, 10);
            updateCashDisplay();
        });
    });

    document.querySelectorAll('.num-key').forEach(btn => {
        btn.addEventListener('click', function() {
            let str = receivedCash > 0 ? receivedCash.toString() : '';
            str += this.dataset.key;
            receivedCash = parseInt(str, 10) || 0;
            updateCashDisplay();
        });
    });

    document.getElementById('numpadBackspace').addEventListener('click', function() {
        let str = receivedCash > 0 ? receivedCash.toString() : '';
        str = str.slice(0, -1);
        receivedCash = parseInt(str, 10) || 0;
        updateCashDisplay();
    });

    document.getElementById('confirmCashPaymentBtn').addEventListener('click', function() {
        const total = getCartTotal();
        if (receivedCash <= 0 || receivedCash < total) {
            alert('Uang yang diterima masih kurang atau belum dimasukkan!');
            return;
        }
        const change = receivedCash - total;
        const note = `Tunai diterima: Rp ${receivedCash.toLocaleString('id-ID')}, Kembalian: Rp ${change.toLocaleString('id-ID')}`;
        submitPosTransaction('cash', note);
    });

    // QRIS MIDTRANS LOGIC
    async function handleQrisPayment(totalHarga) {
        if (!totalHarga || totalHarga <= 0) {
            alert('Keranjang belanja masih kosong!');
            return;
        }

        const modal = document.getElementById('modal-qris');
        const loading = document.getElementById('qris-loading');
        const qrImg = document.getElementById('qris-image');
        const totalDisplay = document.getElementById('qris-total-display');

        totalDisplay.innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(totalHarga);
        qrImg.style.display = 'none';
        loading.style.display = 'block';
        modal.classList.add('active');

        try {
            const response = await fetch('/api/generate-qris', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ totalHarga: totalHarga })
            });

            const data = await response.json();

            if (data.status === 'success') {
                qrImg.src = data.qr_url;
                loading.style.display = 'none';
                qrImg.style.display = 'block';
                window.currentQrisOrderId = data.order_id;

                // Mulai deteksi pembayaran otomatis secara real-time
                startQrisPolling(data.order_id);
            } else {
                alert('Gagal mengambil QRIS: ' + data.message);
                closeQrisModal();
            }
        } catch (error) {
            console.error(error);
            alert('Gagal terhubung ke Server QRIS. Pastikan server Node.js (node server.js) sedang berjalan di port 3000.');
            closeQrisModal();
        }
    }

    let qrisPollingInterval = null;

    function stopQrisPolling() {
        if (qrisPollingInterval) {
            clearInterval(qrisPollingInterval);
            qrisPollingInterval = null;
        }
    }

    function startQrisPolling(orderId) {
        stopQrisPolling();
        const banner = document.getElementById('qris-status-banner');
        const text = document.getElementById('qris-status-text');
        const spinner = document.getElementById('qris-spinner');
        const btn = document.getElementById('btnConfirmQris');

        if (banner) {
            banner.style.display = 'flex';
            banner.style.background = '#fff8e6';
            banner.style.color = '#b7791f';
            banner.style.borderColor = '#f6e05e';
        }
        if (spinner) spinner.style.display = 'inline-block';
        if (text) text.textContent = 'Menunggu pembayaran otomatis terdeteksi...';
        if (btn) {
            btn.textContent = '✓ Konfirmasi Manual (Jika Diperlukan)';
            btn.style.backgroundColor = '#16a34a';
            btn.disabled = false;
        }

        qrisPollingInterval = setInterval(async () => {
            try {
                const res = await fetch(`/api/check-status/${orderId}`);
                if (!res.ok) return;
                const json = await res.json();
                if (json.transaction_status === 'settlement' || json.transaction_status === 'capture') {
                    stopQrisPolling();
                    handleQrisAutoSuccess(orderId);
                }
            } catch (err) {
                // Abaikan kesalahan jeda jaringan sesaat
            }
        }, 2000);
    }

    function handleQrisAutoSuccess(orderId) {
        const banner = document.getElementById('qris-status-banner');
        const text = document.getElementById('qris-status-text');
        const spinner = document.getElementById('qris-spinner');
        const btn = document.getElementById('btnConfirmQris');

        if (spinner) spinner.style.display = 'none';
        if (banner) {
            banner.style.background = '#e6f4ea';
            banner.style.color = '#1e7e34';
            banner.style.borderColor = '#34a853';
        }
        if (text) text.innerHTML = '<strong>✓ Pembayaran Berhasil Diterima!</strong> Menyimpan transaksi...';

        if (btn) {
            btn.textContent = '✓ Pembayaran Lunas (Memproses...)';
            btn.style.backgroundColor = '#15803d';
            btn.disabled = true;
        }

        // Beri jeda 800ms agar kasir melihat notifikasi hijau sebelum halaman dialihkan
        setTimeout(() => {
            const total = getCartTotal();
            const note = `QRIS Midtrans Terverifikasi Otomatis (Order ID: ${orderId})`;
            submitPosTransaction('qris', note);
        }, 800);
    }

    window.closeQrisModal = function() {
        stopQrisPolling();
        document.getElementById('modal-qris').classList.remove('active');
    };

    window.confirmQrisPayment = function() {
        stopQrisPolling();
        const total = getCartTotal();
        const orderId = window.currentQrisOrderId || 'MANUAL';
        const note = `QRIS Dinamis Midtrans Terverifikasi (Order ID: ${orderId})`;
        submitPosTransaction('qris', note);
    };

    window.closeModals = function() {
        document.querySelectorAll('.pos-modal-overlay').forEach(m => m.classList.remove('active'));
    };

    // Backdrop click modal close
    document.querySelectorAll('.pos-modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModals();
            }
        });
    });

    // Escape key modal close
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModals();
        }
    });

    const closeSuccessBtn = document.getElementById('closeSuccessModalBtn');
    if (closeSuccessBtn) {
        setTimeout(() => closeSuccessBtn.focus(), 100);
    }

    // Submit POS Transaction Function
    function submitPosTransaction(method, notes) {
        const form = document.getElementById('posSubmitForm');
        const buyerName = document.getElementById('buyerNameInput').value.trim() || '-';

        document.getElementById('submitBuyerName').value = buyerName;
        document.getElementById('submitPaymentMethod').value = method;
        document.getElementById('submitNotes').value = notes;

        const inputsContainer = document.getElementById('submitItemsInputs');
        inputsContainer.innerHTML = '';

        cart.forEach((item, index) => {
            inputsContainer.innerHTML += `
                <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
                <input type="hidden" name="items[${index}][quantity]" value="${item.qty}">
                <input type="hidden" name="items[${index}][unit]" value="${item.unit || 'bal'}">
            `;
        });

        if (cart.length === 1) {
            inputsContainer.innerHTML += `
                <input type="hidden" name="product_id" value="${cart[0].id}">
                <input type="hidden" name="quantity" value="${cart[0].qty}">
                <input type="hidden" name="unit" value="${cart[0].unit || 'bal'}">
            `;
        }

        form.submit();
    }
});
</script>
@endsection