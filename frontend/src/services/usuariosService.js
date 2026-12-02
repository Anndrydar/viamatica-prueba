import { api } from '../api/client';

export const usuariosService = {
  listar: (params, signal) => api('/usuarios', { params, signal }),
  obtener: (id) => api(`/usuarios/${id}`).then((r) => r.data),
  crear: (datos) => api('/usuarios', { method: 'POST', body: datos }),
  actualizar: (id, datos) => api(`/usuarios/${id}`, { method: 'PUT', body: datos }),
  eliminar: (id) => api(`/usuarios/${id}`, { method: 'DELETE' }),
  desbloquear: (id) => api(`/usuarios/${id}/desbloquear`, { method: 'POST' }),
  // Spec 007: nuevo enlace de activación para una cuenta importada.
  reenviarActivacion: (id) => api(`/usuarios/${id}/reenviar-activacion`, { method: 'POST' }),

  // Spec 003: se envían filas JSON ya interpretadas en el navegador, nunca el archivo.
  importarLote: (filas) => api('/usuarios/importar', { method: 'POST', body: { filas } }),
};
