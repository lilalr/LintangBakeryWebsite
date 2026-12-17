<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::orderBy('name')->paginate(12);

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('admin.products.form', ['product' => new Product]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validated($request);
        Product::create($payload);

        return redirect()
            ->route('admin.produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $payload = $this->validated($request, $product);
        $product->update($payload);

        return redirect()
            ->route('admin.produk.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deleteLocalImage($product->image);
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge([
            'cost_price' => $request->filled('cost_price') ? $request->input('cost_price') : 0,
            'stock' => $request->filled('stock') ? $request->input('stock') : ($product?->stock ?? 0),
            'min_stock' => $request->filled('min_stock') ? $request->input('min_stock') : ($product?->min_stock ?? 10),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:3000'],
            'price_per_bal' => ['required', 'integer', 'min:1'],
            'price_per_kg' => ['nullable', 'integer', 'min:1'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sales_channel' => ['nullable', 'in:online,offline,both'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'description.required' => 'Deskripsi produk wajib diisi.',
            'price_per_bal.required' => 'Harga jual per bal wajib diisi.',
            'price_per_bal.min' => 'Harga jual per bal minimal Rp 1.',
            'price_per_kg.min' => 'Harga jual per kg minimal Rp 1.',
            'cost_price.min' => 'Harga modal minimal 0.',
            'image.image' => 'File foto produk harus berupa gambar.',
            'image.mimes' => 'Format foto produk harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto produk maksimal 5 MB.',
            'stock.min' => 'Stok minimal 0.',
            'min_stock.min' => 'Batas stok minimum minimal 0.',
        ]);

        if ($request->hasFile('image')) {
            if ($product?->image) {
                $this->deleteLocalImage($product->image);
            }

            $data['image'] = $request->file('image')->store('products', 'public');
        } elseif ($product?->exists) {
            $data['image'] = $product->image;
        } else {
            $data['image'] = null;
        }

        $data['category'] = $data['category'] ?: 'Kue Kering';
        $data['sales_channel'] = $data['sales_channel'] ?: 'both';
        $data['price_per_kg'] = $request->filled('price_per_kg') ? (int) $request->input('price_per_kg') : null;
        $data['cost_price'] = $data['cost_price'] ?? 0;
        $data['stock'] = $data['stock'] ?? ($product?->stock ?? 0);
        $data['min_stock'] = $data['min_stock'] ?? ($product?->min_stock ?? 10);

        return $data;
    }

    private function deleteLocalImage(?string $image): void
    {
        if (! $image || Str::startsWith($image, ['http://', 'https://'])) {
            return;
        }

        $relativePath = Str::startsWith($image, ['storage/', '/storage/'])
            ? Str::after(ltrim($image, '/'), 'storage/')
            : ltrim($image, '/');

        Storage::disk('public')->delete($relativePath);
    }
}