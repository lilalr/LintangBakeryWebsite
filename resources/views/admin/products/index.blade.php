@extends('layouts.admin')

@section('title', 'Manajemen Produk')
@section('section', 'Produk')

@section('content')
@php
    $fallbackImage = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&q=80';

    $resolveProductImage = function (?string $image) use ($fallbackImage): string {
        if (! $image) {
            return $fallbackImage;
        }
        if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }
        if (\Illuminate\Support\Str::startsWith($image, ['storage/', '/storage/'])) {
            return asset(ltrim($image, '/'));
        }
        if (\Illuminate\Support\Str::startsWith($image, 'products/')) {
            return asset('storage/' . $image);
        }

        return file_exists(public_path('storage/' . $image))
            ? asset('storage/' . $image)
            : asset(ltrim($image, '/'));
    };
@endphp

<div class="content-heading">
    <div>
        <span class="eyebrow">KATALOG TOKO</span>
        <h1>Manajemen produk</h1>
        <p>Katalog master produk dan harga jual.</p>
    </div>
    <a class="button" href="{{ route('admin.produk.create') }}" style="display: inline-flex; align-items: center; gap: 6px;">
        <svg style="width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2.2;" viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        <span>Tambah produk</span>
    </a>
</div>

<section class="panel">
    <div class="table-scroll">
        <table class="products-table">
            <thead>
                <tr>
                    <th style="width: 55%;">Produk</th>
                    <th style="width: 25%;">Harga Jual (Bal &amp; Kg)</th>
                    <th style="width: 20%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>
                        <div class="table-product">
                            <img src="{{ $resolveProductImage($product->image) }}" alt="{{ $product->name }}">
                            <div>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ \Illuminate\Support\Str::limit($product->description, 70) }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @php $pricePerKg = $product->effectivePricePerKg(); @endphp
                        <strong style="color: var(--brown); font-size: 14px; display: block;">Rp {{ number_format($product->price_per_bal, 0, ',', '.') }} / bal</strong>
                        <small style="color: var(--muted); font-size: 12px;">Rp {{ number_format($pricePerKg, 0, ',', '.') }} / kg (1 bal = 3 kg)</small>
                    </td>
                    <td>
                        <div class="action-row">
                            <a class="button button-small button-light" href="{{ route('admin.produk.edit', $product) }}">Edit</a>
                            <form method="post" action="{{ route('admin.produk.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="button button-small button-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="table-empty">Belum ada produk. Tambahkan produk pertama.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $products->links() }}</div>
</section>
@endsection