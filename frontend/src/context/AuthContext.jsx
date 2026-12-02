import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { SESION_EXPIRADA, TOKEN_KEY, tokenStore } from '../api/client';
import { authService } from '../services/authService';
import { perfilService } from '../services/perfilService';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [usuario, setUsuario] = useState(null);
  const [perfil, setPerfil] = useState(null);
  const [menu, setMenu] = useState([]);
  const [cargando, setCargando] = useState(Boolean(tokenStore.get()));
  const [aviso, setAviso] = useState('');

  const limpiar = useCallback(() => {
    tokenStore.clear();
    setUsuario(null);
    setPerfil(null);
    setMenu([]);
  }, []);

  const cargarSesion = useCallback(async () => {
    const [datosPerfil, opciones] = await Promise.all([perfilService.obtener(), perfilService.menu()]);
    // El servidor informa cuándo vence la sesión y su tiempo de inactividad.
    tokenStore.setVigencia(datosPerfil.sesion ?? {});
    setPerfil(datosPerfil);
    setUsuario(datosPerfil.usuario);
    setMenu(opciones);
  }, []);

  // Sincroniza las pestañas (spec 005): comparten el token en localStorage.
  useEffect(() => {
    const alCambiar = (evento) => {
      if (evento.key !== TOKEN_KEY) return;

      if (!evento.newValue) {
        setUsuario(null);
        setPerfil(null);
        setMenu([]);
        setAviso('Se cerró la sesión desde otra pestaña.');
      } else {
        cargarSesion().catch(limpiar);
      }
    };

    window.addEventListener('storage', alCambiar);
    return () => window.removeEventListener('storage', alCambiar);
  }, [cargarSesion, limpiar]);

  // Restaurar sesión al recargar la página.
  useEffect(() => {
    if (!tokenStore.get()) return;

    cargarSesion()
      .catch(limpiar)
      .finally(() => setCargando(false));
  }, [cargarSesion, limpiar]);

  // Cualquier 401 del API cierra la sesión local y muestra el motivo del servidor.
  useEffect(() => {
    const alExpirar = (evento) => {
      limpiar();
      setAviso(evento.detail || 'Tu sesión expiró o fue cerrada. Inicia sesión nuevamente.');
    };

    window.addEventListener(SESION_EXPIRADA, alExpirar);
    return () => window.removeEventListener(SESION_EXPIRADA, alExpirar);
  }, [limpiar]);

  // Cierre proactivo al llegar la hora de expiración, sin esperar otra solicitud.
  useEffect(() => {
    const expira = tokenStore.expiraEn();
    if (!usuario || !expira) return undefined;

    const restante = expira.getTime() - Date.now();
    const id = setTimeout(() => {
      limpiar();
      setAviso('Tu sesión expiró por tiempo. Inicia sesión nuevamente.');
    }, Math.max(0, restante));

    return () => clearTimeout(id);
  }, [usuario, limpiar]);

  const login = useCallback(async (credenciales) => {
    await authService.login(credenciales);
    setAviso('');
    await cargarSesion();
  }, [cargarSesion]);

  /**
   * Spec 001 (RF-3, RF-4): siempre limpia la sesión local, aunque el servidor
   * no responda. Devuelve true si el servidor confirmó el cierre.
   * Un 401 significa que la sesión ya estaba cerrada: también cuenta como éxito.
   */
  const logout = useCallback(async () => {
    try {
      await authService.logout();
      return true;
    } catch (error) {
      if (error?.status === 401) {
        // El cliente ya avisó "sesión expirada"; aquí el cierre fue voluntario.
        setAviso('');
        return true;
      }
      return false;
    } finally {
      limpiar();
    }
  }, [limpiar]);

  const valor = useMemo(() => ({
    usuario,
    perfil,
    menu,
    cargando,
    aviso,
    esAdmin: Boolean(usuario?.es_administrador),
    login,
    logout,
    recargarPerfil: cargarSesion,
    limpiarAviso: () => setAviso(''),
    // Cierre local con motivo (p. ej. inactividad detectada en el navegador).
    cerrarPorMotivo: (motivo) => {
      limpiar();
      setAviso(motivo);
    },
  }), [usuario, perfil, menu, cargando, aviso, login, logout, cargarSesion, limpiar]);

  return <AuthContext.Provider value={valor}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
