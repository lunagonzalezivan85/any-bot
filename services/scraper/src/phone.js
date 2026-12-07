/**
 * Prefijo telefónico por país (ISO-2 de tenants.pais). Google Maps entrega el número en formato local
 * ("8956 7142"), así que el país lo pone el tenant.
 * ponytail: tabla corta (América + ES); si un tenant usa otro país, agregar su código aquí.
 */
const CALLING_CODES = {
  AR: '54', BO: '591', BR: '55', CA: '1', CL: '56', CO: '57', CR: '506', CU: '53', DO: '1', EC: '593',
  ES: '34', GT: '502', HN: '504', MX: '52', NI: '505', PA: '507', PE: '51', PR: '1', PY: '595', SV: '503',
  US: '1', UY: '598', VE: '58',
};

/** ISO-2 → prefijo; país desconocido o vacío → '54' (el comportamiento histórico). */
function callingCode(pais) {
  return CALLING_CODES[String(pais || '').trim().toUpperCase()] || '54';
}

/**
 * Normalizes a phone number to E.164-like format for tenant-scoped deduplication (R-B).
 * Returns null if the input does not contain at least 7 digits.
 *
 * @param {string|null|undefined} raw
 * @param {string} defaultCountryCode
 * @returns {string|null}
 */
function normalizePhone(raw, defaultCountryCode = '54') {
  if (raw === null || raw === undefined) return null;
  const trimmed = String(raw).trim();
  if (!trimmed) return null;

  const hasPlus = trimmed.startsWith('+');
  let digits = trimmed.replace(/\D/g, '');
  if (digits.length < 7) return null;

  if (hasPlus) {
    return `+${digits}`.slice(0, 30);
  }

  if (digits.startsWith('00') && digits.length > 9) {
    return `+${digits.slice(2)}`.slice(0, 30);
  }

  if (digits.startsWith('0')) {
    digits = digits.replace(/^0+/, '');
  }

  if (digits.length < 7) return null;

  const cc = String(defaultCountryCode || '54').replace(/\D/g, '');
  if (cc && digits.startsWith(cc) && digits.length >= cc.length + 7) {
    return `+${digits}`.slice(0, 30);
  }

  return `+${cc}${digits}`.slice(0, 30);
}

const SOCIAL_DOMAINS = [
  { key: 'instagram', pattern: /https?:\/\/(?:www\.)?instagram\.com\/[^\s"'<>)]+/gi },
  { key: 'facebook', pattern: /https?:\/\/(?:www\.|m\.)?facebook\.com\/[^\s"'<>)]+/gi },
  { key: 'linkedin', pattern: /https?:\/\/(?:www\.)?linkedin\.com\/[^\s"'<>)]+/gi },
  { key: 'twitter', pattern: /https?:\/\/(?:www\.)?(?:twitter\.com|x\.com)\/[^\s"'<>)]+/gi },
  { key: 'tiktok', pattern: /https?:\/\/(?:www\.)?tiktok\.com\/[^\s"'<>)]+/gi },
  { key: 'youtube', pattern: /https?:\/\/(?:www\.)?youtube\.com\/[^\s"'<>)]+/gi },
];

/**
 * Extracts social profile links from a URL list or HTML/text snippet (R-F).
 *
 * @param {string|string[]|null|undefined} source
 * @returns {Record<string, string>|null}
 */
function extractSocialLinks(source) {
  if (!source) return null;
  const text = Array.isArray(source) ? source.join('\n') : String(source);
  const found = {};

  for (const { key, pattern } of SOCIAL_DOMAINS) {
    pattern.lastIndex = 0;
    const match = pattern.exec(text);
    if (match && match[0]) {
      found[key] = match[0].replace(/[.,;]+$/, '');
    }
  }

  return Object.keys(found).length > 0 ? found : null;
}

module.exports = { normalizePhone, callingCode, extractSocialLinks };
