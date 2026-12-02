import { Badge } from './ui';

/**
 * Spec 002: etiqueta del tipo de usuario, reutilizada en el listado,
 * la bienvenida, mi cuenta y el menú lateral.
 */
export default function TipoUsuarioBadge({ tipo }) {
  if (tipo === 'Administrador') return <Badge tipo="admin">Administrador</Badge>;
  if (tipo === 'Usuario') return <Badge tipo="usuario">Usuario</Badge>;
  if (tipo) return <Badge tipo="usuario">{tipo}</Badge>;

  // Caso anómalo (cuenta sin rol): se muestra sin romper la pantalla (RF-6).
  return <Badge tipo="inactivo">Sin tipo</Badge>;
}
