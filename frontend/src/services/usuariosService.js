import { api } from '../api/client';

export const usuariosService = {
  listar: (params, signal) => api('/usuarios', { params, signal }),
  obtener: (id) => api(`/usuarios/${id}`).then((r) => r.data),
  crear: (datos) => api('/usuarios', { method: 'POST', body: datos }),
  actualizar: (id, datos) => api(`/usuarios/${id}`, { method: 'PUT', body: datos }),
  eliminar: (id) => api(`/usuarios/${id}`, { method: 'DELETE' }),
  desbloquear: (id) => api(`/usuarios/${id}/desbloquear`, { method: 'POST' }),

  importar(archivo) {
    const datos = new FormData();
    datos.append('archivo', archivo);
    return api('/usuarios/importar', { method: 'POST', body: datos });
  },
};
