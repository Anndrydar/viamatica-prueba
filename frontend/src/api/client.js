// Desarrollo: '/api' (el proxy de Vite lo envia a Laravel).
// Produccion: URL completa del backend, p. ej. https://api.midominio.com/api
const API_BASE = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '');

const TOKEN_KEY = 'vp_token';
const EXPIRA_KEY = 'vp_expira';

// sessionStorage: el token se descarta al cerrar la pestaña.
export const tokenStore = {
  get: () => sessionStorage.getItem(TOKEN_KEY),
  set: (token, expiraEn) => {
    sessionStorage.setItem(TOKEN_KEY, token);
    if (expiraEn) sessionStorage.setItem(EXPIRA_KEY, expiraEn);
  },
  // Laravel envía "YYYY-MM-DD HH:mm:ss" en UTC.
  expiraEn: () => {
    const valor = sessionStorage.getItem(EXPIRA_KEY);
    return valor ? new Date(`${valor.replace(' ', 'T')}Z`) : null;
  },
  clear: () => {
    sessionStorage.removeItem(TOKEN_KEY);
    sessionStorage.removeItem(EXPIRA_KEY);
  },
};

export class ApiError extends Error {
  constructor(status, message, errors = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export const SESION_EXPIRADA = 'sesion-expirada';

/**
 * Cliente HTTP único. Normaliza errores a ApiError y, si el servidor
 * responde 401 con un token activo, avisa a la app que la sesión terminó.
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
    );
  }

  return data;
}

// Convierte { campo: ['msg'] } de Laravel a { campo: 'msg' }.
export function erroresDeCampo(error) {
  if (!(error instanceof ApiError)) return {};
  return Object.fromEntries(
    Object.entries(error.errors).map(([campo, mensajes]) => [campo, mensajes[0]]),
  );
}
