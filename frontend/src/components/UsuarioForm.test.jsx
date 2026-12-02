// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import UsuarioForm from './UsuarioForm';

afterEach(cleanup);

const escribir = (etiqueta, valor) => fireEvent.change(screen.getByLabelText(etiqueta), { target: { value: valor } });
const pulsar = (texto) => fireEvent.click(screen.getByRole('button', { name: texto }));

const llenarNuevo = () => {
  escribir('Nombres', 'Juan Alberto');
  escribir('Apellidos', 'Piguave Loor');
  escribir('Identificación', '1203574901');
  escribir('Usuario', 'JuanP2026');
  escribir('Contraseña', 'Prueba#2026');
};

const existente = {
  id: 7,
  username: 'JuanP2026',
  estado: true,
  persona: { nombres: 'Juan Alberto', apellidos: 'Piguave Loor', identificacion: '1203574901', fecha_nacimiento: '1998-05-15' },
};

describe('UsuarioForm: confirmar antes de guardar (spec 006)', () => {
  it('CA-1 y CA-2: crear muestra el resumen y solo guarda al confirmar', async () => {
    const onSubmit = vi.fn().mockResolvedValue();
    render(<UsuarioForm onSubmit={onSubmit} onCancel={() => {}} />);

    llenarNuevo();
    pulsar('Crear usuario');

    expect(screen.getByRole('heading', { name: '¿Crear este usuario?' })).toBeTruthy();
    expect(screen.getByText('JuanP2026')).toBeTruthy();
    expect(screen.queryByText('Prueba#2026')).toBeNull(); // la contraseña no se muestra
    expect(onSubmit).not.toHaveBeenCalled();

    pulsar('Sí, crear usuario');
    await waitFor(() => expect(onSubmit).toHaveBeenCalledTimes(1));
    expect(onSubmit.mock.calls[0][0]).toMatchObject({ username: 'JuanP2026', identificacion: '1203574901' });
  });

  it('CA-3: "Volver a editar" conserva lo escrito', () => {
    render(<UsuarioForm onSubmit={vi.fn()} onCancel={() => {}} />);

    llenarNuevo();
    pulsar('Crear usuario');
    pulsar('Volver a editar');

    expect(screen.getByLabelText('Nombres').value).toBe('Juan Alberto');
    expect(screen.getByLabelText('Usuario').value).toBe('JuanP2026');
  });

  it('no confirma si el formulario es inválido', () => {
    const onSubmit = vi.fn();
    render(<UsuarioForm onSubmit={onSubmit} onCancel={() => {}} />);

    escribir('Nombres', 'Juan');
    pulsar('Crear usuario');

    expect(screen.queryByRole('heading', { name: '¿Crear este usuario?' })).toBeNull();
    expect(onSubmit).not.toHaveBeenCalled();
  });

  it('CA-4: editar muestra solo lo modificado y envía solo esos campos', async () => {
    const onSubmit = vi.fn().mockResolvedValue();
    render(<UsuarioForm usuario={existente} onSubmit={onSubmit} onCancel={() => {}} />);

    escribir('Nombres', 'Juan Carlos');
    fireEvent.click(screen.getByLabelText('Cuenta activa'));
    pulsar('Guardar cambios');

    const filas = screen.getAllByRole('row').slice(1).map((f) => f.textContent);
    expect(filas).toEqual(['NombresJuan AlbertoJuan Carlos', 'CuentaActivaInactiva']);

    pulsar('Sí, guardar cambios');
    await waitFor(() => expect(onSubmit).toHaveBeenCalledWith({ nombres: 'Juan Carlos', estado: false }));
  });

  it('CA-5: sin cambios informa y no llama al API', () => {
    const onSubmit = vi.fn();
    render(<UsuarioForm usuario={existente} onSubmit={onSubmit} onCancel={() => {}} />);

    pulsar('Guardar cambios');

    expect(screen.getByText('No hay cambios para guardar.')).toBeTruthy();
    expect(onSubmit).not.toHaveBeenCalled();
  });

  it('si el servidor rechaza, vuelve al formulario con el error', async () => {
    const onSubmit = vi.fn().mockRejectedValue(Object.assign(new Error('El username ya está en uso.'), {
      status: 422,
      errors: { username: ['El username ya está en uso.'] },
    }));
    render(<UsuarioForm onSubmit={onSubmit} onCancel={() => {}} />);

    llenarNuevo();
    pulsar('Crear usuario');
    pulsar('Sí, crear usuario');

    await waitFor(() => expect(screen.getByLabelText('Usuario')).toBeTruthy());
    expect(screen.getAllByText('El username ya está en uso.').length).toBeGreaterThan(0);
  });
});
