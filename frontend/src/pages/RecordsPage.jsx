import { useState } from 'react'
import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { getBarangays, getRecords, getSummary } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { Card, Notice, PageHeader, Spinner, StatusBadge } from '../components/Common.jsx'
import { BulkEditModal, DeleteRecordsModal, EditRecordModal } from '../components/RecordModals.jsx'
import DeleteAllModal from '../components/DeleteAllModal.jsx'
import { MobileSort, SortTh } from '../components/SortControls.jsx'
import { nextSort } from '../hooks/useSorted.js'
import { fmtDate } from '../format.js'

const STATUS_OPTIONS = [
  { value: '', label: 'All children' },
  { value: 'any', label: 'Any malnutrition' },
  { value: 'underweight', label: 'Underweight' },
  { value: 'stunted', label: 'Stunted' },
  { value: 'wasted', label: 'Wasted' },
  { value: 'overweight', label: 'Overweight / obese' },
]
const EMPTY_FILTERS = { search: '', barangay_id: '', year: '', status: '' }
const DEFAULT_SORT = { key: 'date', dir: 'desc' }   // newest first
const SORT_OPTIONS = [
  { key: 'date', label: 'Date measured' }, { key: 'name', label: 'Child' }, { key: 'barangay', label: 'Barangay' },
  { key: 'age', label: 'Age' }, { key: 'sex', label: 'Sex' }, { key: 'weight', label: 'Weight' }, { key: 'height', label: 'Height' },
  { key: 'wfa', label: 'Weight for age' }, { key: 'hfa', label: 'Height for age' }, { key: 'wfh', label: 'Weight for height' },
  { key: 'immunization', label: 'Immunization' }, { key: 'feeding', label: 'Feeding program' },
]

