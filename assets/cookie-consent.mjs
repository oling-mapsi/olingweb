export const CONSENT_KEY = 'oling_cookie_consent';
export const CONSENT_MAX_AGE = 180 * 24 * 60 * 60;

// Versioned, dated choice: legacy indefinite localStorage is never an authorisation.
export function readConsent(cookieString, now = Date.now()) {
  const raw = cookieString.split(';').map(part => part.trim()).find(part => part.startsWith(`${CONSENT_KEY}=`));
  const match = raw?.slice(CONSENT_KEY.length + 1).match(/^2:(all|minimal):(\d+)$/);
  if (!match) return null;
  const age = Math.floor(now / 1000) - Number(match[2]);
  return age >= 0 && age < CONSENT_MAX_AGE ? match[1] : null;
}

export function saveConsent(value, doc = document, now = Date.now()) {
  if (!['all', 'minimal'].includes(value)) return;
  const secure = doc.location.protocol === 'https:' ? '; Secure' : '';
  doc.cookie = `${CONSENT_KEY}=2:${value}:${Math.floor(now / 1000)}; Path=/; Max-Age=${CONSENT_MAX_AGE}; SameSite=Lax${secure}`;
}

export function clearAnalyticsCookies(doc = document) {
  const names = doc.cookie.split(';').map(part => part.trim().split('=')[0])
    .filter(name => /^(_ga(?:_|$)|_gid$|_gat(?:_|$))/.test(name));
  const hostParts = doc.location.hostname.split('.');
  const domains = ['', ...hostParts.map((_, index) => hostParts.slice(index).join('.'))];
  const segments = doc.location.pathname.split('/').filter(Boolean);
  const paths = new Set(['/']);
  segments.forEach((_, index) => {
    const path = `/${segments.slice(0, index + 1).join('/')}`;
    paths.add(path); paths.add(`${path}/`);
  });
  for (const name of names) for (const domain of domains) for (const path of paths) {
    doc.cookie = `${name}=; Max-Age=0; Path=${path}${domain ? `; Domain=${domain}` : ''}; SameSite=Lax`;
  }
}
