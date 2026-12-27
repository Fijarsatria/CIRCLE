import { userId } from '../../ui';

// Pertahankan nama circleId agar preferensi lama tetap bisa dibaca di perangkat pengguna.
export type Share = {
  token: string;
  circle: string;
  circleId?: number;
  ids?: number[];
  notify?: boolean;
  automatic?: boolean;
};

const storageKey = `circle.live.${userId}`;
export const consentKey = `circle.live-consent.${userId}`;
export const deviceKey = `circle.live-session.${userId}`;

// Sesi manual hanya berlaku di tab ini. Sesi otomatis harus cocok dengan izin terbaru di perangkat.
export function currentSession(): Share | null {
  try {
    const cached = userId && sessionStorage.getItem(storageKey);
    if (!cached) return null;
    const active: Share = cached.startsWith('{')
      ? JSON.parse(cached)
      : { token: cached, circle: '' };
    if (!active?.token) return null;
    return active.automatic ? deviceShare() : active;
  } catch {
    return null;
  }
}

export function saveTabSession(value: Share | null) {
  try {
    if (value) sessionStorage.setItem(storageKey, JSON.stringify(value));
    else sessionStorage.removeItem(storageKey);
  } catch {
    /* Berbagi manual tetap berjalan jika penyimpanan browser dimatikan. */
  }
}

export function consent(): number {
  try {
    return Number(localStorage.getItem(consentKey)) || 0;
  } catch {
    return 0;
  }
}

export function rememberConsent(circleId: number, enabled: boolean) {
  try {
    if (enabled) localStorage.setItem(consentKey, String(circleId));
    else {
      localStorage.removeItem(consentKey);
      localStorage.removeItem(consentKey + '.groups');
    }
  } catch {}
}

export function deviceShare(): Share | null {
  try {
    const saved = JSON.parse(
      localStorage.getItem(deviceKey) ?? 'null',
    ) as Share | null;
    return saved?.automatic && saved.token && saved.circleId === consent()
      ? saved
      : null;
  } catch {
    return null;
  }
}

export function rememberSession(value: Share | null, replacedToken?: string) {
  try {
    if (value?.automatic)
      localStorage.setItem(deviceKey, JSON.stringify(value));
    else if (
      !replacedToken ||
      (JSON.parse(localStorage.getItem(deviceKey) ?? 'null') as Share | null)
        ?.token === replacedToken
    )
      localStorage.removeItem(deviceKey);
  } catch {}
}

export function savedAudience(first: number) {
  try {
    const pref = JSON.parse(
      localStorage.getItem(consentKey + '.groups') || 'null',
    );
    if (
      Array.isArray(pref?.ids) &&
      pref.ids[0] === first &&
      pref.ids.every(Number.isSafeInteger)
    ) {
      return { ids: pref.ids as number[], notify: pref.notify === true };
    }
  } catch {}
  return { ids: [first], notify: false };
}

export function rememberAudience(
  ids: number[],
  notify: boolean,
  automatic: boolean,
) {
  if (!automatic) {
    rememberConsent(0, false);
    return;
  }
  try {
    localStorage.setItem(
      consentKey + '.groups',
      JSON.stringify({ ids, notify }),
    );
    rememberConsent(ids[0], true);
  } catch {
    rememberConsent(0, false);
  }
}
