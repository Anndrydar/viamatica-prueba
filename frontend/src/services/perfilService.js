import { api } from '../api/client';

export const perfilService = {
  obtener: () => api('/perfil').then((r) => r.data),
  menu: () => api('/menu').then((r) => r.data),
};
