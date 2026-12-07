import { parseJsonLoose } from './llm.js';
import { rank } from './retrieval.js';

const STAGES = ['Nuevo', 'Contactado', 'Interesado', 'Negociacion', 'Ganado', 'Perdido'];
const AI_STAGES = ['Contactado', 'Interesado', 'Negociacion'];
const PRIORITIES = ['baja', 'media', 'alta'];
const HANDOFF_REPLY = 'Te comunico con una persona de nuestro equipo; en breve te responderá por este mismo chat.';

const fold = (s) => String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
const HUMAN_RE = /\b(humano|persona real|una persona|asesor|ejecutivo|agente humano|hablar con alguien|reclamo|queja|denuncia|estafa|abogado|indecopi|profeco)\b/;
const SUPPORT_RE = /\b(problema|falla|error|no funciona|soporte|garantia|devolucion|reembolso|ayuda con|averia|reclamo)\b/;

const money = (n) => Math.round(Number(n) * 100) / 100;

/**
 * Lee un monto escrito por el LLM: "1.500,50", "1,500.50", "2,990", "120".
 */
export function parseAmount(raw) {
    let s = String(raw).replace(/[^\d.,]/g, '').replace(/[.,]$/, '');
    const lastDot = s.lastIndexOf('.');
    const lastComma = s.lastIndexOf(',');
    if (lastDot !== -1 && lastComma !== -1) {
        const dec = lastDot > lastComma ? '.' : ',';
        s = s.split(dec === '.' ? ',' : '.').join('').replace(',', '.');
    } else if (lastDot !== -1 || lastComma !== -1) {
        const sep = lastDot !== -1 ? '.' : ',';
        const parts = s.split(sep);
        s = parts.length > 2 || parts.at(-1).length === 3 ? parts.join('') : parts.join('.');
    }
    return Number(s);
}

const AMOUNT_RE = /(?:US\$|\$|USD|S\/\.?|€|EUR|MXN|PEN|COP|CLP|ARS)\s?(\d[\d.,]*)|(\d[\d.,]*)\s?(?:USD|EUR|MXN|PEN|COP|CLP|ARS|d[oó]lares|soles|euros|pesos)\b/gi;

/**
 * Montos con marca de moneda presentes en el texto (para detectar precios inventados).
 */
export function amountsIn(text) {
    return [...String(text ?? '').matchAll(AMOUNT_RE)].map((m) => parseAmount(m[1] ?? m[2])).filter(Number.isFinite);
}

/**
 * ¿El agente atiende ahora? horario_json = {dias:[1..7 ISO], desde:"HH:MM", hasta:"HH:MM"}; sin horario = 24/7.
 * ponytail: usa la hora local del servidor; si hay tenants en otras zonas, agregar tenants.timezone.
 */
export function withinSchedule(agent, now = new Date()) {
    let h = agent.horario_json;
    if (!h) return true;
    if (typeof h === 'string') {
        try {
            h = JSON.parse(h);
        } catch {
            return true;
        }
    }
    if (!h?.desde || !h?.hasta) return true;
    const day = now.getDay() || 7;
    if (Array.isArray(h.dias) && h.dias.length && !h.dias.map(Number).includes(day)) return false;
    const hhmm = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    return h.desde <= h.hasta ? hhmm >= h.desde && hhmm < h.hasta : hhmm >= h.desde || hhmm < h.hasta;
}

export function pickAgent(agents, text) {
    const wanted = SUPPORT_RE.test(fold(text)) ? 'soporte' : 'ventas';
    return agents.find((a) => a.rol === wanted) || agents.find((a) => a.rol === 'mixto') || agents[0] || null;
}

/**
 * Contexto del MISMO tenant (R-K): productos y conocimiento rankeados contra el mensaje.
 */
async function buildContext(repo, tenantId, text) {
    const products = await repo.activeProducts(tenantId);
    const rankedProducts = rank(text, products, (p) => `${p.sku} ${p.nombre} ${p.descripcion ?? ''}`, 8);

    const { chunks, pending } = await repo.knowledge(tenantId);
    const knowledge = [
        ...chunks.map((c) => ({ id: `doc-${c.doc_id}`, titulo: c.titulo, texto: c.texto })),
        ...pending.map((d) => ({ id: `doc-${d.doc_id}`, titulo: d.titulo, texto: String(d.contenido).slice(0, 1500) })),
    ];
    const rankedKnowledge = rank(text, knowledge, (k) => `${k.titulo} ${k.texto}`, 4);

    return {
        products,
        shownProducts: rankedProducts.length ? rankedProducts : products.slice(0, 10),
        shownKnowledge: rankedKnowledge,
    };
}

