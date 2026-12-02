import { api, tokenStore } from '../api/client';

export const authService = {
  // credenciales: { login, password, cerrar_sesion_anterior? } (spec 005)
  async login(credenciales) {
    const respuesta = await api('/login', { method: 'POST', body: credenciales });
    tokenStore.set(respuesta.data.token, respuesta.data.expires_at);
    tokenStore.setVigencia({ inactividad_minutos: respuesta.data.inactividad_minutos });
    return respuesta.data;
  },

  logout: () => api('/logout', { method: 'POST' }),

  solicitarRecuperacion: (email) =>
    api('/recuperar-password', { method: 'POST', body: { email } }),

  restablecerPassword: (datos) =>
    api('/restablecer-password', { method: 'POST', body: datos }),

  // Spec 007 (RF-10): ¿el enlace sigue vigente? Solo consulta, no lo consume.
  verificarEnlace: ({ email, token }) =>
    api('/verificar-enlace', { method: 'POST', body: { email, token } }).then((r) => r.valido),
};
