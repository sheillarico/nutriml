export const INDICATORS = [
  { key: 'any', label: 'Any malnutrition', hint: 'Underweight, stunted or wasted' },
  { key: 'underweight', label: 'Underweight', hint: 'Low weight for age' },
  { key: 'stunting', label: 'Stunting', hint: 'Low height for age' },
  { key: 'wasting', label: 'Wasting', hint: 'Low weight for height' },
  { key: 'overweight', label: 'Overweight / obese', hint: 'High weight for height' },
]

export const indicatorLabel = (key) => INDICATORS.find((i) => i.key === key)?.label ?? key

export const METHOD_LABELS = {
  last: 'Same as last year',
  shrunk_last: "Last year, adjusted for small barangays",
  last_scaled_by_trend: 'Last year × municipality-wide trend',
}

export const toPct = (v) => (v === null || v === undefined ? null : Math.round(v * 1000) / 10)
export const pct = (v, digits = 1) =>
  v === null || v === undefined ? '–' : `${(v * 100).toFixed(digits)}%`

// A change in points, e.g. "−7.0 pts"
export const pts = (v) => {
  if (v === null || v === undefined) return '–'
  const n = v * 100
  return `${n > 0 ? '+' : n < 0 ? '−' : ''}${Math.abs(n).toFixed(1)} pts`
}

export const fmtDate = (iso) =>
  iso ? new Date(iso).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' }) : '–'
export const fmtDateTime = (iso) =>
  iso ? new Date(iso).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }) : '–'
