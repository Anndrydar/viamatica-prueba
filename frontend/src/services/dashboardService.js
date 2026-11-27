import { api } from '../api/client';

export const dashboardService = {
  indicadores: () => api('/dashboard').then((r) => r.data),
};
