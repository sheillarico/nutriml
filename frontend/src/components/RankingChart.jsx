import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { toPct } from '../format.js'

/** Barangays with the highest rate in the latest year, next to their forecast. */
export default function RankingChart({ barangays, latestYear, targetYear, limit = 12, onSelect }) {
  const data = barangays
    .map((b) => {
      const last = b.series.find((s) => s.year === latestYear)
      return { name: b.name, last: toPct(last?.rate), forecast: toPct(b.forecast?.rate) }
    })
    .filter((d) => d.last !== null)
    .sort((a, b) => b.last - a.last)
    .slice(0, limit)

  return (
    <ResponsiveContainer width="100%" height={Math.max(220, data.length * 34)}>
      <BarChart data={data} layout="vertical" margin={{ top: 4, right: 16, bottom: 0, left: 8 }}
        onClick={(e) => e?.activeLabel && onSelect?.(e.activeLabel)}>
        <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" horizontal={false} />
        <XAxis type="number" unit="%" tick={{ fontSize: 12 }} />
        <YAxis type="category" dataKey="name" width={92} tick={{ fontSize: 12 }} />
        <Tooltip formatter={(v) => `${v}%`} />
        <Legend />
        <Bar dataKey="last" name={`${latestYear}`} fill="#0f766e" radius={[0, 3, 3, 0]} isAnimationActive={false} />
        {targetYear && <Bar dataKey="forecast" name={`${targetYear} forecast`} fill="#f59e0b" radius={[0, 3, 3, 0]} isAnimationActive={false} />}
      </BarChart>
    </ResponsiveContainer>
  )
}
