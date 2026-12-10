<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function formatPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (! str_starts_with($digits, '62')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public function sendOrderStatus(object $order, string $status): void
    {
        $rawPhone = (string) ($order->phone ?? $order->buyer_phone ?? $order->no_hp ?? '');
        $target = $this->formatPhone($rawPhone);

        if ($target === '') {
            Log::warning('Nomor telepon pembeli kosong, notifikasi WA dilewati.', [
                'order_id' => $order->id ?? null,
                'status'   => $status,
            ]);
            return;
        }

        $endpoint = trim((string) config('services.whatsapp.endpoint', ''));
        $token = trim((string) config('services.whatsapp.token', ''));

        if ($endpoint === '') {
            Log::warning('WHATSAPP_API_ENDPOINT belum dikonfigurasi.', [
                'order_id' => $order->id ?? null,
                'status'   => $status,
            ]);
            return;
        }

        $code = $order->code ?? $order->order_code ?? ('#' . ($order->id ?? ''));
        $buyerName = $order->buyer ?? $order->buyer_name ?? 'Pelanggan';

        $statusNotes = [
            'Menunggu Konfirmasi' => 'Pesanan Anda telah diterima dan sedang menunggu konfirmasi admin.',
            'Sedang Diproduksi'    => 'Pesanan Anda sedang masuk proses produksi di Lintang Bakery.',
            'Siap Dikirim'        => 'Pesanan Anda sudah selesai diproduksi dan siap dijadwalkan kirim.',
            'Sedang Dikirim'      => 'Pesanan Anda sedang dalam perjalanan menuju lokasi Anda.',
            'Selesai/Lunas'       => 'Pesanan telah selesai dan diterima. Terima kasih telah berbelanja di Lintang Bakery!',
            'Dibatalkan'          => 'Mohon maaf, status pesanan Anda saat ini dibatalkan. Silakan hubungi admin jika ada pertanyaan.',
        ];

        $note = $statusNotes[$status] ?? "Status pesanan Anda diperbarui menjadi: {$status}.";

        $shippingLines = '';
        if ($status === 'Sedang Dikirim') {
            $details = [];
            if (! empty($order->courier_name)) {
                $details[] = "Kurir: *{$order->courier_name}*";
            }
            if (! empty($order->tracking_number)) {
                $details[] = "No. Resi: *{$order->tracking_number}*";
            }
            if (! empty($details)) {
                $shippingLines = "\n" . implode("\n", $details);
            }
        }

        $message = "*Lintang Bakery - Update Pesanan*\n"
            . "Halo {$buyerName},\n\n"
            . "Kode Pesanan: *{$code}*\n"
            . "Status Terbaru: *{$status}*"
            . "{$shippingLines}\n"
            . "{$note}";

        try {
            $request = Http::timeout(15)->acceptJson();

            if ($token !== '') {
                $request = $request->withHeaders([
                    'Authorization' => str_starts_with(strtolower($token), 'bearer ')
                        ? $token
                        : 'Bearer ' . $token,
                    'X-WA-Token'    => $token,
                ]);
            }

            $response = $request->post($endpoint, [
                'target'  => $target,
                'phone'   => $target,
                'message' => $message,
            ]);

            if ($response->failed()) {
                Log::warning('Response gagal dari service WA: ' . $response->body(), [
                    'order_id'  => $order->id ?? null,
                    'status'    => $status,
                    'http_code' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi WA pesanan: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'status'   => $status,
            ]);
        }
    }
}