function systemPrompt(agent, ctx) {
    const catalog = ctx.shownProducts.length
        ? ctx.shownProducts.map((p) =>
            `[prod-${p.id}] ${p.nombre} (SKU ${p.sku}) — ${Number(p.precio).toFixed(2)} ${p.moneda}` +
            `${p.stock === null || p.stock === undefined ? '' : `, stock ${p.stock}`}${p.descripcion ? ` — ${String(p.descripcion).slice(0, 200)}` : ''}`
        ).join('\n')
        : '(sin productos)';
    const knowledge = ctx.shownKnowledge.length
        ? ctx.shownKnowledge.map((k) => `[${k.id}] ${k.titulo}: ${k.texto}`).join('\n')
        : '(sin documentos relevantes)';

    return [
        `Eres "${agent.nombre}", agente de ${agent.rol} que atiende por WhatsApp.`,
        agent.objetivo ? `Objetivo: ${agent.objetivo}` : '',
        agent.tono ? `Tono: ${agent.tono}` : '',
        agent.system_prompt ? `Instrucciones del negocio: ${agent.system_prompt}` : '',
        '',
        'REGLAS OBLIGATORIAS:',
        '- Responde en español, breve (máximo 4 frases), sin markdown.',
        '- Usa SOLO precios, productos y datos del CATÁLOGO y CONOCIMIENTO de abajo. Nunca inventes precios, descuentos, plazos ni políticas.',
        `- Descuento máximo permitido: ${Number(agent.max_descuento_pct || 0)}%. Si el cliente pide más, marca handoff.`,
        '- Si no tienes la información, dilo y marca handoff para que responda una persona.',
        '- Para cotizar, llena "quote.items" con el SKU del catálogo y la cantidad; el sistema calcula y agrega el total.',
        '- Si es un problema de soporte que requiere seguimiento, llena "ticket".',
        '',
        'Responde SOLO un objeto JSON con esta forma:',
        '{"reply":"texto para el cliente","intent":"venta|soporte|otro","stage":"Contactado|Interesado|Negociacion|null",' +
            '"handoff":false,"handoff_reason":"","quote":{"items":[{"sku":"SKU del catálogo","qty":1}],"discount_pct":0}|null,' +
            '"ticket":{"asunto":"","prioridad":"baja|media|alta"}|null,"note":"","sources":["prod-1","doc-2"]}',
        '',
        `CATÁLOGO:\n${catalog}`,
        '',
        `CONOCIMIENTO:\n${knowledge}`,
    ].filter((line, i, all) => line !== '' || all[i - 1] !== '').join('\n');
}

/**
 * Pide la decisión al LLM y aplica los guardrails. No escribe nada.
 */
