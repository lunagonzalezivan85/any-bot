import crypto from 'node:crypto';

/**
 * Exige X-Internal-Token igual a ARM_INTERNAL_TOKEN (comparación en tiempo constante).
 */
export function requireInternalToken(expectedToken) {
    const expected = Buffer.from(String(expectedToken || ''), 'utf8');

    return (req, res, next) => {
        const provided = Buffer.from(String(req.get('X-Internal-Token') || ''), 'utf8');
        if (!expected.length || provided.length !== expected.length || !crypto.timingSafeEqual(provided, expected)) {
            return res.status(401).json({ ok: false, data: null, error: 'unauthorized' });
        }
        return next();
    };
}
