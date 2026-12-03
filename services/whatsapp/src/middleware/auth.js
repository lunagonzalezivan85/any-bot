import crypto from 'node:crypto';

/**
 * Middleware que exige header X-Internal-Token coincidente con ARM_INTERNAL_TOKEN.
 */
export function createAuthMiddleware(getExpectedToken) {
    return function requireInternalToken(req, res, next) {
        const expected = typeof getExpectedToken === 'function' ? getExpectedToken() : getExpectedToken;
        const provided = req.get('X-Internal-Token') || '';

        if (!expected || !provided) {
            return res.status(401).json({ ok: false, data: null, error: 'unauthorized' });
        }

        const expectedBuf = Buffer.from(String(expected), 'utf8');
        const providedBuf = Buffer.from(String(provided), 'utf8');

        if (expectedBuf.length !== providedBuf.length || !crypto.timingSafeEqual(expectedBuf, providedBuf)) {
            return res.status(401).json({ ok: false, data: null, error: 'unauthorized' });
        }

        return next();
    };
}
