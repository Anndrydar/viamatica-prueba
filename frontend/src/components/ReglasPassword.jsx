import { REGLAS_PASSWORD } from '../utils/validaciones';
import Icon from './Icon';

export default function ReglasPassword({ valor }) {
  return (
    <ul className="rules" aria-label="Requisitos de la contraseña">
      {REGLAS_PASSWORD.map((regla) => {
        const ok = regla.ok(valor);
        return (
          <li key={regla.id} className={ok ? 'rules__item rules__item--ok' : 'rules__item'}>
            <Icon name={ok ? 'check' : 'close'} size={14} />
            <span>{regla.texto}</span>
            <span className="sr-only">{ok ? 'cumplido' : 'pendiente'}</span>
          </li>
        );
      })}
    </ul>
  );
}