export async function decide({ repo, llm }, { tenantId, agent, text, history = [] }) {
    const ctx = await buildContext(repo, tenantId, text);
    const sourceIds = [...ctx.shownProducts.map((p) => `prod-${p.id}`), ...ctx.shownKnowledge.map((k) => k.id)];
    const base = { sources: sourceIds, quote: null, ticket: null, stage: null, note: '', intent: 'otro' };

    if (HUMAN_RE.test(fold(text))) {
        return { ...base, reply: HANDOFF_REPLY, handoff: true, handoffReason: 'solicitud_humano' };
    }

    const raw = await llm.chat({
        provider: agent.provider,
        model: agent.model,
        apiKeyEnc: agent.llm_api_key_enc || '',
        json: true,
        system: systemPrompt(agent, ctx),
        messages: [...history, { role: 'user', content: text }],
    });
    const d = parseJsonLoose(raw);
    const reply = typeof d?.reply === 'string' ? d.reply.trim().slice(0, 1500) : '';
    if (!reply) {
        return { ...base, reply: HANDOFF_REPLY, handoff: true, handoffReason: 'respuesta_invalida' };
    }

    const cited = Array.isArray(d.sources) ? sourceIds.filter((id) => d.sources.includes(id)) : [];
    const result = {
        ...base,
        reply,
        sources: cited.length ? cited : sourceIds,
        intent: ['venta', 'soporte', 'otro'].includes(d.intent) ? d.intent : 'otro',
        stage: AI_STAGES.includes(d.stage) ? d.stage : null,
        note: typeof d.note === 'string' ? d.note.trim().slice(0, 300) : '',
        handoff: d.handoff === true,
        handoffReason: d.handoff === true ? String(d.handoff_reason || 'decision_agente').slice(0, 120) : '',
    };

    if (d.ticket && typeof d.ticket.asunto === 'string' && d.ticket.asunto.trim()) {
        result.ticket = {
            asunto: d.ticket.asunto.trim().slice(0, 180),
            prioridad: PRIORITIES.includes(d.ticket.prioridad) ? d.ticket.prioridad : 'media',
        };
    }

    // R-L: solo productos activos del tenant; precios y total salen de la BD, nunca del LLM.
    const byId = new Map(ctx.products.map((p) => [Number(p.id), p]));
    const bySku = new Map(ctx.products.map((p) => [String(p.sku).toUpperCase(), p]));
    const lines = (Array.isArray(d.quote?.items) ? d.quote.items : [])
        .map((it) => ({
            p: bySku.get(String(it?.sku ?? '').trim().toUpperCase()) || byId.get(Number(String(it?.product_id ?? '').replace(/^prod-/, ''))),
            qty: Number(it?.qty ?? 1),
        }))
        .filter((l) => l.p && Number.isInteger(l.qty) && l.qty >= 1 && l.qty <= 1000);
    const allowedAmounts = ctx.products.map((p) => money(p.precio));

    if (lines.length) {
        const discountPct = Math.max(0, Number(d.quote.discount_pct) || 0);
        const currencies = new Set(lines.map((l) => l.p.moneda));
        if (discountPct > Number(agent.max_descuento_pct || 0)) {
            return { ...result, reply: HANDOFF_REPLY, quote: null, handoff: true, handoffReason: 'descuento_excede_limite' };
        }
        if (currencies.size > 1) {
            return { ...result, reply: HANDOFF_REPLY, quote: null, handoff: true, handoffReason: 'monedas_mixtas' };
        }
        const items = lines.map((l) => ({
            product_id: Number(l.p.id), sku: l.p.sku, nombre: l.p.nombre, qty: l.qty,
            precio: money(l.p.precio), subtotal: money(l.p.precio * l.qty),
        }));
        const subtotal = money(items.reduce((s, i) => s + i.subtotal, 0));
        const total = money(subtotal * (1 - discountPct / 100));
        result.quote = {
            items, discountPct, subtotal, total, moneda: lines[0].p.moneda,
            paymentUrl: lines.find((l) => l.p.payment_url)?.p.payment_url || null,
        };
        allowedAmounts.push(subtotal, total, ...items.map((i) => i.subtotal));
    }

    // Guardrail de alucinación: todo monto con moneda en la respuesta debe existir en catálogo/cotización.
    if (amountsIn(reply).some((a) => !allowedAmounts.some((ok) => Math.abs(ok - a) < 0.01))) {
        return { ...result, reply: HANDOFF_REPLY, quote: null, handoff: true, handoffReason: 'precio_no_catalogo' };
    }

    return result;
}

export function quoteSummary(q) {
    const lines = q.items.map((i) => `• ${i.qty} x ${i.nombre}: ${i.subtotal.toFixed(2)} ${q.moneda}`);
    if (q.discountPct > 0) lines.push(`Descuento ${q.discountPct}%`);
    lines.push(`Total: ${q.total.toFixed(2)} ${q.moneda}`);
    if (q.paymentUrl) lines.push(`Pagar: ${q.paymentUrl}`);
    return `Cotización:\n${lines.join('\n')}`;
}

function nextStage(current, decision, replied) {
    const idx = STAGES.indexOf(current);
    if (idx >= STAGES.indexOf('Ganado')) return null;
    const targets = [decision.stage, replied ? 'Contactado' : null, decision.quote ? 'Negociacion' : null]
        .filter(Boolean)
        .map((s) => STAGES.indexOf(s));
    const best = Math.max(idx, ...targets);
    return best > idx ? STAGES[best] : null;
}

const monthStartUtc = (now) => `${now.getUTCFullYear()}-${String(now.getUTCMonth() + 1).padStart(2, '0')}-01 00:00:00`;

/**
 * CU-K1..K4: responde un mensaje entrante y actualiza el CRM.
 */