export default function RecordsPage() {
  const [draft, setDraft] = useState(EMPTY_FILTERS)
  const [filters, setFilters] = useState(EMPTY_FILTERS)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(25)
  const [sort, setSortState] = useState(DEFAULT_SORT)
  const [selected, setSelected] = useState(() => new Set())
  const [modal, setModal] = useState(null) // { type: 'edit' | 'bulk-edit' | 'delete', ... }
  const [message, setMessage] = useState('')
  const [deleteAll, setDeleteAll] = useState(false)

  const barangays = useQuery({ queryKey: ['barangays'], queryFn: getBarangays })
  const summary = useQuery({ queryKey: ['summary'], queryFn: getSummary })

  const clean = (f) => Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''))
  const params = { ...clean(filters), page, per_page: perPage, sort: sort.key, direction: sort.dir }

  const records = useQuery({
    queryKey: ['records', params],
    queryFn: () => getRecords(params),
    placeholderData: keepPreviousData,
  })

  const rows = records.data?.data ?? []
  const allOnPage = rows.length > 0 && rows.every((r) => selected.has(r.id))
  const clearSelection = () => setSelected(new Set())

  const goToPage = (p) => { setPage(p); clearSelection() }
  const setSort = (next) => { setSortState(next); setPage(1); clearSelection() }
  const onSort = (key) => setSort(nextSort(sort, key))
  const apply = (e) => { e.preventDefault(); setFilters(draft); setPage(1); clearSelection() }
  const reset = () => { setDraft(EMPTY_FILTERS); setFilters(EMPTY_FILTERS); setPage(1); clearSelection() }
  const set = (key) => (e) => setDraft((d) => ({ ...d, [key]: e.target.value }))

  const toggle = (id) => setSelected((s) => {
    const next = new Set(s)
    next.has(id) ? next.delete(id) : next.add(id)
    return next
  })
  const toggleAll = () => setSelected(allOnPage ? new Set() : new Set(rows.map((r) => r.id)))

  const finish = (text) => { setModal(null); clearSelection(); setMessage(text) }

  const exportUrl = `/api/v1/records/export?${new URLSearchParams(clean(filters)).toString()}`
  const meta = records.data?.meta
  const years = (summary.data?.years ?? []).map((y) => y.year).reverse()
  const ids = [...selected]

  return (
    <>
      <PageHeader title="Records" subtitle="Every measurement in the database, one row per child per year">
        <a className="btn btn-primary" href={exportUrl}>Export CSV</a>
      </PageHeader>

      {message && (
        <div className="notice notice-good notice-row">
          <span>{message}</span>
          <button className="btn btn-ghost" onClick={() => setMessage('')}>Dismiss</button>
        </div>
      )}

      <Card>
        <form className="filters" onSubmit={apply}>
          <label>Child name
            <input value={draft.search} onChange={set('search')} placeholder="Search by name" />
          </label>
          <label>Barangay
            <select value={draft.barangay_id} onChange={set('barangay_id')}>
              <option value="">All barangays</option>
              {barangays.data?.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          </label>
          <label>Year
            <select value={draft.year} onChange={set('year')}>
              <option value="">All years</option>
              {years.map((y) => <option key={y} value={y}>{y}</option>)}
            </select>
          </label>
          <label>Nutrition status
            <select value={draft.status} onChange={set('status')}>
              {STATUS_OPTIONS.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
            </select>
          </label>
          <div className="filter-actions">
            <button className="btn btn-primary">Apply</button>
            <button type="button" className="btn btn-ghost" onClick={reset}>Reset</button>
          </div>
        </form>
      </Card>

      {selected.size > 0 && (
        <div className="selection-bar">
          <strong>{selected.size} selected</strong>
          <div className="selection-actions">
            <button className="btn" onClick={() => setModal({ type: 'bulk-edit' })}>Edit selected</button>
            <button className="btn btn-danger" onClick={() => setModal({ type: 'delete', ids, label: '' })}>Delete selected</button>
            <button className="btn btn-ghost" onClick={clearSelection}>Clear</button>
          </div>
        </div>
      )}

      {records.isError && <Notice kind="bad">{errorMessage(records.error)}</Notice>}
      {records.isLoading && <Spinner />}

      {records.data && (
        <Card>
          <MobileSort options={SORT_OPTIONS} sort={sort} setSort={setSort} />
          <div className="table-scroll tall">
            <table className="table stack nowrap">
              <thead>
                <tr>
                  <th className="check-col">
                    <input type="checkbox" checked={allOnPage} onChange={toggleAll} aria-label="Select all rows on this page" />
                  </th>
                  <SortTh label="Date" sortKey="date" sort={sort} onSort={onSort} />
                  <SortTh label="Child" sortKey="name" sort={sort} onSort={onSort} />
                  <SortTh label="Sex" sortKey="sex" sort={sort} onSort={onSort} className="hide-sm" />
                  <SortTh label="Barangay" sortKey="barangay" sort={sort} onSort={onSort} />
                  <SortTh label="Age (mo)" sortKey="age" sort={sort} onSort={onSort} className="num" />
                  <SortTh label="Wt (kg)" sortKey="weight" sort={sort} onSort={onSort} className="num hide-sm" />
                  <SortTh label="Ht (cm)" sortKey="height" sort={sort} onSort={onSort} className="num hide-sm" />
                  <SortTh label="Weight/age" sortKey="wfa" sort={sort} onSort={onSort} />
                  <SortTh label="Height/age" sortKey="hfa" sort={sort} onSort={onSort} />
                  <SortTh label="Weight/height" sortKey="wfh" sort={sort} onSort={onSort} />
                  <SortTh label="Immunization" sortKey="immunization" sort={sort} onSort={onSort} className="hide-lg hide-sm" />
                  <SortTh label="Feeding program" sortKey="feeding" sort={sort} onSort={onSort} className="hide-lg hide-sm" />
                  <th></th>
                </tr>
              </thead>
              <tbody>
                {rows.map((r) => (
                  <tr key={r.id} className={selected.has(r.id) ? 'row-checked' : ''}>
                    <td className="check-col" data-label="Select">
                      <input type="checkbox" checked={selected.has(r.id)} onChange={() => toggle(r.id)} aria-label={`Select ${r.name}`} />
                    </td>
                    <td data-label="Date">{fmtDate(r.date_measured)}</td>
                    <td data-label="Child" className="cell-name">{r.name}</td>
                    <td data-label="Sex" className="hide-sm">{r.sex ?? '–'}</td>
                    <td data-label="Barangay"><span>{r.barangay}{r.zone ? <span className="muted"> · Zone {r.zone}</span> : null}</span></td>
                    <td className="num" data-label="Age (months)">{r.age_months ?? '–'}</td>
                    <td className="num hide-sm" data-label="Weight (kg)">{r.weight ?? '–'}</td>
                    <td className="num hide-sm" data-label="Height (cm)">{r.height ?? '–'}</td>
                    <td data-label="Weight for age"><StatusBadge value={r.wfa_status} /></td>
                    <td data-label="Height for age"><StatusBadge value={r.hfa_status} /></td>
                    <td data-label="Weight for height"><StatusBadge value={r.wfh_status} /></td>
                    <td data-label="Immunization" className="hide-lg hide-sm">{r.immunization ?? '–'}</td>
                    <td data-label="Feeding program" className="hide-lg hide-sm">{r.feeding_program ?? '–'}</td>
                    <td className="row-actions">
                      <button className="link-btn" onClick={() => setModal({ type: 'edit', record: r })}>Edit</button>
                      <button className="link-btn danger" onClick={() => setModal({ type: 'delete', ids: [r.id], label: r.name })}>Delete</button>
                    </td>
                  </tr>
                ))}
                {rows.length === 0 && (
                  <tr><td colSpan="14" className="muted pad">No records match these filters.</td></tr>
                )}
              </tbody>
            </table>
          </div>

          <div className="pager">
            <span className="muted">
              {meta?.total ? `Showing ${meta.from}–${meta.to} of ${meta.total.toLocaleString()}` : ''}
            </span>
            <div className="pager-controls">
              <label className="inline">Rows
                <select value={perPage} onChange={(e) => { setPerPage(Number(e.target.value)); goToPage(1) }}>
                  {[25, 50, 100].map((n) => <option key={n} value={n}>{n}</option>)}
                </select>
              </label>
              <button className="btn" disabled={page <= 1} onClick={() => goToPage(page - 1)}>Previous</button>
              <span className="pager-page">Page {meta?.current_page ?? page} of {meta?.last_page ?? 1}</span>
              <button className="btn" disabled={!meta || page >= meta.last_page} onClick={() => goToPage(page + 1)}>Next</button>
            </div>
          </div>
        </Card>
      )}

      {(summary.data?.totals?.measurements ?? 0) > 0 && (
        <Card title="Danger zone" className="danger-zone">
          <div className="danger-row">
            <div>
              <strong>Delete all data</strong>
              <p className="muted small">Removes every record, child and import from the database. User accounts, barangays and the audit log are kept.</p>
            </div>
            <button className="btn btn-danger-outline" onClick={() => setDeleteAll(true)}>Delete all data…</button>
          </div>
        </Card>
      )}

      {deleteAll && (
        <DeleteAllModal totals={summary.data?.totals} onClose={() => setDeleteAll(false)}
          onDone={(text) => { setDeleteAll(false); clearSelection(); setMessage(text) }} />
      )}

      {modal?.type === 'edit' && (
        <EditRecordModal record={modal.record} onClose={() => setModal(null)} />
      )}
      {modal?.type === 'bulk-edit' && (
        <BulkEditModal ids={ids} onClose={() => setModal(null)} onDone={finish} />
      )}
      {modal?.type === 'delete' && (
        <DeleteRecordsModal ids={modal.ids} label={modal.label} onClose={() => setModal(null)} onDone={finish} />
      )}
    </>
  )
}
