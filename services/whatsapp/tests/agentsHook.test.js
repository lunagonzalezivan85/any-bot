import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { setImmediate as tick } from 'node:timers/promises';
import { SessionManager } from '../src/whatsapp/sessionManager.js';

function fakeRepo() {
    const state = { messages: [], notifications: [] };
    return {
        state,
        async findProspectByPhone(tenantId, phone) {
            return tenantId === 1 && phone === '5491111111111'
                ? { id: 10, tenant_id: 1, assigned_to: 5, nombre: 'Clinica Uno', telefono: '+5491111111111' }
                : null;
        },
        async insertMessage(row) {
            state.messages.push(row);
            return 100 + state.messages.length;
        },
        async insertNotification(row) {
            state.notifications.push(row);
        },
    };
}

const incoming = (message, id = 'in-1') => ({ key: { id, remoteJid: '5491111111111@s.whatsapp.net', fromMe: false }, message });

describe('gancho WhatsApp → motor agéntico (CU-K1)', () => {
    it('reenvía mensajes de texto al motor con el id guardado y no espera su respuesta', async () => {
        const calls = [];
        let release;
        const repo = fakeRepo();
        const sm = new SessionManager({
            repo,
            adapter: {},
            authBaseDir: '.',
            agentsNotifier: (payload) => {
                calls.push(payload);
                return new Promise((resolve) => { release = resolve; }); // motor "lento"
            },
        });

        await sm.handleIncomingMessages(1, [
            incoming({ conversation: 'Hola, quiero cotizar' }),
            incoming({ extendedTextMessage: { text: 'precio del plan pro?' } }, 'in-2'),
        ]);
        await tick();

        assert.equal(repo.state.messages.length, 2, 'la recepción no se bloquea esperando al motor');
        assert.deepEqual(calls, [
            { tenant_id: 1, prospect_id: 10, message_id: 101, text: 'Hola, quiero cotizar', channel: 'whatsapp' },
            { tenant_id: 1, prospect_id: 10, message_id: 102, text: 'precio del plan pro?', channel: 'whatsapp' },
        ]);
        release();
    });

    it('no reenvía multimedia, mensajes propios ni de desconocidos, y tolera que el motor falle', async () => {
        const calls = [];
        const warnings = [];
        const repo = fakeRepo();
        const sm = new SessionManager({
            repo,
            adapter: {},
            authBaseDir: '.',
            logger: { warn: (m) => warnings.push(m) },
            agentsNotifier: async (payload) => {
                calls.push(payload);
                throw new Error('ECONNREFUSED');
            },
        });

        await sm.handleIncomingMessages(1, [
            incoming({ imageMessage: { caption: 'foto' } }),
            { key: { id: 'x', remoteJid: '5491111111111@s.whatsapp.net', fromMe: true }, message: { conversation: 'yo' } },
            { key: { id: 'y', remoteJid: '5490000000000@s.whatsapp.net', fromMe: false }, message: { conversation: 'quien?' } },
            incoming({ conversation: 'hola' }, 'in-3'),
        ]);
        await tick();
        await tick();

        assert.equal(repo.state.messages.length, 2);
        assert.equal(calls.length, 1);
        assert.equal(calls[0].text, 'hola');
        assert.match(warnings[0], /motor IA no disponible/);
    });
});
