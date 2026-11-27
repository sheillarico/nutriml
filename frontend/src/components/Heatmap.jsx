import { pct } from '../format.js'
import { SortTh } from './SortControls.jsx'
import { useSorted } from '../hooks/useSorted.js'

const heat = (rate, max) => {
  if (rate === null || rate === undefined || !max) return 'transparent'
  const a = Math.min(rate / max, 1) * 0.75
  return `rgba(220, 38, 38, ${a.toFixed(2)})`
}

/** Barangay × year table. Darker red = higher rate. Click a row to open its trend. */
export default function Heatmap({ barangays, years, targetYear, selected, onSelect }) {
  const latest = years[years.length - 1]
  const rateIn = (year) => (b) => b.series.find((x) => x.year === year)?.rate ?? null
  const accessors = {
    name: (b) => b.name,
    ...Object.fromEntries(years.map((y) => [`y${y}`, rateIn(y)])),
    forecast: (b) => b.forecast?.rate ?? null,
  }
  const { rows, sort, onSort } = useSorted(barangays, accessors, { key: `y${latest}`, dir: 'desc' })

  const all = rows.flatMap((b) => [...b.series.map((s) => s.rate), b.forecast?.rate]).filter((v) => v != null)
  const max = Math.max(0.0001, ...all)

  return (
    <div className="table-scroll">
      <table className="table heat">
        <thead>
          <tr>
            <SortTh label="Barangay" sortKey="name" sort={sort} onSort={onSort} />
            {years.map((y) => <SortTh key={y} label={String(y)} sortKey={`y${y}`} sort={sort} onSort={onSort} className="num" />)}
            {targetYear && <SortTh label={`${targetYear} forecast`} sortKey="forecast" sort={sort} onSort={onSort} className="num forecast-col" />}
          </tr>
        </thead>
        <tbody>
          {rows.map((b) => (
            <tr key={b.id} className={selected === b.name ? 'row-selected clickable' : 'clickable'} onClick={() => onSelect(b.name)}>
              <td>{b.name}</td>
              {years.map((y) => {
                const cell = b.series.find((s) => s.year === y)
                const small = cell && cell.n < 30
                return (
                  <td key={y} className="num" style={{ background: heat(cell?.rate, max) }}
                    title={cell ? `${cell.n} children measured` : 'No data'}>
                    {cell ? <span className={small ? 'faded' : ''}>{pct(cell.rate)}{small ? '*' : ''}</span> : <span className="muted">–</span>}
                  </td>
                )
              })}
              {targetYear && (
                <td className="num forecast-col" style={{ background: heat(b.forecast?.rate, max) }}
                  title={b.forecast ? `Range ${pct(b.forecast.lower)} to ${pct(b.forecast.upper)}` : ''}>
                  {b.forecast ? <>{pct(b.forecast.rate)}{b.forecast.low_data ? '*' : ''}</> : <span className="muted">–</span>}
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
      <div className="legend" aria-hidden="true"><span>Lower rate</span><span className="legend-bar" /><span>Higher rate</span></div>
      <p className="muted small">* fewer than 30 children measured, so the rate is less reliable. Hover a cell for details.</p>
    </div>
  )
}
