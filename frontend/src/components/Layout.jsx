import { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { iniciales, nombreCompleto } from '../utils/formato';
import AvisoInactividad from './AvisoInactividad';
import Icon from './Icon';
import TipoUsuarioBadge from './TipoUsuarioBadge';
import { ConfirmDialog } from './ui';

export default function Layout() {
  const { usuario, menu, logout } = useAuth();
  const [abierto, setAbierto] = useState(false);
  const [confirmarSalida, setConfirmarSalida] = useState(false);
  const [saliendo, setSaliendo] = useState(false);
  const location = useLocation();
  const navigate = useNavigate();

  // Cerrar el menú móvil al navegar.
  useEffect(() => setAbierto(false), [location.pathname]);

  // Spec 001: solo se sale tras confirmar en el diálogo.
  const salir = async () => {
    if (saliendo) return; // RF-5: un solo cierre aunque se pulse dos veces
    setSaliendo(true);

    const confirmado = await logout();

    navigate('/login', {
      replace: true,
      state: {
        avisoSalida: confirmado
          ? { tipo: 'success', texto: 'Cerraste sesión correctamente.' }
          : {
            tipo: 'warning',
            texto: 'Cerraste sesión en este equipo. No pudimos confirmarlo con el servidor; la sesión se cerrará sola por inactividad.',
          },
      },
    });
  };

  return (
    <div className="app">
      <a href="#contenido" className="skip-link">Saltar al contenido</a>

      <header className="topbar">
        <button
          type="button"
          className="icon-btn"
          onClick={() => setAbierto((v) => !v)}
          aria-label={abierto ? 'Cerrar menú' : 'Abrir menú'}
          aria-expanded={abierto}
          aria-controls="sidebar"
        >
          <Icon name={abierto ? 'close' : 'menu'} />
        </button>
        <span className="brand">Usuarios</span>
      </header>

      <aside id="sidebar" className={`sidebar ${abierto ? 'sidebar--open' : ''}`}>
        <div className="brand brand--sidebar">Usuarios</div>

        {/* Menú cargado desde la base de datos según el rol (GET /api/menu). */}
        <nav aria-label="Menú principal" className="nav">
          <ul>
            {menu.map((opcion) => (
              <li key={opcion.id}>
                <NavLink to={opcion.url} end className="nav__link">
                  <Icon name={opcion.icono} />
                  <span>{opcion.nombre}</span>
                </NavLink>
                {opcion.hijos.length > 0 && (
                  <ul className="nav__children">
                    {opcion.hijos.map((hijo) => (
                      <li key={hijo.id}>
                        <NavLink to={hijo.url} end className="nav__link">{hijo.nombre}</NavLink>
                      </li>
                    ))}
                  </ul>
                )}
              </li>
            ))}
          </ul>
        </nav>

        <div className="sidebar__footer">
          <div className="sidebar__user">
            <span className="avatar" aria-hidden="true">{iniciales(usuario)}</span>
            <div className="sidebar__user-info">
              <strong>{nombreCompleto(usuario)}</strong>
              <TipoUsuarioBadge tipo={usuario?.tipo_usuario} />
            </div>
          </div>
          <button type="button" className="btn btn--ghost btn--block btn--logout" onClick={() => setConfirmarSalida(true)}>
            <Icon name="logout" size={16} />
            <span>Cerrar sesión</span>
          </button>
        </div>
      </aside>

      <ConfirmDialog
        abierto={confirmarSalida}
        titulo="¿Cerrar sesión?"
        mensaje="Saldrás del sistema en este navegador. Para volver a entrar necesitarás tu usuario y contraseña."
        textoConfirmar="Cerrar sesión"
        cargando={saliendo}
        onConfirm={salir}
        onClose={() => !saliendo && setConfirmarSalida(false)}
      />

      {abierto && <div className="backdrop" onClick={() => setAbierto(false)} aria-hidden="true" />}

      <main id="contenido" className="main" tabIndex={-1}>
        <Outlet />
      </main>

      <AvisoInactividad />
    </div>
  );
}
