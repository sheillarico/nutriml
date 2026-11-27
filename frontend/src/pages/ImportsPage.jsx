import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { getImports } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { Card, Notice, PageHeader, Spinner } from '../components/Common.jsx'
import DeleteImportModal from '../components/DeleteImportModal.jsx'
import { MobileSort, SortTh } from '../components/SortControls.jsx'
import { useSorted } from '../hooks/useSorted.js'
import { fmtDateTime } from '../format.js'

const IMPORT_COLS = {
  filename: (b) => b.filename, status: (b) => b.status, total_rows: (b) => b.total_rows,
  success_rows: (b) => b.success_rows, skipped_rows: (b) => b.skipped_rows, failed_rows: (b) => b.failed_rows,
  created_at: (b) => (b.created_at ? new Date(b.created_at).getTime() : null),
}
const IMPORT_SORT_OPTIONS = [
  { key: 'created_at', label: 'Uploaded' }, { key: 'filename', label: 'File' }, { key: 'status', label: 'Status' },
  { key: 'total_rows', label: 'Rows read' }, { key: 'success_rows', label: 'Added' },
  { key: 'skipped_rows', label: 'Already existed' }, { key: 'failed_rows', label: 'Rejected' },
]

export const isActive = (status) => status === 'pending' || status === 'processing'

export function ImportStatus({ status }) {
  const cls = { completed: 'ok', failed: 'bad', processing: 'warn', pending: 'info' }[status] ?? 'info'
  const label = { completed: 'Completed', failed: 'Failed', processing: 'Processing', pending: 'Waiting' }[status] ?? status
  return <span className={`badge badge-${cls}`}>{label}</span>
}

export default function ImportsPage() {
  const [toDelete, setToDelete] = useState(null)
  const [message, setMessage] = useState('')
  const imports = useQuery({
    queryKey: ['imports'],
    queryFn: getImports,
    refetchInterval: (query) => (query.state.data?.some((b) => isActive(b.status)) ? 3000 : false),
  })
  const sorted = useSorted(imports.data ?? [], IMPORT_COLS, { key: 'created_at', dir: 'desc' })

  return (
    <>
      <PageHeader title="Imports" subtitle="Every CSV file that has been uploaded">
        <Link className="btn btn-primary" to="/add">Upload a file</Link>
      </PageHeader>

      {message && (
        <div className="notice notice-good notice-row">
          <span>{message}</span>
          <button className="btn btn-ghost" onClick={() => setMessage('')}>Dismiss</button>
        </div>
      )}

      {imports.isLoading && <Spinner />}
      {imports.isError && <Notice kind="bad">{errorMessage(imports.error)}</Notice>}

      {imports.data && (
        <Card>
          <MobileSort options={IMPORT_SORT_OPTIONS} sort={sorted.sort} setSort={sorted.setSort} />
          <div className="table-scroll">
            <table className="table stack">
              <thead>
                <tr>
                  <SortTh label="File" sortKey="filename" sort={sorted.sort} onSort={sorted.onSort} />
                  <SortTh label="Status" sortKey="status" sort={sorted.sort} onSort={sorted.onSort} />
                  <SortTh label="Rows read" sortKey="total_rows" sort={sorted.sort} onSort={sorted.onSort} className="num" />
                  <SortTh label="Added" sortKey="success_rows" sort={sorted.sort} onSort={sorted.onSort} className="num" />
                  <SortTh label="Already existed" sortKey="skipped_rows" sort={sorted.sort} onSort={sorted.onSort} className="num" />
                  <SortTh label="Rejected" sortKey="failed_rows" sort={sorted.sort} onSort={sorted.onSort} className="num" />
                  <SortTh label="Uploaded" sortKey="created_at" sort={sorted.sort} onSort={sorted.onSort} />
                  <th></th>
                </tr>
              </thead>
              <tbody>
                {sorted.rows.map((b) => (
                  <tr key={b.id}>
                    <td data-label="File" className="cell-name">{b.filename}</td>
                    <td data-label="Status"><ImportStatus status={b.status} /></td>
                    <td className="num" data-label="Rows read">{b.total_rows.toLocaleString()}</td>
                    <td className="num" data-label="Added">{b.success_rows.toLocaleString()}</td>
                    <td className="num" data-label="Already existed">{b.skipped_rows.toLocaleString()}</td>
                    <td className="num" data-label="Rejected">{b.failed_rows.toLocaleString()}</td>
                    <td data-label="Uploaded">{fmtDateTime(b.created_at)}</td>
                    <td className="row-actions">
                      <Link to={`/imports/${b.id}`}>Details</Link>
                      <button className="link-btn danger" onClick={() => setToDelete(b)}>Delete</button>
                    </td>
                  </tr>
                ))}
                {imports.data.length === 0 && (
                  <tr><td colSpan="8" className="muted pad">No files uploaded yet.</td></tr>
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {toDelete && (
        <DeleteImportModal batch={toDelete} onClose={() => setToDelete(null)}
          onDone={(text) => { setToDelete(null); setMessage(text) }} />
      )}
    </>
  )
}
