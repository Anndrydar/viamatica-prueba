// Desarrollo: '/api' (el proxy de Vite lo envia a Laravel).
// Produccion: URL completa del backend, p. ej. https://api.midominio.com/api
const API_BASE = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '');

export const TOKEN_KEY = 'vp_token';
const EXPIRA_KEY = 'vp_expira';
const INACTIVIDAD_KEY = 'vp_inactividad_min';
export const ACTIVIDAD_KEY = 'vp_ultima_actividad';

// Laravel envia "YYYY-MM-DD HH:mm:ss" (UTC, sin zona) o ISO 8601 con zona.
function aFecha(valor) {
  if (!valor) return null;
  const texto = /[zZ]|[+-]\d\d:?\d\d$/.test(valor) ? valor : `${valor.replace(' ', 'T')}Z`;
  const fecha = new Date(texto);
  return Number.isNaN(fecha.getTime()) ? null : fecha;
}

/**
 * Datos de la sesion en localStorage (spec 005).
 * A diferencia de sessionStorage, sobreviven al cierre de la pestana: asi una
 * pestana cerrada no deja una sesion "huerfana" abierta en el servidor.
 * Todas las pestanas comparten el mismo token y la misma actividad.
 */
export const tokenStore = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (token, expiraEn) => {
    localStorage.setItem(TOKEN_KEY, token);
    if (expiraEn) localStorage.setItem(EXPIRA_KEY, expiraEn);
    tokenStore.marcarActividad();
  },
  setVigencia: ({ expira_at: expiraAt, inactividad_minutos: minutos } = {}) => {
    if (expiraAt) localStorage.setItem(EXPIRA_KEY, expiraAt);
    if (minutos) localStorage.setItem(INACTIVIDAD_KEY, String(minutos));
  },
  expiraEn: () => aFecha(localStorage.getItem(EXPIRA_KEY)),
  minutosInactividad: () => Number(localStorage.getItem(INACTIVIDAD_KEY)) || 30,
  ultimaActividad: () => Number(localStorage.getItem(ACTIVIDAD_KEY)) || Date.now(),
  marcarActividad: () => localStorage.setItem(ACTIVIDAD_KEY, String(Date.now())),
  clear: () => {
    [TOKEN_KEY, EXPIRA_KEY, INACTIVIDAD_KEY, ACTIVIDAD_KEY].forEach((clave) => localStorage.removeItem(clave));
  },
};

export class ApiError extends Error {
  constructor(status, message, errors = {}, data = {}, retryAfter = 0) {
    super(message);
    this.status = status;
    this.errors = errors;
    this.data = data; // respuesta completa (p. ej. el 409 trae puede_reemplazar)
    this.retryAfter = retryAfter; // segundos de espera tras un 429 (spec 004)
  }
}

export const SESION_EXPIRADA = 'sesion-expirada';

/**
 * Cliente HTTP unico. Normaliza errores a ApiError y, si el servidor
 * responde 401 con un token activo, avisa a la app que la sesion termino.
 */
export async function api(path, { method = 'GET', body, params, signal } = {}) {
  const headers = { Accept: 'application/json' };
  const token = tokenStore.get();
  let payload = body;

  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let url = `${API_BASE}${path}`;
  if (params) {
    const query = new URLSearchParams(
      Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined),
    ).toString();
    if (query) url += `?${query}`;
  }

  let response;
  try {
    response = await fetch(url, { method, headers, body: payload, signal });
  } catch (error) {
    if (error.name === 'AbortError') throw error;
    throw new ApiError(0, 'No se pudo conectar con el servidor. Revisa tu conexión.');
  }

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401 && token) {
      tokenStore.clear();
      window.dispatchEvent(new CustomEvent(SESION_EXPIRADA, { detail: data.message }));
    }

    throw new ApiError(
      response.status,
      data.message || 'Ocurrió un error inesperado. Intenta nuevamente.',
      data.errors || {},
      data,
      Number(response.headers.get('Retry-After')) || Number(data.retry_after) || 0,
    );
  }

  // Cada respuesta autenticada renueva la actividad en el servidor: se refleja aqui.
  if (token) tokenStore.marcarActividad();

  return data;
}

// Convierte { campo: ['msg'] } de Laravel a { campo: 'msg' }.
export function erroresDeCampo(error) {
  if (!(error instanceof ApiError)) return {};
  return Object.fromEntries(
    Object.entries(error.errors).map(([campo, mensajes]) => [campo, mensajes[0]]),
  );
}
