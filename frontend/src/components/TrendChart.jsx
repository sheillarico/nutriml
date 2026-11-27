import { Area, CartesianGrid, ComposedChart, Legend, Line, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { toPct } from '../format.js'

/**
 * Rates by year (solid line) and next year's forecast (dashed line with a shaded range).
 * series: [{ year, rate }]   forecast: { target_year, rate, lower, upper } | null
 */
export default function TrendChart({ series, forecast, targetYear, height = 280 }) {
  const data = series.map((s) => ({ year: s.year, rate: toPct(s.rate) }))

  if (forecast && targetYear && data.length) {
    const last = data[data.length - 1]
    last.forecast = last.rate
    last.range = [last.rate, last.rate]
    data.push({
      year: targetYear,
      forecast: toPct(forecast.rate),
      range: [toPct(forecast.lower), toPct(forecast.upper)],
    })
  }

  const fmt = (value) => (Array.isArray(value) ? `${value[0]}–${value[1]}%` : `${value}%`)

  return (
    <ResponsiveContainer width="100%" height={height}>
      <ComposedChart data={data} margin={{ top: 8, right: 16, bottom: 0, left: 0 }}>
        <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
        <XAxis dataKey="year" tick={{ fontSize: 12 }} />
        <YAxis unit="%" tick={{ fontSize: 12 }} domain={[0, 'auto']} width={48} />
        <Tooltip formatter={fmt} />
        <Legend />
        <Area dataKey="range" name="Forecast range" stroke="none" fill="#f59e0b" fillOpacity={0.2} isAnimationActive={false} />
        <Line dataKey="rate" name="Measured" stroke="#0f766e" strokeWidth={2.5} dot={{ r: 3 }} isAnimationActive={false} />
        <Line dataKey="forecast" name="Forecast" stroke="#d97706" strokeWidth={2.5} strokeDasharray="6 4" dot={{ r: 4 }} isAnimationActive={false} />
      </ComposedChart>
    </ResponsiveContainer>
  )
}
