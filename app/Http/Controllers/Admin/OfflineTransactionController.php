<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfflineTransaction;
use App\Models\Product;
use App\Models\StockMutation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OfflineTransactionController extends Controller
{
    public const KG_PER_BAL = 3;

    public function index(): View
    {
        $products = Product::whereIn('sales_channel', ['offline', 'both'])->orderBy('name')->get();

        return view('admin.transactions.index', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['nullable', 'string', 'max:160'],
            'date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,qris,qris-tf,edc'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:10000'],
            'items.*.unit' => ['nullable', 'in:bal,kg'],
            'product_id' => ['required_without:items', 'nullable', 'exists:products,id'],
            'quantity' => ['required_without:items', 'nullable', 'integer', 'min:1', 'max:10000'],
            'unit' => ['nullable', 'in:bal,kg'],
        ]);

        $rawItems = $validated['items'] ?? [
            [
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'],
                'unit' => $validated['unit'] ?? 'bal',
            ],
        ];

        $transaction = DB::transaction(function () use ($validated, $rawItems): OfflineTransaction {
            $total = 0;
            $totalHpp = 0.0;
            $itemRows = [];
            $requiredBalByProduct = [];

            foreach ($rawItems as $raw) {
                $product = Product::query()->lockForUpdate()->findOrFail($raw['product_id']);
                abort_unless(in_array($product->sales_channel, ['offline', 'both'], true), 422, 'Produk '.$product->name.' tidak tersedia untuk transaksi offline.');

                $unit = ($raw['unit'] ?? 'bal') === 'kg' ? 'kg' : 'bal';
                $qty = (int) $raw['quantity'];

                if ($unit === 'kg') {
                    $pricePerKg = $product->effectivePricePerKg();
                    $fullBals = intdiv($qty, self::KG_PER_BAL);
                    $remKg = $qty % self::KG_PER_BAL;
                    $subtotal = ($fullBals * (int) $product->price_per_bal) + ($remKg * $pricePerKg);
                    $unitPrice = $qty > 0 ? (int) round($subtotal / $qty) : $pricePerKg;
                    $costPerUnit = (float) $product->cost_price / self::KG_PER_BAL;
                    $requiredBalByProduct[$product->id] = ($requiredBalByProduct[$product->id] ?? 0) + ($qty / self::KG_PER_BAL);
                } else {
                    $unitPrice = (int) $product->price_per_bal;
                    $costPerUnit = (float) $product->cost_price;
                    $requiredBalByProduct[$product->id] = ($requiredBalByProduct[$product->id] ?? 0) + $qty;
                    $subtotal = $unitPrice * $qty;
                }
                $hpp = $costPerUnit * $qty;

                $total += $subtotal;
                $totalHpp += $hpp;

                $itemRows[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit' => $unit,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'cost_price' => $costPerUnit,
                ];
            }

            $stockDeductionByProduct = [];
            foreach ($requiredBalByProduct as $productId => $balFloat) {
                $balToDeduct = (int) ceil($balFloat - 1e-9);
                $product = Product::query()->lockForUpdate()->findOrFail($productId);
                abort_if($product->stock < $balToDeduct, 422, 'Stok produk '.$product->name.' tidak mencukupi (sisa: '.$product->stock.' bal, dibutuhkan: '.$balToDeduct.' bal).');
                $stockDeductionByProduct[$productId] = $balToDeduct;
            }

            $buyerName = ! empty(trim($validated['buyer_name'] ?? '')) ? trim($validated['buyer_name']) : '-';

            $transaction = OfflineTransaction::create([
                'buyer_name' => $buyerName,
                'date' => $validated['date'],
                'total' => $total,
                'total_hpp' => $totalHpp,
                'total_laba' => $total - $totalHpp,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($itemRows as $row) {
                $product = $row['product'];
                $unitLabel = $row['unit'] === 'kg' ? 'kg' : 'bal';
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'name' => $product->name.' ('.$unitLabel.')',
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $row['subtotal'],
                    'harga_modal_at_purchase' => $row['cost_price'],
                    'harga_jual_at_purchase' => $row['unit_price'],
                ]);
            }

            foreach ($stockDeductionByProduct as $productId => $balToDeduct) {
                if ($balToDeduct <= 0) {
                    continue;
                }
                $product = Product::query()->lockForUpdate()->findOrFail($productId);
                $product->decrement('stock', $balToDeduct);

                StockMutation::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'admin_name' => auth()->user()?->name ?? 'Kasir',
                    'type' => 'out',
                    'quantity' => $balToDeduct,
                    'balance' => $product->fresh()->stock,
                    'reason' => 'Penjualan offline',
                    'reference_number' => 'TRX-'.str_pad($transaction->id, 4, '0', STR_PAD_LEFT),
                    'mutation_date' => $validated['date'],
                    'notes' => ($buyerName !== '-' ? 'Pembeli: '.$buyerName.' ' : '').(! empty($validated['notes']) ? '('.$validated['notes'].')' : ''),
                ]);
            }

            return $transaction;
        });

        return back()
            ->with('success', 'Transaksi kasir berhasil disimpan.')
            ->with('trx_success', [
                'id' => $transaction->id,
                'code' => 'TRX-'.str_pad($transaction->id, 4, '0', STR_PAD_LEFT),
                'total' => $transaction->total,
                'buyer' => $transaction->buyer_name,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? '',
            ]);
    }

    public function receipt(OfflineTransaction $transaction): View
    {
        $transaction->load('items.product');

        return view('admin.transactions.receipt', compact('transaction'));
    }
}
