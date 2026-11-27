/** Two small arrows. The icon always takes the same space, so sorting never shifts the header. */
export function SortIcon({ dir }) {
  return (
    <svg className={`sort-icon ${dir ?? 'none'}`} width="10" height="14" viewBox="0 0 10 14" aria-hidden="true">
      <path className="up" d="M5 1 L9 6 H1 Z" />
      <path className="down" d="M5 13 L9 8 H1 Z" />
    </svg>
  )
}

/** A table header cell with a sort button. */
export function SortTh({ label, sortKey, sort, onSort, className = '' }) {
  const active = sort?.key === sortKey
  const dir = active ? sort.dir : null
  return (
    <th className={className} aria-sort={dir === 'asc' ? 'ascending' : dir === 'desc' ? 'descending' : 'none'}>
      <button type="button" className={`sort-btn ${active ? 'active' : ''}`} onClick={() => onSort(sortKey)} title={`Sort by ${label}`}>
        <span>{label}</span>
        <SortIcon dir={dir} />
      </button>
    </th>
  )
}

/** Phones show tables as cards (no header row), so sorting is a drop-down instead. */
export function MobileSort({ options, sort, setSort }) {
  const current = sort ?? { key: options[0].key, dir: 'asc' }
  return (
    <div className="sort-mobile">
      <label>Sort by
        <select value={current.key} onChange={(e) => setSort({ key: e.target.value, dir: current.dir })}>
          {options.map((o) => <option key={o.key} value={o.key}>{o.label}</option>)}
        </select>
      </label>
      <button type="button" className="btn" onClick={() => setSort({ key: current.key, dir: current.dir === 'asc' ? 'desc' : 'asc' })}>
        {current.dir === 'asc' ? 'Ascending ▲' : 'Descending ▼'}
      </button>
    </div>
  )
}
