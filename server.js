import 'dotenv/config';
import express from 'express';
import midtransClient from 'midtrans-client';
import cors from 'cors';
import path from 'path';
import { fileURLToPath } from 'url';
import pino from 'pino';
import qrcode from 'qrcode-terminal';
import makeWASocket, {
    useMultiFileAuthState,
    DisconnectReason,
} from '@whiskeysockets/baileys';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = process.env.PORT || 3000;
const WA_API_TOKEN = process.env.WA_API_TOKEN || 'lintang-bakery-local-token';

app.use(express.json());
app.use(cors({ origin: '*' }));

// Serve file statis langsung dari folder utama
app.use(express.static(__dirname));

// Access Keys Dashboard Midtrans Sandbox
const SERVER_KEY = 'Mid-server-doEf5XIK4fHiyq1FxHd8cKXe';
const CLIENT_KEY = 'Mid-client-LVKdYZ6KsBOhBLah';

let coreApi = new midtransClient.CoreApi({
    isProduction: false,
    serverKey: SERVER_KEY,
    clientKey: CLIENT_KEY
});

// ================= WHATSAPP BAILEYS =================
let waSock = null;
let waReady = false;
const authDir = path.join(__dirname, 'auth_session');

async function startWhatsApp() {
    const { state, saveCreds } = await useMultiFileAuthState(authDir);

    waSock = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }),
    });

    waSock.ev.on('creds.update', saveCreds);

    waSock.ev.on('connection.update', ({ connection, lastDisconnect, qr }) => {
        if (qr) {
            console.log('Scan QR WhatsApp berikut:');
            qrcode.generate(qr, { small: true });
        }

        if (connection === 'open') {
            waReady = true;
            console.log('WhatsApp lokal terhubung dan siap mengirim pesan.');
        } else if (connection === 'close') {
            waReady = false;
            const statusCode = lastDisconnect?.error?.output?.statusCode;
            const shouldReconnect = statusCode !== DisconnectReason.loggedOut;
            console.log('Koneksi WA tertutup. Reconnect:', shouldReconnect);
            if (shouldReconnect) {
                startWhatsApp();
            }
        }
    });
}

app.post('/send-message', async (req, res) => {
    const authHeader = req.headers.authorization || '';
    const bearerToken = authHeader.replace(/^Bearer\s+/i, '').trim();
    const headerToken = String(req.headers['x-wa-token'] || '').trim();
    const token = bearerToken || headerToken;

    if (WA_API_TOKEN && token !== WA_API_TOKEN) {
        return res.status(401).json({ status: false, message: 'Unauthorized token' });
    }

    if (!waSock || !waReady) {
        return res.status(503).json({ status: false, message: 'WhatsApp belum terhubung / scan QR dulu' });
    }

    const { target, phone, message } = req.body || {};
    const recipient = target || phone;

    if (!recipient || !message) {
        return res.status(400).json({ status: false, message: 'target dan message wajib diisi' });
    }

    const cleanPhone = String(recipient).replace(/[^0-9]/g, '');
    const jid = `${cleanPhone}@s.whatsapp.net`;

    try {
        await waSock.sendMessage(jid, { text: message });
        return res.json({ status: true, message: 'Pesan terkirim', target: cleanPhone });
    } catch (err) {
        return res.status(500).json({ status: false, message: err.message });
    }
});

// ================= ENDPOINT KASIR & MIDTRANS =================
// Endpoint POST Generate QRIS (Mendukung panggilan dari Kasir maupun Checkout Web)
app.post(['/api/generate-qris', '/api/generate_qris'], async (req, res) => {
    try {
        // Menerima 'gross_amount' dari checkout.blade.php atau 'totalHarga' dari Kasir
        const amount = req.body.gross_amount || req.body.totalHarga || req.body.amount;

        if (!amount || isNaN(amount) || amount <= 0) {
            return res.status(400).json({ 
                status: 'error', 
                message: 'Nominal harga tidak valid' 
            });
        }

        const orderId = req.body.order_id || ('LB-' + Date.now());
        console.log(`[REQUEST] Order ID: ${orderId} | Total: Rp ${amount}`);

        let parameter = {
            "payment_type": "qris",
            "qris": {
                "acquirer": "gopay"
            },
            "transaction_details": {
                "order_id": orderId,
                "gross_amount": Math.round(Number(amount))
            }
        };

        const chargeResponse = await coreApi.charge(parameter);
        console.log("[MIDTRANS SUCCESS]:", chargeResponse.order_id);

        const qrAction = chargeResponse.actions && chargeResponse.actions.find(action => action.name === 'generate-qr-code');

        if (qrAction) {
            res.json({
                status: 'success',
                order_id: orderId,
                qr_url: qrAction.url
            });
        } else {
            res.status(400).json({ 
                status: 'error', 
                message: 'QR Code action tidak ditemukan dari respon Midtrans' 
            });
        }

    } catch (error) {
        console.error("=== DETAIL ERROR MIDTRANS ===");
        const msg = error.ApiResponse ? error.ApiResponse.status_message : error.message;
        console.error(msg);

        res.status(500).json({ status: 'error', message: msg });
    }
});

// Endpoint GET Cek Status Transaksi Midtrans
app.get('/api/check-status/:orderId', async (req, res) => {
    try {
        const statusResponse = await coreApi.transaction.status(req.params.orderId);
        res.json({ 
            status: 'success',
            order_id: req.params.orderId,
            transaction_status: statusResponse.transaction_status 
        });
    } catch (error) {
        console.error("Error check status:", error.message);
        res.status(500).json({ status: 'error', message: error.message });
    }
});

app.get('/', (req, res) => {
    res.sendFile(path.join(__dirname, 'public', 'index.html'));
});

app.listen(PORT, () => {
    console.log(`==================================================`);
    console.log(` Server Kasir & Integration Berhasil Berjalan!`);
    console.log(` Akses aplikasi di browser: http://localhost:${PORT}`);
    console.log(`==================================================`);
    startWhatsApp();
});