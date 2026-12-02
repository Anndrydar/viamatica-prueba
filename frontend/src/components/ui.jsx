import { useEffect, useId, useRef, useState } from 'react';
import Icon from './Icon';

export function Field({ label, error, hint, as = 'input', children, className = '', ...props }) {
  const id = useId();
  const descId = `${id}-desc`;
  const Control = as;

  return (
    <div className={`field ${error ? 'field--error' : ''} ${className}`}>
      <label htmlFor={id}>{label}</label>
      <Control
        id={id}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={error || hint ? descId : undefined}
        {...props}
      >
        {children}
      </Control>
      {(error || hint) && (
        <p id={descId} className={error ? 'field__error' : 'field__hint'}>
          {error || hint}
        </p>
      )}
    </div>
  );
}

export function PasswordField({ label = 'Contraseña', error, hint, ...props }) {
  const [visible, setVisible] = useState(false);
  const id = useId();
  const descId = `${id}-desc`;

  return (
    <div className={`field ${error ? 'field--error' : ''}`}>
      <label htmlFor={id}>{label}</label>
      <div className="field__password">
        <input
          id={id}
          type={visible ? 'text' : 'password'}
          aria-invalid={error ? 'true' : undefined}
          aria-describedby={error || hint ? descId : undefined}
          {...props}
        />
        <button
          type="button"
          className="field__toggle"
          onClick={() => setVisible((v) => !v)}
          aria-label={visible ? 'Ocultar contraseña' : 'Mostrar contraseña'}
        >
          <Icon name={visible ? 'eyeOff' : 'eye'} size={16} />
        </button>
      </div>
      {(error || hint) && (
        <p id={descId} className={error ? 'field__error' : 'field__hint'}>
          {error || hint}
        </p>
      )}
    </div>
  );
}

export function Button({ variant = 'primary', loading = false, icon, children, ...props }) {
  return (
    <button
      type="button"
      className={`btn btn--${variant}`}
      disabled={loading || props.disabled}
      aria-busy={loading || undefined}
      {...props}
    >
      {loading ? <span className="spinner spinner--sm" aria-hidden="true" /> : icon && <Icon name={icon} size={16} />}
      {children && <span>{children}</span>}
    </button>
  );
}

export function Alert({ tipo = 'info', children, onClose }) {
  if (!children) return null;

  return (
    <div className={`alert alert--${tipo}`} role={tipo === 'error' ? 'alert' : 'status'}>
      <Icon name={tipo === 'success' ? 'check' : 'alert'} size={16} />
      <div className="alert__body">{children}</div>
      {onClose && (
        <button type="button" className="alert__close" onClick={onClose} aria-label="Cerrar aviso">
          <Icon name="close" size={14} />
        </button>
      )}
    </div>
  );
}

export function Loading({ texto = 'Cargando…', full = false }) {
  return (
    <div className={`loading ${full ? 'loading--full' : ''}`} role="status">
      <span className="spinner" aria-hidden="true" />
      <span>{texto}</span>
    </div>
  );
}

export function EmptyState({ titulo, children, accion }) {
  return (
    <div className="empty">
      <p className="empty__title">{titulo}</p>
      {children && <p className="empty__text">{children}</p>}
      {accion}
    </div>
  );
}

export function Badge({ tipo, children }) {
  return <span className={`badge badge--${tipo}`}>{children}</span>;
}

/**
 * Modal accesible usando <dialog> nativo: maneja foco, Escape y fondo inerte.
 */
export function Modal({ abierto, titulo, onClose, children, pie, ancho = 'md' }) {
  const ref = useRef(null);

  useEffect(() => {
    const dialogo = ref.current;
    if (!dialogo) return;

    if (abierto && !dialogo.open) dialogo.showModal();
    if (!abierto && dialogo.open) dialogo.close();
  }, [abierto]);

  return (
    <dialog
      ref={ref}
      className={`modal modal--${ancho}`}
      onCancel={(e) => {
        e.preventDefault();
        onClose();
      }}
      onClick={(e) => {
        if (e.target === ref.current) onClose();
      }}
      aria-labelledby="modal-titulo"
    >
      {abierto && (
        <div className="modal__content">
          <header className="modal__header">
            <h2 id="modal-titulo">{titulo}</h2>
            <button type="button" className="icon-btn" onClick={onClose} aria-label="Cerrar">
              <Icon name="close" />
            </button>
          </header>
          <div className="modal__body">{children}</div>
          {pie && <footer className="modal__footer">{pie}</footer>}
        </div>
      )}
    </dialog>
  );
}

export function ConfirmDialog({ abierto, titulo, mensaje, textoConfirmar = 'Confirmar', textoCancelar = 'Cancelar', peligro, cargando, onConfirm, onClose }) {
  return (
    <Modal
      abierto={abierto}
      titulo={titulo}
      onClose={onClose}
      ancho="sm"
      pie={(
        <>
          <Button variant="ghost" onClick={onClose} disabled={cargando}>{textoCancelar}</Button>
          <Button variant={peligro ? 'danger' : 'primary'} onClick={onConfirm} loading={cargando}>
            {textoConfirmar}
          </Button>
        </>
      )}
    >
      <p className="muted">{mensaje}</p>
    </Modal>
  );
}

export function Pagination({ pagina, ultimaPagina, total, desde, hasta, onChange }) {
  if (!total) return null;

  return (
    <nav className="pagination" aria-label="Paginación">
      <p className="pagination__info">
        {desde}–{hasta} de {total}
      </p>
      <div className="pagination__controls">
        <Button variant="ghost" onClick={() => onChange(pagina - 1)} disabled={pagina <= 1}>
          Anterior
        </Button>
        <span className="pagination__page" aria-current="page">
          {pagina} / {ultimaPagina}
        </span>
        <Button variant="ghost" onClick={() => onChange(pagina + 1)} disabled={pagina >= ultimaPagina}>
          Siguiente
        </Button>
      </div>
    </nav>
  );
}

export function PageHeader({ titulo, descripcion, acciones }) {
  // Título de la pestaña por página (ayuda a lectores de pantalla y al historial).
  useEffect(() => {
    document.title = `${titulo} · Gestión de usuarios`;
  }, [titulo]);

  return (
    <header className="page-header">
      <div>
        <h1>{titulo}</h1>
        {descripcion && <p className="muted">{descripcion}</p>}
      </div>
      {acciones && <div className="page-header__actions">{acciones}</div>}
    </header>
  );
}