export async function respond({ repo, llm, whatsapp, now = () => new Date() }, { tenantId, prospectId, text }) {
    const skip = (reason) => ({ action: 'skipped', reason, reply_text: null, updated_stage: null, quote_id: null, ticket_id: null });

    const prospect = await repo.getProspect(tenantId, prospectId);
    if (!prospect) throw Object.assign(new Error('prospect_not_found'), { status: 404 });
    if (Number(prospect.ai_paused) === 1) return { ...skip(null), action: 'skipped_paused' };

    const at = now();
    const agents = (await repo.activeAgents(tenantId)).filter((a) => withinSchedule(a, at));
    const agent = pickAgent(agents, text);
    if (!agent) return skip('no_active_agent_in_schedule');

    const usage = await repo.monthlyAiUsage(tenantId, monthStartUtc(at));
    if (usage.used >= usage.max) return skip('ai_quota_reached');

    const history = (await repo.recentMessages(tenantId, prospectId))
        .map((m) => ({ role: m.direccion === 'out' ? 'assistant' : 'user', content: String(m.cuerpo ?? '') }))
        .filter((m) => m.content);
    if (history.at(-1)?.role === 'user' && history.at(-1).content === text) history.pop();

    const decision = await decide({ repo, llm }, { tenantId, agent, text, history });
    const body = decision.quote ? `${decision.reply}\n\n${quoteSummary(decision.quote)}` : decision.reply;

    const sendAndLog = async () => {
        const sent = await whatsapp.send({ tenant_id: tenantId, to: prospect.telefono, tipo: 'text', body, prospect_id: prospectId });
        if (!sent.ok) return sent;
        await repo.insertOutgoingMessage(tenantId, prospectId, agent.id, body, sent.wa_msg_id);
        await repo.insertActivity(tenantId, prospectId, 'wa_sent', `IA (${agent.nombre}): ${body}`);
        return sent;
    };

    if (decision.handoff) {
        // CU-K4: pausar y avisar aunque el mensaje de cortesía no salga.
        await repo.pauseAi(tenantId, prospectId);
        await repo.insertNotification(tenantId, prospect.assigned_to || null, 'handoff', {
            prospect_id: prospectId, prospect_nombre: prospect.nombre, motivo: decision.handoffReason, prioridad: 'alta',
        });
        await repo.insertActivity(tenantId, prospectId, 'nota', `IA: traspaso a humano (${decision.handoffReason})`);
        await sendAndLog().catch(() => null);
        return { action: 'handoff', reason: decision.handoffReason, reply_text: body, updated_stage: null, quote_id: null, ticket_id: null };
    }

    const sent = await sendAndLog();
    if (!sent.ok) return skip(`send_${sent.error || 'failed'}`);

    const from = prospect.etapa;
    const stage = nextStage(from, decision, true);
    if (stage) {
        await repo.updateStage(tenantId, prospectId, stage);
        await repo.insertActivity(tenantId, prospectId, 'etapa', `IA: ${from} → ${stage}`);
    }
    const quoteId = decision.quote ? await repo.insertQuote(tenantId, prospectId, decision.quote) : null;
    const ticketId = decision.ticket
        ? await repo.insertTicket(tenantId, prospectId, { ...decision.ticket, descripcion: text, assignedTo: prospect.assigned_to || null })
        : null;
    if (decision.note) await repo.insertActivity(tenantId, prospectId, 'nota', `IA: ${decision.note}`);

    return { action: 'replied', reply_text: body, updated_stage: stage, quote_id: quoteId, ticket_id: ticketId };
}

/**
 * Prueba del agente sin efectos secundarios (sin envío, sin escrituras, sin cuota).
 */
export async function sandbox({ repo, llm }, { tenantId, agentId, prompt }) {
    const agent = await repo.getAgent(tenantId, agentId);
    if (!agent) throw Object.assign(new Error('agent_not_found'), { status: 404 });
    const d = await decide({ repo, llm }, { tenantId, agent, text: prompt });
    return {
        reply_text: d.quote ? `${d.reply}\n\n${quoteSummary(d.quote)}` : d.reply,
        sources_used: d.sources,
        intent: d.intent,
        handoff: d.handoff,
        handoff_reason: d.handoffReason || null,
        quote_preview: d.quote ? { items: d.quote.items, total: d.quote.total, moneda: d.quote.moneda } : null,
        ticket_preview: d.ticket,
    };
}
