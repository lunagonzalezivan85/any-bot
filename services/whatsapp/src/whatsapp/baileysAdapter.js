import makeWASocket, {
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from '@whiskeysockets/baileys';
import pino from 'pino';
import QRCode from 'qrcode';

/**
 * Adaptador real de Baileys para producción.
 * Permite inyectar un adaptador mock en pruebas unitarias/integración.
 */
export function createBaileysAdapter() {
    const logger = pino({ level: 'silent' });

    return {
        async createSocket(authDir) {
            const { state, saveCreds } = await useMultiFileAuthState(authDir);
            let version;
            try {
                const latest = await fetchLatestBaileysVersion();
                version = latest.version;
            } catch {
                version = undefined;
            }

            const sock = makeWASocket({
                ...(version ? { version } : {}),
                auth: state,
                logger,
                printQRInTerminal: false,
                browser: ['ARM', 'Chrome', '1.0.0'],
                connectTimeoutMs: 30_000,
                syncFullHistory: false,
            });

            return { sock, saveCreds };
        },

        async qrToDataUrl(qrString) {
            return QRCode.toDataURL(qrString);
        },

        isLoggedOut(lastDisconnect) {
            const code = lastDisconnect?.error?.output?.statusCode;
            return code === DisconnectReason.loggedOut;
        },

        getDisconnectCode(lastDisconnect) {
            return lastDisconnect?.error?.output?.statusCode ?? null;
        },
    };
}
