@php
    $fallbackCardImg = '/images/products/kueTambang.jpg';
    $rawCardImg = trim((string) ($product->image ?? ''));

    if ($rawCardImg === '') {
        $cardImageSrc = $fallbackCardImg;
    } elseif (\Illuminate\Support\Str::startsWith($rawCardImg, ['http://', 'https://'])) {
        $cardImageSrc = $rawCardImg;
    } elseif (\Illuminate\Support\Str::startsWith($rawCardImg, ['storage/', '/storage/'])) {
        $cardImageSrc = asset(ltrim($rawCardImg, '/'));
    } elseif (\Illuminate\Support\Str::startsWith($rawCardImg, 'products/')) {
        $cardImageSrc = asset('storage/' . $rawCardImg);
    } else {
        $cardImageSrc = file_exists(public_path('storage/' . $rawCardImg))
            ? asset('storage/' . $rawCardImg)
            : asset(ltrim($rawCardImg, '/'));
    }
@endphp

<article
    class="product-card lb-product-card"
    onclick="if (!event.target.closest('form') && !event.target.closest('button') && !event.target.closest('a')) window.location='{{ route('store.product', $product) }}';"
    style="cursor: pointer;"
>
    {{-- PRODUCT IMAGE --}}
    <a
        href="{{ route('store.product', $product) }}"
        class="product-image lb-product-image"
    >
        <img
            src="{{ $cardImageSrc }}"
            alt="{{ $product->name }}"
            loading="lazy"
        >

        <span class="product-tag lb-product-tag">
            {{ $product->category }}
        </span>
    </a>

    {{-- PRODUCT INFORMATION --}}
    <div class="product-card-body lb-product-body">

        <div class="lb-product-meta">
            <span class="lb-minimum-order">
                Min. Mix 50 Bal
            </span>

            <span class="lb-product-type">
                Grosir Reseller
            </span>
        </div>

        <h3 class="lb-product-title">
            <a href="{{ route('store.product', $product) }}">
                {{ $product->name }}
            </a>
        </h3>

        <p class="lb-product-description">
            {{ \Illuminate\Support\Str::limit($product->description, 90) }}
        </p>

        {{-- PRICE AND CART --}}
        <div class="product-card-foot lb-product-footer">

            <div class="lb-price">
                <span class="lb-price-label">Harga grosir</span>

                <strong>
                    Rp {{ number_format($product->price_per_bal, 0, ',', '.') }}
                    <small>/ bal</small>
                </strong>
            </div>

            <form
                method="POST"
                action="{{ route('cart.store', $product) }}"
                class="lb-cart-form"
                onclick="event.stopPropagation();"
            >
                @csrf

                <div class="lb-qty-stepper" aria-label="Atur jumlah bal">
                    <button
                        type="button"
                        class="lb-qty-btn"
                        aria-label="Kurangi jumlah bal"
                        title="Kurangi jumlah bal"
                        onclick="lbStepQty(this, -1)"
                    >−</button>

                    <input
                        type="number"
                        name="quantity"
                        value="100"
                        min="100"
                        step="1"
                        class="lb-qty-input"
                        aria-label="Jumlah bal"
                        onchange="lbNormalizeQty(this)"
                    >

                    <button
                        type="button"
                        class="lb-qty-btn"
                        aria-label="Tambah jumlah bal"
                        title="Tambah jumlah bal"
                        onclick="lbStepQty(this, 1)"
                    >+</button>
                </div>

                <button
                    class="icon-button lb-add-cart"
                    type="submit"
                    aria-label="Tambah ke keranjang"
                    title="Tambah ke keranjang"
                >
                    <svg
                        width="19"
                        height="19"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 8H6"/>
                        <circle cx="10" cy="21" r="1"/>
                        <circle cx="19" cy="21" r="1"/>
                        <path d="M14 9v5"/>
                        <path d="M11.5 11.5h5"/>
                    </svg>
                </button>
            </form>

        </div>
    </div>
</article>

<script>
    if (typeof window.lbNormalizeQty !== 'function') {
        window.lbNormalizeQty = function (input) {
            if (!input) return;
            const minVal = parseInt(input.getAttribute('min') || '100', 10);
            const parsed = parseInt(input.value, 10);
            input.value = Number.isNaN(parsed) ? minVal : Math.max(minVal, parsed);
        };
    }

    if (typeof window.lbStepQty !== 'function') {
        window.lbStepQty = function (btn, delta) {
            const form = btn.closest('form');
            if (!form) return;
            const input = form.querySelector('input[name="quantity"]');
            if (!input) return;

            const minVal = parseInt(input.getAttribute('min') || '100', 10);
            const current = parseInt(input.value || minVal, 10);
            const baseVal = Number.isNaN(current) ? minVal : current;
            input.value = Math.max(minVal, baseVal + delta);
        };
    }

    if (!window.__lbCloseCartBtnGuard) {
        window.__lbCloseCartBtnGuard = true;

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('#closeCartDrawerBtn, [data-close-cart]');
            if (!btn) return;

            e.preventDefault();
            e.stopPropagation();

            if (typeof window.closeCartDrawer === 'function') {
                window.closeCartDrawer();
            }

            const drawer = document.getElementById('cartDrawer');
            const overlay = document.getElementById('cartDrawerOverlay');
            drawer?.classList.remove('active');
            overlay?.classList.remove('active');
            drawer?.setAttribute('aria-hidden', 'true');
            overlay?.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }, true);
    }
