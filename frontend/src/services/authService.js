import { api, tokenStore } from '../api/client';

export const authService = {
  async login(credenciales) {
    const respuesta = await api('/login', { method: 'POST', body: credenciales });
    tokenStore.set(respuesta.data.token, respuesta.data.expires_at);
    return respuesta.data;
  },

  logout: () => api('/logout', { method: 'POST' }),

  solicitarRecuperacion: (email) =>
    api('/recuperar-password', { method: 'POST', body: { email } }),

  restablecerPassword: (datos) =>
    api('/restablecer-password', { method: 'POST', body: datos }),
};
