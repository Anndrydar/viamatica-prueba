// @vitest-environment jsdom
import { StrictMode } from 'react';
import { act, renderHook, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useImportacion } from './useImportacion';
import { usuariosService } from '../services/usuariosService';

vi.mock('../services/usuariosService', () => ({
  usuariosService: { importarLote: vi.fn() },
}));

const CSV = [
  'nombres,apellidos,identificacion,fecha_nacimiento,username,password',
  'Camila Andrea,Ramos Vera,0961122334,1999-03-14,CamilaR2026,Prueba#2026',
  'Gabriel,Torres,12345,,gabriel,clave',
].join('\n');

const archivo = () => new File([CSV], 'usuarios.csv', { type: 'text/csv' });

/**
 * Regresión (spec 003): en desarrollo, StrictMode monta, desmonta y vuelve a
 * montar. Una marca de "montado" mal reiniciada dejaba el asistente en
 * "procesando" para siempre sin enviar ningún lote.
 */
describe('useImportacion dentro de StrictMode', () => {
  beforeEach(() => {
    usuariosService.importarLote.mockReset();
    usuariosService.importarLote.mockResolvedValue({
      data: { filas: [{ fila: 2, estado: 'CREADO', email: 'cramosv@mail.com', mensajes: [] }] },
    });
  });

  it('envía las filas válidas y llega al paso de resultado', async () => {
    const { result } = renderHook(() => useImportacion(), { wrapper: StrictMode });

    await act(() => result.current.seleccionar(archivo()));
    expect(result.current.paso).toBe('revisar');

    await act(() => result.current.procesar());

    await waitFor(() => expect(result.current.paso).toBe('resultado'));
    expect(usuariosService.importarLote).toHaveBeenCalledTimes(1);

    // Solo la fila válida (línea 2) viaja al servidor, como JSON.
    const [filasEnviadas] = usuariosService.importarLote.mock.calls[0];
    expect(filasEnviadas.map((f) => f.fila)).toEqual([2]);
    // Spec 007 (CA-1): la contraseña del CSV nunca viaja al servidor.
    expect(JSON.stringify(filasEnviadas)).not.toContain('Prueba#2026');

    expect(result.current.resultado.resumen).toEqual({ total: 2, creados: 1, duplicados: 0, errores: 1 });
  });

  it('reintenta un lote que recibe 429 y luego continúa', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    usuariosService.importarLote
      .mockRejectedValueOnce(Object.assign(new Error('Demasiadas solicitudes'), { status: 429, retryAfter: 1 }))
      .mockResolvedValueOnce({ data: { filas: [{ fila: 2, estado: 'CREADO', email: 'x@mail.com', mensajes: [] }] } });

    const { result } = renderHook(() => useImportacion(), { wrapper: StrictMode });
    await act(() => result.current.seleccionar(archivo()));
    await act(async () => {
      const promesa = result.current.procesar();
      await vi.advanceTimersByTimeAsync(1500);
      await promesa;
    });

    expect(usuariosService.importarLote).toHaveBeenCalledTimes(2);
    expect(result.current.resultado.resumen.creados).toBe(1);
    vi.useRealTimers();
  });
});
