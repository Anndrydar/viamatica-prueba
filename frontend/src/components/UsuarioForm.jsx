import { useState } from 'react';
import { erroresDeCampo } from '../api/client';
import { validarUsuario } from '../utils/validaciones';
import ReglasPassword from './ReglasPassword';
import { Alert, Button, Field, PasswordField } from './ui';

const VACIO = {
  nombres: '',
  apellidos: '',
  identificacion: '',
  fecha_nacimiento: '',
  username: '',
  password: '',
  estado: true,
};

function desdeUsuario(usuario) {
  if (!usuario) return VACIO;
  return {
    nombres: usuario.persona?.nombres ?? '',
    apellidos: usuario.persona?.apellidos ?? '',
    identificacion: usuario.persona?.identificacion ?? '',
    fecha_nacimiento: usuario.persona?.fecha_nacimiento ?? '',
    username: usuario.username,
    password: '',
    estado: usuario.estado,
  };
}

/**
 * Formulario de creación/edición usado por el administrador.
 * onSubmit recibe solo los datos a enviar; los errores del servidor
 * (422) se muestran en el campo correspondiente.
 */
export default function UsuarioForm({ usuario, esPropio = false, onSubmit, onCancel }) {
  const crear = !usuario;
  const [form, setForm] = useState(() => desdeUsuario(usuario));
  const [errores, setErrores] = useState({});
  const [error, setError] = useState('');
  const [guardando, setGuardando] = useState(false);

  const cambiar = (e) => {
    const { name, value, type, checked } = e.target;
    setForm((f) => ({ ...f, [name]: type === 'checkbox' ? checked : value }));
    setErrores((er) => ({ ...er, [name]: undefined }));
  };

  const enviar = async (e) => {
    e.preventDefault();
    setError('');

    const nuevos = validarUsuario(form, { crear, esAdmin: true });
    setErrores(nuevos);
    if (Object.keys(nuevos).length) return;

    const datos = { ...form, fecha_nacimiento: form.fecha_nacimiento || null };
    if (!datos.password) delete datos.password;
    if (crear || esPropio) delete datos.estado;

    setGuardando(true);
    try {
      await onSubmit(datos);
    } catch (err) {
      setErrores(erroresDeCampo(err));
      setError(err.message);
      setGuardando(false);
    }
  };

  return (
    <form onSubmit={enviar} noValidate className="form-grid">
      <div className="form-grid__full">
        <Alert tipo="error">{error}</Alert>
      </div>

      <Field label="Nombres" name="nombres" value={form.nombres} onChange={cambiar} error={errores.nombres} autoFocus />
      <Field label="Apellidos" name="apellidos" value={form.apellidos} onChange={cambiar} error={errores.apellidos} />
      <Field
        label="Identificación"
        name="identificacion"
        inputMode="numeric"
        maxLength={10}
        value={form.identificacion}
        onChange={cambiar}
        error={errores.identificacion}
      />
      <Field label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={form.fecha_nacimiento ?? ''} onChange={cambiar} error={errores.fecha_nacimiento} />
      <Field
        label="Usuario"
        name="username"
        value={form.username}
        onChange={cambiar}
        error={errores.username}
        hint="8 a 20 caracteres, una mayúscula y un número."
        autoComplete="off"
      />
      <PasswordField
        label={crear ? 'Contraseña' : 'Nueva contraseña (opcional)'}
        name="password"
        value={form.password}
        onChange={cambiar}
        error={errores.password}
        autoComplete="new-password"
      />

      {(crear || form.password) && (
        <div className="form-grid__full">
          <ReglasPassword valor={form.password} />
        </div>
      )}

      {crear ? (
        <p className="form-grid__full muted small">
          El correo se genera automáticamente con la inicial del nombre, el primer apellido y la inicial del segundo.
        </p>
      ) : !esPropio && (
        <label className="switch form-grid__full">
          <input type="checkbox" name="estado" checked={form.estado} onChange={cambiar} />
          <span>Cuenta activa</span>
        </label>
      )}

      <div className="form-grid__full form-actions">
        <Button variant="ghost" onClick={onCancel} disabled={guardando}>Cancelar</Button>
        <Button type="submit" loading={guardando}>{crear ? 'Crear usuario' : 'Guardar cambios'}</Button>
      </div>
    </form>
  );
}
