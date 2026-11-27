import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { getBarangayStats, getModelInfo, getSummary, runForecast } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { Card, Notice, PageHeader, Spinner } from '../components/Common.jsx'
import TrendChart from '../components/TrendChart.jsx'
import RankingChart from '../components/RankingChart.jsx'
import Heatmap from '../components/Heatmap.jsx'
import { SortTh } from '../components/SortControls.jsx'
import { useSorted } from '../hooks/useSorted.js'
import { INDICATORS, METHOD_LABELS, fmtDateTime, indicatorLabel, pct, pts } from '../format.js'

const MODEL_COLS = {
  indicator: (m) => indicatorLabel(m.indicator), method: (m) => METHOD_LABELS[m.method] ?? m.method,
  typical_error: (m) => m.typical_error, skill_vs_last: (m) => m.skill_vs_last,
}

function KpiCard({ indicator, latest, previous, forecast, targetYear, active, onClick }) {
  const rate = latest?.rates?.[indicator.key]?.rate
  const before = previous?.rates?.[indicator.key]?.rate
  const delta = rate != null && before != null ? rate - before : null
  const f = forecast?.indicators?.[indicator.key]
  return (
    <button type="button" aria-pressed={active} className={`kpi ${active ? 'kpi-active' : ''}`} onClick={onClick}>
      <div className="kpi-label">{indicator.label}</div>
      <div className="kpi-value">{pct(rate)}</div>
      <div className={`kpi-delta ${delta == null ? '' : delta < 0 ? 'good' : delta > 0 ? 'bad' : ''}`}>
        {delta == null ? '' : `${delta < 0 ? '▼' : delta > 0 ? '▲' : '■'} ${pts(delta)} vs ${previous.year}`}
      </div>
      {f && (
        <div className="kpi-forecast">
          {targetYear} forecast <strong>{pct(f.rate)}</strong>
          <span className="muted"> ({pct(f.lower)}–{pct(f.upper)})</span>
        </div>
      )}
    </button>
  )
}

