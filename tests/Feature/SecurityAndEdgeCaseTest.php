<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityAndEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limits_repeated_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'reseller@example.test',
            'role' => 'buyer',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'reseller@example.test',
                'password' => 'salah-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'reseller@example.test',
            'password' => 'salah-password',
        ])->assertTooManyRequests();
    }

    public function test_buyer_cannot_view_or_upload_settlement_for_another_buyers_order(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'buyer']);
        $intruder = User::factory()->create(['role' => 'buyer']);

        $order = Order::create([
            'code' => 'ONL-9001',
            'user_id' => $owner->id,
            'buyer' => $owner->name,
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 1',
            'city' => 'Kab. Ciamis',
            'province' => 'Jawa Barat',
            'total' => 7500000,
            'dp' => 4875000,
            'remaining' => 3625000,
            'payment_type' => 'dp',
            'payment_method' => 'bank_transfer',
            'status' => 'Sedang Diproduksi',
            'shipping_cost' => 1000000,
        ]);

        $this->actingAs($intruder)
            ->get(route('buyer.orders.show', $order))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post(route('buyer.orders.settlement', $order), [
                'payment_proof' => UploadedFile::fake()->image('pelunasan.jpg'),
                'payment_method' => 'bank_transfer',
            ])
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function adminRouteProvider(): array
    {
        return [
            'dashboard' => ['/admin'],
            'products' => ['/admin/produk'],
            'orders' => ['/admin/pesanan'],
            'stock' => ['/admin/stok'],
            'stock card' => ['/admin/stok/kartu'],
            'offline transactions' => ['/admin/transaksi-offline'],
            'customers' => ['/admin/pelanggan'],
            'reports' => ['/admin/laporan'],
        ];
    }

    #[DataProvider('adminRouteProvider')]
    public function test_unprivileged_roles_are_refused_across_admin_endpoints(string $uri): void
    {
        $this->get($uri)->assertRedirect('/masuk');

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get($uri)->assertForbidden();
    }

    public function test_registration_ignores_injected_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Reseller Baru',
            'email' => 'RESELLER.INJECT@EXAMPLE.TEST',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 10, Ciamis',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
        ])->assertRedirect(route('buyer.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'reseller.inject@example.test',
            'role' => 'buyer',
        ]);
    }

    public function test_checkout_rejects_non_image_payment_proof_upload(): void
    {
        Storage::fake('public');

        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = Product::create([
            'name' => 'Tambang Besar',
            'category' => 'Kue Kering Tradisional',
            'description' => 'Kue tambang 3 kg/bal.',
            'price_per_bal' => 75000,
            'cost_price' => 50000,
            'sales_channel' => 'both',
            'stock' => 200,
        ]);

        $this->actingAs($buyer)->post(route('cart.store', $product), ['quantity' => 100]);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'buyer' => 'Pembeli Uji Upload',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 38, Ciamis',
            'city' => 'Kab. Ciamis',
            'province' => 'Jawa Barat',
            'payment_type' => 'full',
            'payment_method' => 'bank_transfer',
            'payment_proof' => UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php'),
        ])->assertSessionHasErrors('payment_proof');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_xss_payloads_in_product_and_customer_fields_are_escaped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payload = '<script>alert("xss")</script>';

        $product = Product::create([
            'name' => 'Kue '.$payload,
            'category' => 'Kue Kering',
            'description' => 'Deskripsi '.$payload,
            'price_per_bal' => 75000,
            'cost_price' => 50000,
            'sales_channel' => 'both',
            'stock' => 100,
        ]);

        User::factory()->create([
            'name' => 'Pelanggan '.$payload,
            'role' => 'buyer',
            'address' => 'Alamat '.$payload,
        ]);

        $storeHtml = $this->get(route('store.product', $product))->assertOk()->getContent();
        $this->assertStringContainsString('&lt;script&gt;alert(', (string) $storeHtml);
        $this->assertStringNotContainsString($payload, (string) $storeHtml);

        $customersHtml = $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk()->getContent();
        $this->assertStringContainsString('&lt;script&gt;alert(', (string) $customersHtml);
        $this->assertStringNotContainsString($payload, (string) $customersHtml);
    }

    public function test_report_csv_export_neutralizes_excel_formula_injection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = Product::create([
            'name' => '=HYPERLINK("http://evil.test","Klik")',
            'category' => 'Kue Kering',
            'description' => 'Produk uji formula',
            'price_per_bal' => 75000,
            'cost_price' => 50000,
            'sales_channel' => 'both',
            'stock' => 100,
        ]);

        $order = Order::create([
            'code' => 'ONL-8888',
            'user_id' => $buyer->id,
            'buyer' => '=SUM(A1:A2)',
            'phone' => '+628123456789',
            'address' => 'Ciamis',
            'city' => 'Kab. Ciamis',
            'province' => 'Jawa Barat',
            'total' => 7500000,
            'dp' => 8500000,
            'remaining' => 0,
            'payment_type' => 'full',
            'payment_method' => 'bank_transfer',
            'status' => 'Selesai/Lunas',
            'shipping_cost' => 1000000,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'name' => $product->name,
            'quantity' => 100,
            'unit_price' => 75000,
            'subtotal' => 7500000,
            'harga_modal_at_purchase' => 50000,
            'harga_jual_at_purchase' => 75000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'period' => now()->format('Y-m'),
            'search_buyer' => '=SUM',
        ]))->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString("'+628123456789", $csv);
        $this->assertStringContainsString("'=HYPERLINK(", $csv);
    }

    public function test_stock_card_excel_export_neutralizes_formula_injection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create([
            'name' => '=CMD|calc',
            'category' => 'Kue Kering',
            'description' => 'Produk uji stok',
            'price_per_bal' => 75000,
            'cost_price' => 50000,
            'sales_channel' => 'both',
            'stock' => 50,
        ]);

        StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'date' => now()->toDateString(),
            'type' => 'Masuk',
            'quantity' => 50,
            'reason' => 'Produksi',
            'note' => '@SUM(1+1)',
            'reference' => '+REF-01',
            'admin_name' => 'Admin',
            'balance' => 50,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.stock.card.export', [
            'product_id' => $product->id,
        ]))->assertOk();

        $xls = $response->streamedContent();
        $this->assertStringContainsString('&#039;=CMD|calc', $xls);
        $this->assertStringContainsString('&#039;@SUM(1+1)', $xls);
        $this->assertStringContainsString('&#039;+REF-01', $xls);
    }

    public function test_admin_order_and_report_filters_reject_invalid_and_reversed_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['start_date' => '2026-02-31']))
            ->assertSessionHasErrors('start_date');

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['start_date' => '2026-11-30', 'end_date' => '2026-11-01']))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['start_date' => '2026-11-30', 'end_date' => '2026-11-01']))
            ->assertUnprocessable();
    }

    public function test_search_inputs_handle_sql_injection_and_special_characters_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Reseller Aman']);

        $payloads = [
            "' OR '1'='1",
            '%; DROP TABLE users; --',
            '🍜😂\\_%',
            str_repeat('a', 160),
        ];

        foreach ($payloads as $payload) {
            $this->actingAs($admin)
                ->get(route('admin.customers.index', ['search' => $payload]))
                ->assertOk();

            $this->actingAs($admin)
                ->get(route('admin.reports.index', ['search_buyer' => $payload]))
                ->assertOk();
        }

        $this->assertDatabaseHas('users', ['id' => $buyer->id, 'name' => 'Reseller Aman']);
    }

    public function test_buyer_login_redirects_to_home_and_logout_invalidates_session(): void
    {
        $buyer = User::factory()->create([
            'email' => 'pembeli@example.test',
            'role' => 'buyer',
        ]);

        $this->post(route('login.store'), [
            'email' => 'PEMBELI@EXAMPLE.TEST',
            'password' => 'password',
        ])->assertRedirect(route('store.home'));

        $this->assertAuthenticatedAs($buyer);

        $this->post(route('logout'))->assertRedirect(route('store.home'));
        $this->assertGuest();

        $this->get(route('buyer.dashboard'))->assertRedirect(route('login'));
    }
}
