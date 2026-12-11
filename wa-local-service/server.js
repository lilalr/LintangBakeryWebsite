require('dotenv').config();
const express = require('express');
const pino = require('pino');
const qrcode = require('qrcode-terminal');
const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
} = require('@whiskeysockets/baileys');

const app = express();
app.use(express.json());

const PORT = process.env.PORT || 3001;
const API_TOKEN = process.env.WA_API_TOKEN || process.env.WHATSAPP_API_TOKEN || '';

let sock = null;
let isReady = false;

async function startWhatsApp() {
    const { state, saveCreds } = await useMultiFileAuthState('./auth_session');

    sock = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }),
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', ({ connection, lastDisconnect, qr }) => {
        if (qr) {
            console.log('Scan QR WhatsApp berikut:');
            qrcode.generate(qr, { small: true });
        }

        if (connection === 'open') {
            isReady = true;
            console.log('WhatsApp lokal terhubung dan siap mengirim pesan.');
        } else if (connection === 'close') {
            isReady = false;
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
    const token = authHeader.replace(/^Bearer\s+/i, '').trim();

    if (!API_TOKEN || token !== API_TOKEN) {
        return res.status(401).json({ status: false, message: 'Unauthorized token' });
    }

    if (!sock || !isReady) {
        return res.status(503).json({ status: false, message: 'WhatsApp belum terhubung / scan QR dulu' });
    }

    const { target, message } = req.body;
    if (!target || !message) {
        return res.status(400).json({ status: false, message: 'target dan message wajib diisi' });
    }

    const cleanPhone = String(target).replace(/[^0-9]/g, '');
    const jid = `${cleanPhone}@s.whatsapp.net`;

    try {
        await sock.sendMessage(jid, { text: message });
        return res.json({ status: true, message: 'Pesan terkirim', target: cleanPhone });
    } catch (err) {
        return res.status(500).json({ status: false, message: err.message });
    }
});

app.listen(PORT, () => {
    console.log(`WA Local Service berjalan di http://localhost:${PORT}`);
    startWhatsApp();
});