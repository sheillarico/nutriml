export function PageHeader({ title, subtitle, children }) {
  return (
    <header className="page-header">
      <div>
        <h1>{title}</h1>
        {subtitle && <p className="muted">{subtitle}</p>}
      </div>
      {children && <div className="page-actions">{children}</div>}
    </header>
  )
}

export function Card({ title, subtitle, actions, children, className = '' }) {
  return (
    <section className={`card ${className}`}>
      {(title || actions) && (
        <div className="card-head">
          <div>
            {title && <h2>{title}</h2>}
            {subtitle && <p className="muted small">{subtitle}</p>}
          </div>
          {actions}
        </div>
      )}
      {children}
    </section>
  )
}

export function Notice({ kind = 'info', children }) {
  return <div className={`notice notice-${kind}`}>{children}</div>
}

export function Spinner({ label = 'Loading…' }) {
  return <div className="muted pad">{label}</div>
}

const STATUS_CLASS = {
  N: 'ok', T: 'info',
  MUW: 'warn', MSt: 'warn', 'MW/MAM': 'warn',
  SUW: 'bad', SSt: 'bad', 'SW/SAM': 'bad',
  OW: 'purple', Ob: 'purple',
}

export function StatusBadge({ value }) {
  if (!value) return <span className="muted">–</span>
  return <span className={`badge badge-${STATUS_CLASS[value] ?? 'info'}`}>{value}</span>
}
