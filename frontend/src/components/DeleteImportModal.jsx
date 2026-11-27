import { useMutation, useQueryClient } from '@tanstack/react-query'
import { deleteImport } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { invalidateData } from '../api/invalidate.js'
import Modal from './Modal.jsx'
import { Notice } from './Common.jsx'

/** Confirms and deletes an import together with all the records it added. */
export default function DeleteImportModal({ batch, onClose, onDone }) {
  const queryClient = useQueryClient()
  const remove = useMutation({
    mutationFn: () => deleteImport(batch.id),
    onSuccess: (result) => {
      invalidateData(queryClient)
      onDone(`Deleted “${batch.filename}”: ${result.records.toLocaleString()} records and ${result.children.toLocaleString()} children removed.`)
    },
  })

  return (
    <Modal title="Delete this import?" onClose={onClose}
      footer={
        <>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Cancel</button>
          <button type="button" className="btn btn-danger" disabled={remove.isPending} onClick={() => remove.mutate()}>
            {remove.isPending ? 'Deleting… please wait' : 'Delete import and its records'}
          </button>
        </>
      }>
      {remove.isError && <Notice kind="bad">{errorMessage(remove.error)}</Notice>}
      <p><strong>{batch.filename}</strong></p>
      <ul className="plain-list">
        <li>The <strong>{batch.success_rows.toLocaleString()}</strong> records this file added will be deleted.</li>
        <li>Children who have no other records are deleted too, along with their mother or caregiver entry.</li>
        <li>Records that already existed before this upload ({batch.skipped_rows.toLocaleString()} rows) belong to an earlier import and are kept.</li>
        <li>The rejected-row report is removed, and so is the stored copy of the file if it was uploaded on this website.</li>
      </ul>
      <Notice kind="warn">This cannot be undone. The dashboard numbers and the forecast update afterwards.</Notice>
    </Modal>
  )
}
