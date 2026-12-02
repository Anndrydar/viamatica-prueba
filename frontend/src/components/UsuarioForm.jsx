import { useEffect, useRef, useState } from 'react';
import { erroresDeCampo } from '../api/client';
import { calcularCambios, resumenCreacion } from '../utils/cambios';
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

const CAMPOS_CREAR = ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'username', 'password'];
const CAMPOS_EDITAR = [...CAMPOS_CREAR, 'estado'];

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
 *
 * Spec 006: guardar tiene dos pasos dentro del mismo diálogo.
 *   1. Editar: se valida al pulsar guardar.
 *   2. Confirmar: resumen (crear) o solo los campos modificados (editar).
 * onSubmit solo se llama al confirmar. Al editar se envían solo los cambios.
 */
export default function UsuarioForm({ usuario, esPropio = false, onSubmit, onCancel }) {
  const crear = !usuario;
  const original = useRef(desdeUsuario(usuario)).current;
  const [form, setForm] = useState(original);
  const [errores, setErrores] = useState({});
  const [error, setError] = useState('');
  const [aviso, setAviso] = useState('');
  const [confirmacion, setConfirmacion] = useState(null); // { datos, filas }
  const [guardando, setGuardando] = useState(false);
  const tituloConfirmacion = useRef(null);

  // Accesibilidad: al pasar a la confirmación, el foco va a su título.
  useEffect(() => {
    if (confirmacion) tituloConfirmacion.current?.focus();
  }, [confirmacion]);

  const cambiar = (e) => {
    const { name, value, type, checked } = e.target;
    setForm((f) => ({ ...f, [name]: type === 'checkbox' ? checked : value }));
    setErrores((er) => ({ ...er, [name]: undefined }));
    setAviso('');
  };

  // Paso 1 → 2: valida y prepara la confirmación. Todavía no llama al API.
  const revisar = (e) => {
    e.preventDefault();
    setError('');
    setAviso('');

    const nuevos = validarUsuario(form, { crear, esAdmin: true });
    setErrores(nuevos);
    if (Object.keys(nuevos).length) return;

    if (crear) {
      const datos = { ...form, fecha_nacimiento: form.fecha_nacimiento || null };
      delete datos.estado;
      setConfirmacion({ datos, filas: resumenCreacion(form, CAMPOS_CREAR) });
      return;
    }

    const campos = esPropio ? CAMPOS_CREAR : CAMPOS_EDITAR;
    const cambios = calcularCambios(original, form, campos);

    if (!cambios.length) {
      setAviso('No hay cambios para guardar.');
      return;
    }

    // Solo se envían los campos modificados.
    const datos = Object.fromEntries(cambios.map(({ campo }) => [
      campo,
      campo === 'fecha_nacimiento' ? (form.fecha_nacimiento || null) : form[campo],
    ]));
    setConfirmacion({ datos, filas: cambios });
  };

  // Paso 2: confirmado → recién aquí se guarda.
  const guardar = async () => {
    setGuardando(true);
    try {
      await onSubmit(confirmacion.datos);
    } catch (err) {
      // Si el servidor rechaza (422), se vuelve al formulario con los errores.
      setErrores(erroresDeCampo(err));
      setError(err.message);
      setConfirmacion(null);
      setGuardando(false);
    }
  };

  if (confirmacion) {
    return (
      <section className="confirmacion" aria-labelledby="titulo-confirmacion">
        <h3 id="titulo-confirmacion" ref={tituloConfirmacion} tabIndex={-1} className="confirmacion__titulo">
          {crear ? '¿Crear este usuario?' : '¿Guardar estos cambios?'}
        </h3>
        <p className="muted small">
          {crear
            ? 'Revisa los datos antes de crear la cuenta. El correo se generará automáticamente.'
            : `Se modificará${confirmacion.filas.length === 1 ? '' : 'n'} ${confirmacion.filas.length} dato${confirmacion.filas.length === 1 ? '' : 's'} de ${usuario.username}.`}
        </p>

        {crear ? (
          <dl className="details confirmacion__datos">
            {confirmacion.filas.map((f) => (
              <div key={f.campo}><dt>{f.etiqueta}</dt><dd>{f.valor}</dd></div>
            ))}
          </dl>
        ) : (
          <table className="table confirmacion__cambios">
            <caption className="sr-only">Cambios a guardar</caption>
            <thead>
              <tr><th scope="col">Dato</th><th scope="col">Antes</th><th scope="col">Después</th></tr>
            </thead>
            <tbody>
              {confirmacion.filas.map((f) => (
                <tr key={f.campo}>
                  <td data-label="Dato">{f.etiqueta}</td>
                  <td data-label="Antes" className="cell-sub">{f.antes}</td>
                  <td data-label="Después"><strong>{f.despues}</strong></td>
                </tr>
              ))}
            </tbody>
          </table>
        )}

        <div className="form-actions">
          <Button variant="ghost" onClick={() => setConfirmacion(null)} disabled={guardando}>Volver a editar</Button>
          <Button onClick={guardar} loading={guardando}>
            {crear ? 'Sí, crear usuario' : 'Sí, guardar cambios'}
          </Button>
        </div>
      </section>
    );
  }

  return (
    <form onSubmit={revisar} noValidate className="form-grid">
      <div className="form-grid__full">
        <Alert tipo="error">{error}</Alert>
        <Alert tipo="info">{aviso}</Alert>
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
        <Button variant="ghost" onClick={onCancel}>Cancelar</Button>
        <Button type="submit">{crear ? 'Crear usuario' : 'Guardar cambios'}</Button>
      </div>
    </form>
  );
}
