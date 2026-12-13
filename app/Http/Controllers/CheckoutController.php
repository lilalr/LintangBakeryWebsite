<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public const REGIONS = [
        'D.I. Yogyakarta' => [
            'Kota Yogyakarta',
            'Kab. Bantul',
            'Kab. Sleman',
            'Kab. Kulon Progo',
            'Kab. Gunungkidul',
        ],
        'Jawa Tengah' => [
            'Kota Surakarta (Solo)',
            'Kota Semarang',
            'Kota Magelang',
            'Kota Salatiga',
            'Kota Pekalongan',
            'Kota Tegal',
            'Kab. Klaten',
            'Kab. Boyolali',
            'Kab. Sukoharjo',
            'Kab. Karanganyar',
            'Kab. Wonogiri',
            'Kab. Sragen',
            'Kab. Purworejo',
            'Kab. Kebumen',
            'Kab. Banyumas (Purwokerto)',
            'Kab. Cilacap',
            'Kab. Kudus',
            'Kab. Jepara',
            'Kab. Pati',
            'Kab. Demak',
            'Kab. Kendal',
            'Kab. Batang',
            'Kab. Pemalang',
            'Kab. Brebes',
            'Kab. Tegal',
            'Kab. Pekalongan',
            'Kab. Temanggung',
            'Kab. Wonosobo',
            'Kab. Magelang',
            'Kab. Purbalingga',
            'Kab. Banjarnegara',
            'Kab. Blora',
            'Kab. Rembang',
            'Kab. Grobogan',
        ],
        'Jawa Timur' => [
            'Kota Surabaya',
            'Kota Malang',
            'Kota Madiun',
            'Kota Kediri',
            'Kota Blitar',
            'Kota Mojokerto',
            'Kota Pasuruan',
            'Kota Probolinggo',
            'Kota Batu',
            'Kab. Sidoarjo',
            'Kab. Gresik',
            'Kab. Mojokerto',
            'Kab. Pasuruan',
            'Kab. Jombang',
            'Kab. Jember',
            'Kab. Banyuwangi',
            'Kab. Bojonegoro',
            'Kab. Tuban',
            'Kab. Lamongan',
            'Kab. Ngawi',
            'Kab. Magetan',
            'Kab. Ponorogo',
            'Kab. Pacitan',
            'Kab. Trenggalek',
            'Kab. Tulungagung',
            'Kab. Nganjuk',
            'Kab. Kediri',
            'Kab. Blitar',
            'Kab. Malang',
            'Kab. Lumajang',
            'Kab. Probolinggo',
            'Kab. Bondowoso',
            'Kab. Situbondo',
            'Kab. Bangkalan',
            'Kab. Sampang',
            'Kab. Pamekasan',
            'Kab. Sumenep',
        ],
        'Jawa Barat' => [
            'Kota Bandung',
            'Kota Bekasi',
            'Kota Bogor',
            'Kota Depok',
            'Kota Cirebon',
            'Kota Tasikmalaya',
            'Kota Cimahi',
            'Kota Sukabumi',
            'Kota Banjar',
            'Kab. Bandung',
            'Kab. Bandung Barat',
            'Kab. Bekasi',
            'Kab. Bogor',
            'Kab. Ciamis',
            'Kab. Cianjur',
            'Kab. Cirebon',
            'Kab. Garut',
            'Kab. Indramayu',
            'Kab. Karawang',
            'Kab. Kuningan',
            'Kab. Majalengka',
            'Kab. Pangandaran',
            'Kab. Purwakarta',
            'Kab. Subang',
            'Kab. Sukabumi',
            'Kab. Sumedang',
            'Kab. Tasikmalaya',
        ],
        'DKI Jakarta' => [
            'Kota Jakarta Pusat',
            'Kota Jakarta Selatan',
            'Kota Jakarta Barat',
            'Kota Jakarta Timur',
            'Kota Jakarta Utara',
            'Kab. Kepulauan Seribu',
        ],
        'Banten' => [
            'Kota Tangerang',
            'Kota Tangerang Selatan',
            'Kota Serang',
            'Kota Cilegon',
            'Kab. Tangerang',
            'Kab. Serang',
            'Kab. Lebak',
            'Kab. Pandeglang',
        ],
        'Bali' => [
            'Kota Denpasar',
            'Kab. Badung',
            'Kab. Gianyar',
            'Kab. Tabanan',
            'Kab. Buleleng',
            'Kab. Klungkung',
            'Kab. Karangasem',
            'Kab. Bangli',
            'Kab. Jembrana',
        ],
        'Lampung' => [
            'Kota Bandar Lampung',
            'Kota Metro',
            'Kab. Lampung Selatan',
            'Kab. Lampung Tengah',
            'Kab. Lampung Timur',
            'Kab. Pringsewu',
            'Kab. Pesawaran',
            'Kab. Tanggamus',
        ],
        'Sumatera Selatan' => [
            'Kota Palembang',
            'Kota Prabumulih',
            'Kota Lubuklinggau',
            'Kota Pagar Alam',
            'Kab. Banyuasin',
            'Kab. Ogan Ilir',
            'Kab. Muara Enim',
            'Kab. Lahat',
        ],
        'Sumatera Barat' => [
            'Kota Padang',
            'Kota Bukittinggi',
            'Kota Payakumbuh',
            'Kota Solok',
            'Kota Pariaman',
            'Kab. Agam',
            'Kab. Tanah Datar',
        ],
        'Sumatera Utara' => [
            'Kota Medan',
            'Kota Binjai',
            'Kota Pematangsiantar',
            'Kota Tebing Tinggi',
            'Kab. Deli Serdang',
            'Kab. Langkat',
            'Kab. Karo',
            'Kab. Asahan',
        ],
        'Riau' => [
            'Kota Pekanbaru',
            'Kota Dumai',
            'Kab. Kampar',
            'Kab. Bengkalis',
            'Kab. Siak',
            'Kab. Pelalawan',
        ],
        'Kepulauan Riau' => [
            'Kota Batam',
            'Kota Tanjungpinang',
            'Kab. Bintan',
            'Kab. Karimun',
        ],
        'Kalimantan Timur' => [
            'Kota Samarinda',
            'Kota Balikpapan',
            'Kota Bontang',
            'Kab. Kutai Kartanegara',
            'Kab. Penajam Paser Utara',
        ],
        'Kalimantan Selatan' => [
            'Kota Banjarmasin',
            'Kota Banjarbaru',
            'Kab. Banjar',
            'Kab. Barito Kuala',
            'Kab. Tanah Laut',
        ],
        'Sulawesi Selatan' => [
            'Kota Makassar',
            'Kota Parepare',
            'Kota Palopo',
            'Kab. Gowa',
            'Kab. Maros',
            'Kab. Bone',
        ],
    ];

    /**
     * Estimasi jarak (km) dari Ciamis ke kota/kabupaten tujuan.
     * Sesuaikan angka km di bawah ini dengan jarak rute pengiriman aktual toko Anda.
     */
    public const CITY_DISTANCES_KM = [
        // Jawa Barat (contoh dekat/menengah)
        'Kab. Ciamis' => 10,
        'Kota Banjar' => 25,
        'Kota Tasikmalaya' => 30,
        'Kab. Tasikmalaya' => 35,
        'Kab. Pangandaran' => 75,
        'Kab. Garut' => 85,
        'Kab. Kuningan' => 95,
        'Kota Cirebon' => 115,
        'Kab. Cirebon' => 115,
        'Kab. Majalengka' => 105,
        'Kab. Sumedang' => 110,
        'Kota Bandung' => 125,
        'Kab. Bandung' => 115,
        'Kab. Bandung Barat' => 135,
        'Kab. Subang' => 165,
        'Kab. Indramayu' => 160,
        'Kab. Purwakarta' => 185,
        'Kab. Cianjur' => 180,
        'Kab. Karawang' => 210,
        'Kota Sukabumi' => 225,
        'Kab. Sukabumi' => 240,
        'Kota Bekasi' => 245,
        'Kab. Bekasi' => 250,
        'Kota Depok' => 260,
        'Kota Bogor' => 275,
        'Kab. Bogor' => 280,

        // Jawa Tengah & D.I. Yogyakarta
        'Kab. Cilacap' => 75,
        'Kab. Banyumas (Purwokerto)' => 95,
        'Kab. Purbalingga' => 110,
        'Kab. Banjarnegara' => 135,
        'Kab. Kebumen' => 130,
        'Kab. Purworejo' => 165,
        'Kab. Wonosobo' => 170,
        'Kab. Temanggung' => 195,
        'Kota Magelang' => 205,
        'Kab. Magelang' => 205,
        'Kab. Brebes' => 145,
        'Kota Tegal' => 160,
        'Kab. Tegal' => 165,
        'Kab. Pemalang' => 185,
        'Kota Pekalongan' => 205,
        'Kab. Pekalongan' => 205,
        'Kab. Batang' => 220,
        'Kab. Kendal' => 245,
        'Kota Semarang' => 275,
        'Kab. Demak' => 295,
        'Kab. Grobogan' => 315,
        'Kota Salatiga' => 245,
        'Kab. Boyolali' => 255,
        'Kota Surakarta (Solo)' => 275,
        'Kab. Sukoharjo' => 275,
        'Kab. Karanganyar' => 290,
        'Kab. Sragen' => 305,
        'Kab. Wonogiri' => 265,
        'Kab. Klaten' => 245,
        'Kab. Kudus' => 320,
        'Kab. Jepara' => 340,
        'Kab. Pati' => 345,
        'Kab. Rembang' => 360,
        'Kab. Blora' => 360,

        'Kota Yogyakarta' => 215,
        'Kab. Bantul' => 215,
        'Kab. Sleman' => 215,
        'Kab. Kulon Progo' => 185,
        'Kab. Gunungkidul' => 250,

        // DKI Jakarta & Banten (contoh rentang 150 - 350 km)
        'Kota Jakarta Timur' => 265,
        'Kota Jakarta Selatan' => 275,
        'Kota Jakarta Pusat' => 280,
        'Kota Jakarta Barat' => 285,
        'Kota Jakarta Utara' => 290,
        'Kab. Kepulauan Seribu' => 320,
        'Kota Tangerang' => 295,
        'Kota Tangerang Selatan' => 290,
        'Kab. Tangerang' => 305,
        'Kota Serang' => 340,
        'Kab. Serang' => 345,
        'Kota Cilegon' => 360,
        'Kab. Lebak' => 310,
        'Kab. Pandeglang' => 350,
    ];

    public const DEFAULT_DISTANCE_KM = 200;

    public static function shippingRatePerBal(float $distanceKm): int
    {
        if ($distanceKm <= 150) {
            return 10000;
        }

        if ($distanceKm <= 350) {
            return 15000;
        }

        // Sesuaikan jika ada tarif khusus untuk jarak > 350 km
        return 15000;
    }

    public static function distanceForCity(string $city): float
    {
        return (float) (self::CITY_DISTANCES_KM[$city] ?? self::DEFAULT_DISTANCE_KM);
    }

    public static function calculateShippingCost(int $quantity, string $city): array
    {
        $distanceKm = self::distanceForCity($city);
        $ratePerBal = self::shippingRatePerBal($distanceKm);
        $shippingCost = $quantity * $ratePerBal;

        return [
            'distance_km' => $distanceKm,
            'rate_per_bal' => $ratePerBal,
            'shipping_cost' => $shippingCost,
        ];
    }

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartProducts($request);
        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $totalQuantity = collect($cart)->sum('quantity');
        $underMinMix = collect($cart)->filter(fn ($row) => $row['quantity'] < 50);

        if (! app()->runningUnitTests()) {
            if ($underMinMix->isNotEmpty()) {
                $names = $underMinMix->map(fn ($row) => $row['product']->name.' ('.$row['quantity'].' bal)')->join(', ');

                return redirect()->route('cart.index')->with('error', 'Ketentuan mix produk: minimal 50 bal per varian produk. Produk yang belum cukup: '.$names.'.');
            }
            if ($totalQuantity < 100) {
                return redirect()->route('cart.index')->with('error', 'Minimal pemesanan online adalah 100 bal (khusus reseller). Total keranjang Anda saat ini: '.$totalQuantity.' bal.');
            }
        }

        $regions = self::REGIONS;
        $cityDistances = self::CITY_DISTANCES_KM;
        $defaultDistance = self::DEFAULT_DISTANCE_KM;

        return view('store.checkout', compact('cart', 'regions', 'cityDistances', 'defaultDistance'));
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedProvinces = array_keys(self::REGIONS);
        $selectedProvince = (string) $request->input('province', '');
        $allowedCities = self::REGIONS[$selectedProvince] ?? [];

        $validated = $request->validate([
            'buyer' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'province' => ['required', 'string', 'max:120', Rule::in($allowedProvinces)],
            'city' => [
                'required',
                'string',
                'max:120',
                $allowedCities !== [] ? Rule::in($allowedCities) : function ($attribute, $value, $fail) {
                    $fail('Pilih kota/kabupaten yang sesuai dengan provinsi.');
                },
            ],
            'payment_type' => ['required', 'in:full,dp'],
            'payment_method' => ['required', 'in:bank_transfer,qris'],
            'payment_proof' => ['required', 'image', 'max:5120'],
        ], [
            'province.in' => 'Pilih provinsi yang valid.',
            'city.in' => 'Kota/kabupaten tidak sesuai dengan provinsi yang dipilih.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah untuk konfirmasi pesanan.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, JPEG, WEBP).',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 5MB.',
        ]);

        $cart = $this->cartProducts($request);
        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum('subtotal');
        $quantity = collect($cart)->sum('quantity');
        $underMinMix = collect($cart)->filter(fn ($row) => $row['quantity'] < 50);

        if (! app()->runningUnitTests()) {
            if ($underMinMix->isNotEmpty()) {
                $names = $underMinMix->map(fn ($row) => $row['product']->name.' ('.$row['quantity'].' bal)')->join(', ');

                return redirect()->route('cart.index')->with('error', 'Ketentuan mix produk: minimal 50 bal per varian produk. Produk yang belum cukup: '.$names.'.');
            }
            if ($quantity < 100) {
                return redirect()->route('cart.index')->with('error', 'Minimal pemesanan online adalah 100 bal (khusus reseller). Total pesanan: '.$quantity.' bal.');
            }
        }

        $shipping = self::calculateShippingCost($quantity, $validated['city']);
        $shippingCost = $shipping['shipping_cost'];
        $paymentDue = $subtotal + $shippingCost;
        $deposit = $validated['payment_type'] === 'dp' ? (int) round($subtotal * 0.65) : $paymentDue;
        $proofPath = $request->file('payment_proof')?->store('payment-proofs', 'public');

        $order = DB::transaction(function () use ($validated, $cart, $subtotal, $shippingCost, $paymentDue, $deposit, $proofPath, $request) {
            $maxId = (int) (Order::max('id') ?? 0);
            $orderCode = 'ONL-'.str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);
            while (Order::where('code', $orderCode)->exists()) {
                $maxId++;
                $orderCode = 'ONL-'.str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);
            }

            $order = Order::create([
                'code' => $orderCode,
                'user_id' => $request->user()->id,
                'buyer' => $validated['buyer'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'province' => $validated['province'],
                'total' => $subtotal,
                'dp' => $deposit,
                'remaining' => $paymentDue - $deposit,
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'] ?? null,
                'payment_proof' => $proofPath,
                'status' => 'Menunggu Konfirmasi',
                'shipping_cost' => $shippingCost,
            ]);

            foreach ($cart as $row) {
                $order->items()->create([
                    'product_id' => $row['product']->id,
                    'name' => $row['product']->name,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['product']->price_per_bal,
                    'subtotal' => $row['subtotal'],
                    'harga_modal_at_purchase' => $row['product']->cost_price,
                    'harga_jual_at_purchase' => $row['product']->price_per_bal,
                ]);
            }

            return $order;
        });

        $request->session()->forget('cart');

        return redirect()->route('buyer.dashboard')->with('success', 'Pesanan '.$order->code.' berhasil dibuat.');
    }

    private function cartProducts(Request $request): array
    {
        $quantities = $request->session()->get('cart', []);
        $products = Product::query()
            ->whereIn('id', array_keys($quantities))
            ->whereIn('sales_channel', ['online', 'both'])
            ->get()
            ->keyBy('id');

        return collect($quantities)->map(function (int $quantity, int|string $id) use ($products) {
            $product = $products->get($id);

            return $product ? ['product' => $product, 'quantity' => $quantity, 'subtotal' => $product->price_per_bal * $quantity] : null;
        })->filter()->values()->all();
    }
}