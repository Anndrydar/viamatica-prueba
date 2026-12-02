import { useState } from 'react';
import { Link } from 'react-router-dom';
import { erroresDeCampo } from '../api/client';
import { usuariosService } from '../services/usuariosService';
import { useAuth } from '../context/AuthContext';
import { Alert, Button, Field, PageHeader } from '../components/ui';
import { usernameValido } from '../utils/validaciones';

/**
 * El usuario común solo edita sus datos permitidos: nombres, apellidos,
 * fecha de nacimiento y username. La identificación, el estado y la
 * contraseña no se cambian aquí (el backend también lo impide).
 */
export default function MiCuenta() {
  const { usuario, recargarPerfil } = useAuth();
  const persona = usuario.persona ?? {};

  const [form, setForm] = useState({
    nombres: persona.nombres ?? '',
    apellidos: persona.apellidos ?? '',
    fecha_nacimiento: persona.fecha_nacimiento ?? '',
    username: usuario.username,
  });
  const [errores, setErrores] = useState({});
  const [mensaje, setMensaje] = useState({ tipo: '', texto: '' });
  const [guardando, setGuardando] = useState(false);

  const cambiar = (e) => {
    setForm((f) => ({ ...f, [e.target.name]: e.target.value }));
    setErrores((er) => ({ ...er, [e.target.name]: undefined }));
  };

  const guardar = async (e) => {
    e.preventDefault();
    setMensaje({ tipo: '', texto: '' });

    const nuevos = {};
    if (!form.nombres.trim()) nuevos.nombres = 'Ingresa tus nombres.';
    if (!form.apellidos.trim()) nuevos.apellidos = 'Ingresa tus apellidos.';
    if (!usernameValido(form.username)) nuevos.username = 'De 8 a 20 letras o números, con una mayúscula y un número.';
    setErrores(nuevos);
    if (Object.keys(nuevos).length) return;

    setGuardando(true);
    try {
      await usuariosService.actualizar(usuario.id, {
        ...form,
        fecha_nacimiento: form.fecha_nacimiento || null,
      });
      await recargarPerfil();
      setMensaje({ tipo: 'success', texto: 'Tus datos se guardaron.' });
    } catch (err) {
      setErrores(erroresDeCampo(err));
      setMensaje({ tipo: 'error', texto: err.message });
    } finally {
      setGuardando(false);
    }
  };

  return (
    <>
      <PageHeader titulo="Mi cuenta" descripcion="Actualiza tu información personal." />

      <section className="card card--narrow">
        <Alert tipo={mensaje.tipo} onClose={() => setMensaje({ tipo: '', texto: '' })}>{mensaje.texto}</Alert>

        <form onSubmit={guardar} noValidate className="form-grid">
          <Field label="Nombres" name="nombres" value={form.nombres} onChange={cambiar} error={errores.nombres} autoComplete="given-name" />
          <Field label="Apellidos" name="apellidos" value={form.apellidos} onChange={cambiar} error={errores.apellidos} autoComplete="family-name" />
          <Field label="Identificación" value={persona.identificacion ?? ''} readOnly disabled hint="Solo un administrador puede modificarla." />
          <Field label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={form.fecha_nacimiento} onChange={cambiar} error={errores.fecha_nacimiento} />
          <Field label="Usuario" name="username" value={form.username} onChange={cambiar} error={errores.username} autoComplete="username" />
          <Field label="Correo" value={usuario.email} readOnly disabled hint="Generado automáticamente." />
          <Field
            label="Tipo de usuario"
            value={usuario.tipo_usuario ?? 'Sin tipo'}
            readOnly
            disabled
            hint="Define qué puedes hacer en el sistema. Lo asigna un administrador."
          />

          <div className="form-grid__full form-actions">
            <Link hidden to="/recuperar-password" className="link small">Cambiar contraseña</Link>
            <Button type="submit" loading={guardando}>Guardar cambios</Button>
          </div>
        </form>
      </section>
    </>
  );
}
