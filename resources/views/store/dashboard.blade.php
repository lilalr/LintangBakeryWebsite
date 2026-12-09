@extends('layouts.store')

@section('title', 'Akun User · Lintang Bakery')

@section('content')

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
        transition: all 0.2s ease;
    }
    .account-dropdown-btn:hover {
        background: #faf5f0;
        border-color: #bcaaa4;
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

    /* 2. Rapikan Layout & Kartu Halaman Akun */
    .account-grid,
    .dashboard-grid {
        display: grid;
        grid-template-columns: minmax(320px, 380px) 1fr;
        gap: 24px;
        align-items: start;
        margin-top: 24px;
    }
    @media (max-width: 900px) {
        .account-grid,
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
    .account-grid .card,
    .account-grid .form-card,
    .dashboard-grid .card,
    .dashboard-grid .form-card {
        background: #ffffff;
        border: 1px solid #ebd9c7;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(92, 58, 33, 0.03);
    }
    .account-grid input:not([type="checkbox"]):not([type="radio"]),
    .account-grid textarea,
    .account-grid select,
    .dashboard-grid input:not([type="checkbox"]):not([type="radio"]),
    .dashboard-grid textarea,
    .dashboard-grid select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d7ccc8;
        border-radius: 9px;
        font-size: 14px;
        color: #3e2723;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .account-grid input:focus,
    .account-grid textarea:focus,
    .account-grid select:focus,
    .dashboard-grid input:focus,
    .dashboard-grid textarea:focus,
    .dashboard-grid select:focus {
        outline: none;
        border-color: #70452d;
        box-shadow: 0 0 0 3px rgba(112, 69, 45, 0.12);
    }
    .account-grid input[readonly],
    .account-grid input:disabled,
    .dashboard-grid input[readonly],
    .dashboard-grid input:disabled {
        background: #f6f2ed;
        color: #79685d;
        cursor: not-allowed;
    }
    .account-grid button[type="submit"],
    .dashboard-grid button[type="submit"] {
        background: #70452d;
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 11px 18px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.15s ease;
    }
    .account-grid button[type="submit"]:hover,
    .dashboard-grid button[type="submit"]:hover {
        background: #39251b;
    }
    .account-grid .empty-state,
    .dashboard-grid .empty-state {
        padding: 36px 24px;
        border: 1.5px dashed #e2d1c1;
        border-radius: 14px;
        background: #fdfaf6;
        text-align: center;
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

<section class="page-heading"><span class="eyebrow">AREA USER</span><h1>Halo, {{ auth()->user()->name }}</h1><p>Pantau pesanan dan perbarui informasi akun Anda.</p></section>
<div class="dashboard-grid">
    <section class="form-card">
        <div class="section-head compact"><div><span class="eyebrow">INFORMASI AKUN</span><h2>Profil saya</h2></div></div>
        <form method="post" action="{{ route('buyer.profile.update') }}" class="stack-form">@csrf @method('PUT')
            <label>Nama lengkap<input name="name" value="{{ old('name', auth()->user()->name) }}" required></label>
            <label>Email<input type="email" value="{{ auth()->user()->email }}" disabled></label>
            <label>No. telepon<input type="tel" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required maxlength="15" pattern="[0-9]{10,15}" inputmode="numeric" title="Nomor telepon 10-15 digit angka" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)"></label>
            <label>Alamat<textarea name="address" rows="3" required>{{ old('address', auth()->user()->address) }}</textarea></label>
            <button class="button button-light" type="submit">Simpan profil</button>
        </form>
    </section>
    <section>
        <div class="section-head compact"><div><span class="eyebrow">RIWAYAT</span><h2>Pesanan saya</h2></div></div>
        @forelse ($orders as $order)
            <article class="order-card" style="transition: transform .15s ease, box-shadow .15s ease;">
                <div class="order-card-head">
                    <div>
                        <strong>{{ $order->code }}</strong>
                        <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <span class="status-pill">{{ $order->status }}</span>
                </div>
                <p style="margin: 8px 0; color: #4e3e34; font-size: 13px;">{{ $order->items->pluck('name')->join(', ') }}</p>
                <div class="order-card-foot" style="flex-wrap: wrap; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--line); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong style="color: var(--brown-dark); font-size: 13.5px;">Total: Rp {{ number_format($order->total + $order->shipping_cost, 0, ',', '.') }}</strong>
                        @if ($order->payment_type === 'dp')
                            <small style="display:block; color:#92400e; font-size:11px; font-weight:600;">
                                DP: Rp {{ number_format($order->dp, 0, ',', '.') }} · Sisa: Rp {{ number_format($order->remaining, 0, ',', '.') }}
                                @if ($order->settlement_status === 'Menunggu Verifikasi Admin')
                                    <span style="color:#2563eb;">(Pelunasan Diunggah)</span>
                                @endif
                            </small>
                        @else
                            <small style="display:block; color:#15803d; font-size:11px; font-weight:600;">Pembayaran Lunas</small>
                        @endif
                    </div>
                    <a href="{{ route('buyer.orders.show', $order) }}" class="button button-small" style="font-size: 11.5px; padding: 6px 12px; text-decoration: none;">Lihat Detail & Tracking →</a>
                </div>
            </article>
        @empty
            <div class="empty-state small-empty"><p>Belum ada pesanan.</p><a class="text-link" href="{{ route('store.products') }}">Mulai belanja →</a></div>
        @endforelse
    </section>
</div>
@endsection
