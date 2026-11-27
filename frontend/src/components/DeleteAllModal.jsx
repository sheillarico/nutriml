import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { resetAllData } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import Modal from './Modal.jsx'
import { Notice } from './Common.jsx'

const PHRASE = 'DELETE ALL'

/** The most dangerous action in the system, so it needs a typed phrase and the admin password. */
export default function DeleteAllModal({ totals, onClose, onDone }) {
  const queryClient = useQueryClient()
  const [phrase, setPhrase] = useState('')
  const [password, setPassword] = useState('')

  const wipe = useMutation({
    mutationFn: () => resetAllData(password),
    onSuccess: (r) => {
      queryClient.invalidateQueries()
      onDone(`All data deleted: ${r.records.toLocaleString()} records, ${r.children.toLocaleString()} children and ${r.imports.toLocaleString()} imports were removed.`)
    },
  })

  const ready = phrase === PHRASE && password.length > 0

  return (
    <Modal title="Delete ALL data?" onClose={onClose}
      footer={
        <>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Cancel</button>
          <button type="button" className="btn btn-danger" disabled={!ready || wipe.isPending} onClick={() => wipe.mutate()}>
            {wipe.isPending ? 'Deleting… please wait' : 'Delete everything permanently'}
          </button>
        </>
      }>
      {wipe.isError && <Notice kind="bad">{errorMessage(wipe.error)}</Notice>}

      <p>
        This removes <strong>{(totals?.measurements ?? 0).toLocaleString()} records</strong> and{' '}
        <strong>{(totals?.children ?? 0).toLocaleString()} children</strong>, plus all caregivers, the import history,
        the uploaded CSV files and the saved forecast.
      </p>
      <p className="muted small">Kept: user accounts, the list of barangays, and the audit log.</p>

      <Notice kind="warn">
        <strong>This cannot be undone.</strong> Download a backup first. It is a CSV file in the same format as your
        yearly lists, so you can import it again later.
        <div style={{ marginTop: 8 }}>
          <a className="btn" href="/api/v1/records/export">Download backup (CSV)</a>
        </div>
      </Notice>

      <div className="form-grid single">
        <label>Type <strong>{PHRASE}</strong> to confirm
          <input value={phrase} onChange={(e) => setPhrase(e.target.value)} autoComplete="off" placeholder={PHRASE} />
        </label>
        <label>Your password
          <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} autoComplete="current-password" />
        </label>
      </div>
    </Modal>
  )
}
