@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('section', 'Produk')

@section('content')
@php
    $resolveImageUrl = function (?string $image): ?string {
        if (! $image) {
            return null;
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

    $currentImageUrl = $product->exists ? $resolveImageUrl($product->image) : null;
@endphp

<div class="content-heading">
    <div>
        <span class="eyebrow">KATALOG TOKO</span>
        <h1>{{ $product->exists ? 'Edit produk' : 'Tambah produk' }}</h1>
        <p>Isi informasi produk yang akan ditampilkan di katalog toko.</p>
    </div>
    <a class="button button-light" href="{{ route('admin.produk.index') }}" style="display: inline-flex; align-items: center; gap: 6px;">
        <svg style="width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2.2;" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
        <span>Kembali</span>
    </a>
</div>

<section class="form-card admin-form-card">
    <form
        method="post"
        action="{{ $product->exists ? route('admin.produk.update', $product) : route('admin.produk.store') }}"
        enctype="multipart/form-data"
        class="stack-form"
    >
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <input type="hidden" name="category" value="{{ old('category', $product->category ?: 'Kue Kering') }}">
        <input type="hidden" name="sales_channel" value="{{ old('sales_channel', $product->sales_channel ?: 'both') }}">
        <input type="hidden" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}">

        <label>
            Nama produk
            <input name="name" value="{{ old('name', $product->name) }}" placeholder="Contoh: Kastengel Keju Edam" required maxlength="160">
        </label>

        <label>
            Deskripsi produk
            <textarea name="description" rows="4" placeholder="Jelaskan keistimewaan kue..." required>{{ old('description', $product->description) }}</textarea>
        </label>

        <label>
            Harga jual per bal (Rp) — 1 bal = 3 kg
            <input type="number" id="pricePerBalInput" name="price_per_bal" min="1" value="{{ old('price_per_bal', $product->price_per_bal) }}" placeholder="Contoh: 95000" required>
        </label>

        <label>
            Harga jual per kg (Rp) — opsional, dipakai jika beli 1–2 kg
            <input type="number" id="pricePerKgInput" name="price_per_kg" min="1" value="{{ old('price_per_kg', $product->price_per_kg) }}" placeholder="Contoh: 32000 (kosongkan = otomatis dibagi 3)">
            <small style="display: block; margin-top: 4px; color: #6b7280;">
                Jika pembeli membeli <strong>3 kg</strong> (atau kelipatannya), total otomatis mengikuti <strong>harga per bal</strong>.
            </small>
        </label>

        <label>
            Foto produk (File lokal)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/jpg">
            <small style="display: block; margin-top: 4px; color: #6b7280;">
                Format: JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB.
            </small>
        </label>

        @if ($currentImageUrl)
            <div style="margin-bottom: 12px;">
                <span style="display: block; font-size: 0.875rem; margin-bottom: 6px;">Foto saat ini:</span>
                <img
                    src="{{ $currentImageUrl }}"
                    alt="{{ $product->name }}"
                    style="max-width: 180px; height: auto; border-radius: 8px; border: 1px solid #e5e7eb;"
                >
            </div>
        @endif

        <input type="hidden" name="stock" value="{{ old('stock', $product->stock ?? 0) }}">
        <input type="hidden" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 10) }}">

        <button class="button" type="submit">{{ $product->exists ? 'Simpan perubahan' : 'Tambah produk' }}</button>
    </form>
</section>
@endsection