export default function DashboardPage() {
  const queryClient = useQueryClient()
  const [indicator, setIndicator] = useState('any')
  const [selected, setSelected] = useState(null)

  const summary = useQuery({ queryKey: ['summary'], queryFn: getSummary })
  const stats = useQuery({ queryKey: ['barangay-stats', indicator], queryFn: () => getBarangayStats(indicator) })
  const model = useQuery({ queryKey: ['model'], queryFn: getModelInfo })
  const modelRows = useSorted(model.data?.indicators ?? [], MODEL_COLS, { key: 'indicator', dir: 'asc' })

  const refresh = useMutation({
    mutationFn: runForecast,
    onSuccess: () => queryClient.invalidateQueries(),
  })

  const years = summary.data?.years ?? []
  const latest = years[years.length - 1]
  const previous = years[years.length - 2]
  const forecast = summary.data?.forecast
  const targetYear = forecast?.target_year ?? null

  const selectedBarangay = useMemo(
    () => stats.data?.barangays.find((b) => b.name === selected) ?? null,
    [stats.data, selected],
  )

  const jump = forecast?.indicators?.[indicator]?.last_year_change
  const showShiftWarning = jump != null && Math.abs(jump) >= 0.05

  return (
    <>
      <PageHeader
        title="Dashboard"
        subtitle="Yearly malnutrition rates for San Jose and each barangay, with next year's forecast"
      >
        <button className="btn" onClick={() => refresh.mutate()} disabled={refresh.isPending}>
          {refresh.isPending ? 'Updating forecast…' : 'Update forecast'}
        </button>
      </PageHeader>

      {refresh.isError && <Notice kind="bad">{errorMessage(refresh.error)}</Notice>}
      {refresh.isSuccess && <Notice kind="good">Forecast updated.</Notice>}

      {summary.isLoading && <Spinner />}
      {summary.isError && <Notice kind="bad">{errorMessage(summary.error)}</Notice>}

      {summary.data && years.length === 0 && (
        <Notice kind="info">No data yet. Go to “Add data” and upload a CSV file to get started.</Notice>
      )}

      {summary.data && years.length > 0 && (
        <>
          <div className="stat-line">
            <span><strong>{summary.data.totals.measurements.toLocaleString()}</strong> measurements</span>
            <span><strong>{summary.data.totals.children.toLocaleString()}</strong> children</span>
            <span><strong>{summary.data.totals.barangays}</strong> barangays</span>
            <span className="muted">Latest year: {latest.year}</span>
          </div>

          <div className="kpi-grid">
            {INDICATORS.map((i) => (
              <KpiCard key={i.key} indicator={i} latest={latest} previous={previous} forecast={forecast}
                targetYear={targetYear} active={indicator === i.key} onClick={() => setIndicator(i.key)} />
            ))}
          </div>

          <p className="hint">Select an indicator card to change the charts and the table below.</p>

          {!targetYear && (
            <Notice kind="info">No forecast saved yet. Click “Update forecast” (the Python service must be running).</Notice>
          )}
          {showShiftWarning && (
            <Notice kind="warn">
              The {indicatorLabel(indicator).toLowerCase()} rate changed by <strong>{pts(jump)}</strong> in {latest.year}.
              The forecast assumes this change continues. If the change came from how children were
              measured or listed rather than a real improvement, the forecast will be too low.
            </Notice>
          )}

          {stats.isLoading && <Spinner />}
          {stats.data && (
            <>
              <div className="grid-2">
                <Card title={`${indicatorLabel(indicator)} – San Jose`} subtitle="Whole municipality, by year">
                  <TrendChart series={stats.data.municipality.series} forecast={stats.data.municipality.forecast}
                    targetYear={stats.data.target_year} />
                </Card>
                <Card title="Highest barangays" subtitle={`${latest.year} vs ${stats.data.target_year ?? ''} forecast. Click a bar to open it.`}>
                  <RankingChart barangays={stats.data.barangays} latestYear={latest.year}
                    targetYear={stats.data.target_year} onSelect={setSelected} />
                </Card>
              </div>

              {selectedBarangay && (
                <Card title={`${selectedBarangay.name} – ${indicatorLabel(indicator)}`}
                  subtitle={selectedBarangay.forecast?.low_data ? 'Few children were measured here, so treat these numbers with care.' : undefined}
                  actions={<button className="btn btn-ghost" onClick={() => setSelected(null)}>Close</button>}>
                  <TrendChart series={selectedBarangay.series} forecast={selectedBarangay.forecast}
                    targetYear={stats.data.target_year} height={240} />
                </Card>
              )}

              <Card title="Barangay comparison" subtitle="Every barangay by year. Click a column heading to sort.">
                <Heatmap barangays={stats.data.barangays} years={stats.data.years} targetYear={stats.data.target_year}
                  selected={selected} onSelect={setSelected} />
              </Card>
            </>
          )}

          <Card title="How reliable is the forecast?"
            subtitle={model.data?.indicators?.[0] ? `Last updated ${fmtDateTime(model.data.indicators[0].updated_at)}` : undefined}>
            {model.data?.indicators?.length ? (
              <div className="table-scroll">
                <table className="table">
                  <thead>
                    <tr>
                      <SortTh label="Indicator" sortKey="indicator" sort={modelRows.sort} onSort={modelRows.onSort} />
                      <SortTh label="Method used" sortKey="method" sort={modelRows.sort} onSort={modelRows.onSort} />
                      <SortTh label="Typical error per barangay" sortKey="typical_error" sort={modelRows.sort} onSort={modelRows.onSort} className="num" />
                      <SortTh label="Better than “same as last year”" sortKey="skill_vs_last" sort={modelRows.sort} onSort={modelRows.onSort} className="num" />
                    </tr>
                  </thead>
                  <tbody>
                    {modelRows.rows.map((m) => (
                      <tr key={m.indicator}>
                        <td>{indicatorLabel(m.indicator)}</td>
                        <td>{METHOD_LABELS[m.method] ?? m.method}</td>
                        <td className="num">{m.typical_error != null ? `±${(m.typical_error * 100).toFixed(1)} pts` : '–'}</td>
                        <td className="num">{m.skill_vs_last != null ? `${(m.skill_vs_last * 100).toFixed(0)}%` : '–'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <p className="muted small">
                  The method for each indicator is chosen by testing it on past years (forecasting each year from the
                  years before it). “Typical error” is how far off it was on average. The shaded range on the charts
                  comes from those past errors. Forecasts are best read as a trend, not an exact prediction.
                </p>
              </div>
            ) : (
              <p className="muted">Nothing to show until a forecast has been created.</p>
            )}
          </Card>
        </>
      )}
    </>
  )
}