</script>

<style>
    /* PRODUCT CARD LINTANG BAKERY */
    .lb-product-card {
        background: #fff !important;
        border: 1px solid #eadfd4 !important;
        border-radius: 15px !important;
        overflow: hidden;
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        box-shadow: 0 3px 12px rgba(57, 37, 27, .035);
    }

    .lb-product-card:hover {
        transform: translateY(-5px);
        border-color: #d7b99f !important;
        box-shadow: 0 12px 28px rgba(57, 37, 27, .10);
    }

    .lb-product-image {
        position: relative;
        display: block;
        height: 205px;
        overflow: hidden;
        background: #f8f1e9;
    }

    .lb-product-image img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .45s ease;
    }

    .lb-product-card:hover .lb-product-image img {
        transform: scale(1.055);
    }

    .lb-product-tag {
        position: absolute;
        left: 13px;
        top: 13px;
        background: rgba(255, 255, 255, .95) !important;
        color: #70452d !important;
        border: 1px solid #eadfd4;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 10px;
        font-weight: 750;
        backdrop-filter: blur(6px);
    }

    .lb-product-body {
        padding: 17px !important;
    }

    .lb-product-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 7px;
        margin-bottom: 12px;
    }

    .lb-minimum-order {
        padding: 5px 8px;
        border-radius: 5px;
        background: #f8eee4;
        border: 1px solid #ead7c4;
        color: #805333;
        font-size: 9px;
        font-weight: 800;
        white-space: nowrap;
    }

    .lb-product-type {
        color: #9a8a7e;
        font-size: 10px;
        white-space: nowrap;
    }

    .lb-product-title {
        margin: 0 0 8px !important;
        font-family: Georgia, serif;
        font-size: 18px !important;
        line-height: 1.4;
        font-weight: 700;
        color: #39251b;
    }

    .lb-product-title a {
        color: inherit;
        text-decoration: none;
        transition: color .2s ease;
    }

    .lb-product-title a:hover {
        color: #a66e46;
    }

    .lb-product-description {
        min-height: 43px;
        margin: 0 0 17px !important;
        color: #87776b !important;
        font-size: 12px !important;
        line-height: 1.75;
    }

    .lb-product-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding-top: 13px;
        border-top: 1px solid #f0e8e0;
    }

    .lb-price {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .lb-price-label {
        color: #a18f81;
        font-size: 10px;
    }

    .lb-price strong {
        color: #70452d;
        font-size: 15px;
        font-weight: 800;
        white-space: nowrap;
    }

    .lb-price strong small {
        color: #9b8a7d;
        font-size: 10px;
        font-weight: 500;
    }

    .lb-cart-form {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 6px;
        margin: 0;
        flex-shrink: 0;
    }

    .lb-qty-stepper {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        border: 1px solid #e2d1c1;
        border-radius: 9px;
        background: #fdfaf6;
        overflow: hidden;
        height: 36px;
    }

    .lb-qty-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 100%;
        padding: 0 !important;
        border: none;
        background: transparent;
        color: #70452d;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s ease;
    }

    .lb-qty-btn:hover {
        background: #f3e6d8;
    }

    .lb-qty-input {
        width: 38px;
        height: 100%;
        padding: 0 2px;
        border: none;
        border-left: 1px solid #eadfd4;
        border-right: 1px solid #eadfd4;
        background: #fff;
        color: #39251b;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        -moz-appearance: textfield;
    }

    .lb-qty-input::-webkit-outer-spin-button,
    .lb-qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .lb-add-cart {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        border: none !important;
        border-radius: 9px !important;
        background: #70452d !important;
        color: #fff !important;
        cursor: pointer;
        transition: background .2s ease, transform .2s ease;
    }

    .lb-add-cart:hover {
        background: #39251b !important;
        transform: scale(1.05);
    }

    @media (max-width: 600px) {
        .lb-product-image {
            height: 175px;
        }

        .lb-product-body {
            padding: 13px !important;
        }

        .lb-product-title {
            font-size: 16px !important;
        }

        .lb-product-meta {
            flex-wrap: wrap;
        }

        .lb-price strong {
            font-size: 14px;
        }

        .lb-qty-stepper {
            height: 32px;
        }

        .lb-qty-btn {
            width: 22px;
        }

        .lb-qty-input {
            width: 32px;
            font-size: 11px;
        }

        .lb-add-cart {
            width: 32px;
            height: 32px;
        }
    }
</style>