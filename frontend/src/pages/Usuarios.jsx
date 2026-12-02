import { useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from '../components/Icon';
import TipoUsuarioBadge from '../components/TipoUsuarioBadge';
import UsuarioForm from '../components/UsuarioForm';
import {
  Alert, Badge, Button, ConfirmDialog, EmptyState, Loading, Modal, PageHeader, Pagination,
} from '../components/ui';
import { useAuth } from '../context/AuthContext';
import { useUsuarios } from '../hooks/useUsuarios';
import { usuariosService } from '../services/usuariosService';
import { estadoUsuario, formatearFechaHora, nombreCompleto } from '../utils/formato';

const COLUMNAS_ORDENABLES = {
  username: 'Usuario',
  email: 'Correo',
  last_login_at: 'Último acceso',
};

function Encabezado({ columna, filtros, onOrdenar }) {
  const activo = filtros.ordenar_por === columna;
  const sentido = activo ? (filtros.direccion === 'asc' ? 'ascending' : 'descending') : 'none';

  return (
    <th scope="col" aria-sort={sentido}>
      <button type="button" className="th-sort" onClick={() => onOrdenar(columna)}>
        {COLUMNAS_ORDENABLES[columna]}
        {activo && <Icon name={filtros.direccion === 'asc' ? 'arrowUp' : 'arrowDown'} size={14} />}
      </button>
    </th>
  );
}

/**
 * Acciones que se confirman antes de ejecutarse. Cada una define su texto y
 * su efecto; el diálogo es uno solo.
 */
const ACCIONES = {
  eliminar: {
    titulo: 'Eliminar usuario',
    mensaje: (u) => `${nombreCompleto(u)} (${u.username}) se eliminará y dejará de aparecer en el listado. Sus sesiones se cerrarán. Si solo quieres impedir su acceso, usa Editar y desmarca "Cuenta activa".`,
    confirmar: 'Sí, eliminar',
    peligro: true,
    ejecutar: (u) => usuariosService.eliminar(u.id),
  },
  desbloquear: {
    titulo: 'Desbloquear cuenta',
    mensaje: (u) => `${nombreCompleto(u)} (${u.username}) podrá iniciar sesión nuevamente y su contador de intentos fallidos volverá a cero.`,
    confirmar: 'Sí, desbloquear',
    ejecutar: (u) => usuariosService.desbloquear(u.id),
  },
  // Spec 007: nuevo enlace para una cuenta importada que aún no se activa.
  reenviarActivacion: {
    titulo: 'Reenviar enlace de activación',
    mensaje: (u) => `Se enviará un nuevo enlace a ${u.email} para que ${nombreCompleto(u)} cree su contraseña. El enlace anterior dejará de funcionar.`,
    confirmar: 'Sí, reenviar',
    ejecutar: (u) => usuariosService.reenviarActivacion(u.id),
  },
};

export default function Usuarios() {
  const { usuario: actual } = useAuth();
  const { filtros, resultado, cargando, error, cambiarFiltro, ordenar, limpiar, recargar } = useUsuarios();

  const [formulario, setFormulario] = useState({ abierto: false, usuario: null });
  const [confirmacion, setConfirmacion] = useState(null);
  const [procesando, setProcesando] = useState(false);
  const [aviso, setAviso] = useState({ tipo: '', texto: '' });

  const usuarios = resultado?.data ?? [];
  const hayFiltros = filtros.buscar || filtros.estado || filtros.rol;

  // Regla de negocio: un administrador no modifica a otro administrador.
  const editable = (u) => !u.es_administrador || u.id === actual.id;

  const guardar = async (datos) => {
    const { usuario } = formulario;
    const respuesta = usuario
      ? await usuariosService.actualizar(usuario.id, datos)
      : await usuariosService.crear(datos);

    setFormulario({ abierto: false, usuario: null });
    setAviso({
      tipo: 'success',
      texto: usuario
        ? 'Usuario actualizado.'
        : `Usuario creado con el correo ${respuesta.data.email}.`,
    });
    recargar();
  };

  const confirmar = async () => {
    const { accion, usuario } = confirmacion;
    setProcesando(true);
    try {
      const respuesta = await ACCIONES[accion].ejecutar(usuario);
      setAviso({ tipo: 'success', texto: respuesta.message });
      recargar();
    } catch (err) {
      setAviso({ tipo: 'error', texto: err.message });
    } finally {
      setProcesando(false);
      setConfirmacion(null);
    }
  };

  return (
    <>
      <PageHeader
        titulo="Usuarios"
        descripcion={resultado ? `${resultado.total} registrados` : 'Gestión de cuentas'}
        acciones={(
          <>
            <Link to="/usuarios/importar" className="btn btn--ghost">
              <Icon name="upload" size={16} /><span>Importar</span>
            </Link>
            <Button icon="plus" onClick={() => setFormulario({ abierto: true, usuario: null })}>
              Nuevo usuario
            </Button>
          </>
        )}
      />

      <Alert tipo={aviso.tipo} onClose={() => setAviso({ tipo: '', texto: '' })}>{aviso.texto}</Alert>

      <div className="toolbar" role="search">
        <div className="search">
          <Icon name="search" size={16} />
          <label htmlFor="buscar" className="sr-only">Buscar</label>
          <input
            id="buscar"
            type="search"
            placeholder="Buscar por nombre, usuario, correo o identificación"
            value={filtros.buscar}
            onChange={(e) => cambiarFiltro('buscar', e.target.value)}
          />
        </div>

        <label htmlFor="estado" className="sr-only">Estado</label>
        <select id="estado" value={filtros.estado} onChange={(e) => cambiarFiltro('estado', e.target.value)}>
          <option value="">Todos los estados</option>
          <option value="activo">Activos</option>
          <option value="inactivo">Inactivos</option>
          <option value="bloqueado">Bloqueados</option>
          <option value="pendiente">Pendientes de activación</option>
        </select>

        <label htmlFor="rol" className="sr-only">Tipo de usuario</label>
        <select id="rol" value={filtros.rol} onChange={(e) => cambiarFiltro('rol', e.target.value)}>
          <option value="">Todos los tipos</option>
          <option value="Usuario">Solo usuarios</option>
          <option value="Administrador">Solo administradores</option>
        </select>

        <label htmlFor="por-pagina" className="sr-only">Filas por página</label>
        <select id="por-pagina" value={filtros.per_page} onChange={(e) => cambiarFiltro('per_page', Number(e.target.value))}>
          {[10, 25, 50].map((n) => <option key={n} value={n}>{n} por página</option>)}
        </select>

        {hayFiltros && <Button variant="link" onClick={limpiar}>Limpiar filtros</Button>}
      </div>

      <Alert tipo="error">{error}</Alert>

      <section className="card card--flush" aria-busy={cargando}>
        {cargando && !resultado ? (
          <Loading />
        ) : usuarios.length === 0 ? (
          <EmptyState titulo={hayFiltros ? 'Sin resultados' : 'Aún no hay usuarios'}>
            {hayFiltros ? 'Prueba con otros filtros.' : 'Crea el primero o importa un archivo CSV.'}
          </EmptyState>
        ) : (
          <div className={`table-wrap ${cargando ? 'is-loading' : ''}`}>
            <table className="table">
              <caption className="sr-only">Listado de usuarios</caption>
              <thead>
                <tr>
                  <th scope="col">Nombre</th>
                  <Encabezado columna="username" filtros={filtros} onOrdenar={ordenar} />
                  <Encabezado columna="email" filtros={filtros} onOrdenar={ordenar} />
                  <th scope="col">Tipo de usuario</th>
                  <th scope="col">Estado</th>
                  <Encabezado columna="last_login_at" filtros={filtros} onOrdenar={ordenar} />
                  <th scope="col"><span className="sr-only">Acciones</span></th>
                </tr>
              </thead>
              <tbody>
                {usuarios.map((u) => {
                  const estado = estadoUsuario(u);
                  return (
                    <tr key={u.id}>
                      <td data-label="Nombre">
                        <span className="cell-main">{nombreCompleto(u)}</span>
                        <span className="cell-sub">{u.persona?.identificacion}</span>
                      </td>
                      <td data-label="Usuario">{u.username}</td>
                      <td data-label="Correo">{u.email}</td>
                      <td data-label="Tipo de usuario"><TipoUsuarioBadge tipo={u.tipo_usuario} /></td>
                      <td data-label="Estado"><Badge tipo={estado.clave}>{estado.texto}</Badge></td>
                      <td data-label="Último acceso">{formatearFechaHora(u.last_login_at)}</td>
                      <td className="cell-actions">
                        {editable(u) ? (
                          <>
                            {u.bloqueado && !u.es_administrador && (
                              <button
                                type="button"
                                className="icon-btn"
                                onClick={() => setConfirmacion({ accion: 'desbloquear', usuario: u })}
                                aria-label={`Desbloquear a ${u.username}`}
                                title="Desbloquear"
                              >
                                <Icon name="unlock" size={16} />
                              </button>
                            )}
                            {/*u.pendiente_activacion && !u.es_administrador && (
                              <button
                                type="button"
                                hidden
                                className="icon-btn"
                                onClick={() => setConfirmacion({ accion: 'reenviarActivacion', usuario: u })}
                                aria-label={`Reenviar enlace de activación a ${u.username}`}
                                title="Reenviar enlace de activación"
                              >
                                <Icon name="mail" size={16} />
                              </button>
                            )*/}
                            <button
                              type="button"
                              className="icon-btn"
                              onClick={() => setFormulario({ abierto: true, usuario: u })}
                              aria-label={`Editar a ${u.username}`}
                              title="Editar"
                            >
                              <Icon name="edit" size={16} />
                            </button>
                            {u.id !== actual.id && (
                              <button
                                type="button"
                                className="icon-btn icon-btn--danger"
                                onClick={() => setConfirmacion({ accion: 'eliminar', usuario: u })}
                                aria-label={`Eliminar a ${u.username}`}
                                title="Eliminar"
                              >
                                <Icon name="trash" size={16} />
                              </button>
                            )}
                          </>
                        ) : (
                          <span className="cell-sub" title="No se puede modificar a otro administrador">Protegido</span>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {resultado && (
          <Pagination
            pagina={resultado.current_page}
            ultimaPagina={resultado.last_page}
            total={resultado.total}
            desde={resultado.from}
            hasta={resultado.to}
            onChange={(p) => cambiarFiltro('page', p)}
          />
        )}
      </section>

      <Modal
        abierto={formulario.abierto}
        titulo={formulario.usuario ? `Editar ${formulario.usuario.username}` : 'Nuevo usuario'}
        onClose={() => setFormulario({ abierto: false, usuario: null })}
        ancho="lg"
      >
        <UsuarioForm
          key={formulario.usuario?.id ?? 'nuevo'}
          usuario={formulario.usuario}
          esPropio={formulario.usuario?.id === actual.id}
          onSubmit={guardar}
          onCancel={() => setFormulario({ abierto: false, usuario: null })}
        />
      </Modal>

      <ConfirmDialog
        abierto={Boolean(confirmacion)}
        titulo={confirmacion ? ACCIONES[confirmacion.accion].titulo : ''}
        mensaje={confirmacion ? ACCIONES[confirmacion.accion].mensaje(confirmacion.usuario) : ''}
        textoConfirmar={confirmacion ? ACCIONES[confirmacion.accion].confirmar : ''}
        peligro={Boolean(confirmacion && ACCIONES[confirmacion.accion].peligro)}
        cargando={procesando}
        onConfirm={confirmar}
        onClose={() => setConfirmacion(null)}
      />
    </>
  );
}
