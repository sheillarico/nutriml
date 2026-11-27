import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { getImport } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { Card, Notice, PageHeader, Spinner } from '../components/Common.jsx'
import DeleteImportModal from '../components/DeleteImportModal.jsx'
import { MobileSort, SortTh } from '../components/SortControls.jsx'
import { useSorted } from '../hooks/useSorted.js'
import { fmtDateTime } from '../format.js'
import { ImportStatus, isActive } from './ImportsPage.jsx'

const ERROR_COLS = {
  row_number: (e) => e.row_number, message: (e) => e.message, child_name: (e) => e.child_name,
  address: (e) => e.address, date_measured: (e) => e.date_measured,
}
const ERROR_SORT_OPTIONS = [
  { key: 'row_number', label: 'Row' }, { key: 'message', label: 'Reason' }, { key: 'child_name', label: 'Child' },
  { key: 'address', label: 'Address' }, { key: 'date_measured', label: 'Date measured' },
]

function Stat({ label, value }) {
  return (
    <div className="stat">
      <div className="stat-value">{value.toLocaleString()}</div>
      <div className="muted small">{label}</div>
    </div>
  )
}

export default function ImportDetailPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [confirmDelete, setConfirmDelete] = useState(false)
  const detail = useQuery({
    queryKey: ['import', id],
    queryFn: () => getImport(id),
    refetchInterval: (query) => (isActive(query.state.data?.data?.status) ? 2000 : false),
  })
  const sortedErrors = useSorted(detail.data?.errors ?? [], ERROR_COLS, { key: 'row_number', dir: 'asc' })

  if (detail.isLoading) return <Spinner />
  if (detail.isError) return <Notice kind="bad">{errorMessage(detail.error)}</Notice>

  const batch = detail.data.data
  const errors = detail.data.errors
  const failedFile = batch.status === 'failed'

  return (
    <>
      <PageHeader title={batch.filename ?? `Import ${batch.id}`} subtitle={`Uploaded ${fmtDateTime(batch.created_at)}${batch.uploaded_by ? ` by ${batch.uploaded_by}` : ''}`}>
        <Link className="btn" to="/imports">All imports</Link>
        <button className="btn btn-danger" onClick={() => setConfirmDelete(true)}>Delete import</button>
      </PageHeader>

      <Card>
        <div className="stat-row">
          <div className="stat"><ImportStatus status={batch.status} /></div>
          <Stat label="Rows read" value={batch.total_rows} />
          <Stat label="Added" value={batch.success_rows} />
          <Stat label="Already existed" value={batch.skipped_rows} />
          <Stat label="Rejected" value={batch.failed_rows} />
        </div>
        {isActive(batch.status) && (
          <>
            <div className="progress indeterminate"><div /></div>
            <p className="muted small">
              {batch.status === 'pending'
                ? (Date.now() - new Date(batch.created_at).getTime() > 15000
                    ? 'Still waiting: the background worker is not running. Open a terminal in the backend folder and run  php artisan queue:work'
                    : 'Waiting for the background worker to pick this file up…')
                : 'Importing… this page updates by itself.'}
            </p>
          </>
        )}
        {batch.status === 'completed' && (
          <Notice kind="good">Import finished. The dashboard now includes the new records.</Notice>
        )}
      </Card>

      {(errors.length > 0 || failedFile) && (
        <Card
          title={failedFile ? 'This file could not be imported' : 'Rows that were not imported'}
          subtitle={!failedFile ? `Showing ${errors.length} of ${detail.data.errors_total}. Download the full list to fix and re-upload them.` : undefined}
          actions={!failedFile && detail.data.errors_total > 0 ? (
            <a className="btn" href={`/api/v1/imports/${batch.id}/errors`}>Download error report</a>
          ) : null}
        >
          <MobileSort options={ERROR_SORT_OPTIONS} sort={sortedErrors.sort} setSort={sortedErrors.setSort} />
          <div className="table-scroll">
            <table className="table stack">
              <thead>
                <tr>
                  <SortTh label="Row" sortKey="row_number" sort={sortedErrors.sort} onSort={sortedErrors.onSort} className="num" />
                  <SortTh label="Reason" sortKey="message" sort={sortedErrors.sort} onSort={sortedErrors.onSort} />
                  <SortTh label="Child" sortKey="child_name" sort={sortedErrors.sort} onSort={sortedErrors.onSort} />
                  <SortTh label="Address" sortKey="address" sort={sortedErrors.sort} onSort={sortedErrors.onSort} />
                  <SortTh label="Date measured" sortKey="date_measured" sort={sortedErrors.sort} onSort={sortedErrors.onSort} />
                </tr>
              </thead>
              <tbody>
                {sortedErrors.rows.map((e, i) => (
                  <tr key={i}>
                    <td className="num" data-label="Row">{e.row_number || '–'}</td>
                    <td data-label="Reason">{e.message}</td>
                    <td data-label="Child">{e.child_name ?? '–'}</td>
                    <td data-label="Address">{e.address ?? '–'}</td>
                    <td data-label="Date measured">{e.date_measured ?? '–'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}
      {confirmDelete && (
        <DeleteImportModal batch={batch} onClose={() => setConfirmDelete(false)}
          onDone={() => navigate('/imports')} />
      )}
    </>
  )
}
