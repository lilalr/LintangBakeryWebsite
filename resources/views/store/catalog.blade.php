@extends('layouts.store')

@section('title', 'Katalog Camilan & Kue Kering Grosir · Lintang Bakery')

@section('content')
<div class="breadcrumbs">
    <a href="{{ route('store.home') }}">Beranda</a>
    <span>/</span>
    <span>Produk</span>
</div>

<style>
    /* 1. Rapikan Header & Dropdown Akun */
    .store-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .store-nav {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }
    .store-nav a,
    .store-nav .cart-link {
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .account-dropdown {
        position: relative;
        display: inline-block;
    }
    .account-dropdown-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border: 1px solid #d7ccc8;
        border-radius: 8px;
        background: #ffffff;
        color: #3e2723;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .account-dropdown-menu {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        min-width: 175px;
        background: #ffffff;
        border: 1px solid #ebd9c7;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(62, 39, 35, 0.12);
        padding: 6px;
        z-index: 999;
    }
    .account-dropdown.is-open .account-dropdown-menu,
    .account-dropdown:focus-within .account-dropdown-menu {
        display: block;
    }
    .account-dropdown-menu a,
    .account-dropdown-menu .dropdown-logout {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 8px 12px;
        border: none;
        background: transparent;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 500;
        color: #3e2723;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        box-sizing: border-box;
    }
    .account-dropdown-menu a:hover,
    .account-dropdown-menu .dropdown-logout:hover {
        background: #fdf6ef;
        color: #70452d;
    }
    .dropdown-divider {
        height: 1px;
        background: #efe2d5;
        margin: 4px 0;
    }

    /* 2. Paksa Tombol + / - Sejajar Horizontal di Kartu Produk */
    .product-grid .product-card-foot,
    .product-grid .lb-product-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: nowrap;
    }
    .product-grid .product-card-foot form,
    .product-grid .lb-product-footer form,
    .product-grid [class*="qty"],
    .product-grid [class*="stepper"] {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 6px;
        width: auto;
    }
    .product-grid [class*="qty"] button,
    .product-grid [class*="stepper"] button,
    .product-grid .btn-qty,
    .product-grid .qty-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        min-width: 28px;
        padding: 0 !important;
        flex-shrink: 0;
    }
    .product-grid [class*="qty"] input,
    .product-grid [class*="stepper"] input,
    .product-grid .qty-input {
        width: 44px;
        min-width: 44px;
        text-align: center;
        padding: 4px 6px;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropdown = document.querySelector('.account-dropdown');
    if (dropdown) {
        const btn = dropdown.querySelector('.account-dropdown-btn');
        if (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                dropdown.classList.toggle('is-open');
            });
        }
        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('is-open');
            }
        });
    }
});
</script>

<div class="page-heading" style="padding-top:10px; padding-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:20px;">
        <div>
            <span class="eyebrow">KATALOG GROSIR RESELLER</span>
            <h1 style="margin:6px 0 10px;">Semua Produk Camilan & Kue Kering</h1>
            <p style="color:var(--muted); font-size:14px; max-width:580px;">
                Camilan renyah dan kue kering khas Lintang Bakery dalam kemasan bal grosir. Khusus pemesanan online mitra reseller dengan minimal total <strong>100 bal</strong> (bisa di-mix minimal <strong>50 bal per varian</strong>, contoh 50/50).
            </p>
        </div>
        <div style="min-width:280px; flex:1; max-width:360px;">
            <input type="text" id="catalogSearch" placeholder="Cari nama camilan / kue..." style="width:100%; border-radius:99px; padding:10px 18px; border:1px solid var(--line); font-size:13px;" onkeyup="filterCatalog()">
        </div>
    </div>
</div>

<div class="product-grid" id="catalogGrid" style="margin-top:20px;">
    @forelse ($products as $product)
        @include('store.partials.product-card', ['product' => $product])
    @empty
        <div class="empty-state">Belum ada produk yang tersedia saat ini.</div>
    @endforelse
</div>

<div id="noSearchMatch" class="empty-state" style="display:none; margin-top:30px;">
    <h3>Tidak ada produk yang cocok</h3>
    <p>Coba gunakan kata kunci pencarian lainnya.</p>
</div>

<section class="feature-strip" style="margin-top:60px;">
    <div><strong>01</strong><h3>Bahan Berkualitas</h3><p>Renyah gurih tahan lama, dibuat higienis dengan resep tradisional pilihan.</p></div>
    <div><strong>02</strong><h3>Bisa Mix 50/50</h3><p>Minimal order total 100 bal, bisa campur minimal 50 bal per varian produk.</p></div>
    <div><strong>03</strong><h3>Kemasan Ekstra Aman</h3><p>Dilengkapi kardus tebal dan standar packing kargo agar produk tetap utuh saat sampai.</p></div>
</section>

<script>
function filterCatalog() {
    const q = document.getElementById('catalogSearch').value.toLowerCase().trim();
    const cards = document.querySelectorAll('#catalogGrid .product-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const title = card.querySelector('h3').textContent.toLowerCase();
        const desc = card.querySelector('p').textContent.toLowerCase();
        if (title.includes(q) || desc.includes(q)) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const noMatch = document.getElementById('noSearchMatch');
    if (noMatch) {
        noMatch.style.display = (visibleCount === 0) ? 'block' : 'none';
    }
}
</script>
@endsection
