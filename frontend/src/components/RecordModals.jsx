import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { bulkDeleteRecords, bulkUpdateRecords, getBarangays, updateRecord } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { invalidateData } from '../api/invalidate.js'
import Modal from './Modal.jsx'
import { HEALTH_FIELDS, NUTRITION, Select } from './Fields.jsx'
import { Notice } from './Common.jsx'

const today = () => new Date().toISOString().slice(0, 10)

/* ---------- Edit one record ---------- */
export function EditRecordModal({ record, onClose }) {
  const queryClient = useQueryClient()
  const barangays = useQuery({ queryKey: ['barangays'], queryFn: getBarangays })
  const [form, setForm] = useState({
    child_name: record.name ?? '',
    sex: record.sex ?? '',
    date_of_birth: record.date_of_birth ?? '',
    guardian_name: record.guardian ?? '',
    is_ip_group: !!record.is_ip_group,
    zone: record.zone ?? '',
    barangay_id: record.barangay_id ? String(record.barangay_id) : '',
    date_measured: record.date_measured ?? '',
    weight: record.weight ?? '',
    height: record.height ?? '',
    wfa_status: record.wfa_status ?? '',
    hfa_status: record.hfa_status ?? '',
    wfh_status: record.wfh_status ?? '',
    deworming: record.deworming ?? '',
    vitamins: record.vitamins ?? '',
    immunization: record.immunization ?? '',
    breastfeeding: record.breastfeeding ?? '',
    recent_illness: record.recent_illness ?? '',
    feeding_program: record.feeding_program ?? '',
  })
  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  const save = useMutation({
    mutationFn: () => updateRecord(record.id, { ...form, barangay_id: Number(form.barangay_id) }),
    onSuccess: () => {
      invalidateData(queryClient)
      onClose()
    },
  })

  return (
    <Modal title="Edit record" onClose={onClose} wide
      footer={
        <>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Cancel</button>
          <button type="submit" form="edit-record-form" className="btn btn-primary" disabled={save.isPending}>
            {save.isPending ? 'Saving…' : 'Save changes'}
          </button>
        </>
      }>
      <form id="edit-record-form" onSubmit={(e) => { e.preventDefault(); save.mutate() }}>
        {save.isError && <Notice kind="bad">{errorMessage(save.error)}</Notice>}

        <h3 className="modal-section">Child <span className="muted small">changes apply to all of this child’s records</span></h3>
        <div className="form-grid">
          <label>Full name
            <input value={form.child_name} onChange={set('child_name')} required />
          </label>
          <Select label="Sex" value={form.sex} onChange={set('sex')} options={[['M', 'Male'], ['F', 'Female']]} />
          <label>Date of birth
            <input type="date" value={form.date_of_birth} onChange={set('date_of_birth')} max={today()} required />
          </label>
          <label>Mother or caregiver
            <input value={form.guardian_name} onChange={set('guardian_name')} />
          </label>
          <label>Zone
            <input value={form.zone} onChange={set('zone')} maxLength={4} />
          </label>
          <label className="check">
            <input type="checkbox" checked={form.is_ip_group} onChange={set('is_ip_group')} /> Belongs to an IP group
          </label>
        </div>

        <h3 className="modal-section">This record <span className="muted small">{record.date_measured}</span></h3>
        <div className="form-grid">
          <Select label="Barangay" value={form.barangay_id} onChange={set('barangay_id')} required
            options={(barangays.data ?? []).map((b) => [String(b.id), b.name])} />
          <label>Date measured
            <input type="date" value={form.date_measured} onChange={set('date_measured')} max={today()} required />
          </label>
          <span />
          <label>Weight (kg)
            <input type="number" step="0.01" min="1" max="40" value={form.weight} onChange={set('weight')} />
          </label>
          <label>Height or length (cm)
            <input type="number" step="0.1" min="30" max="140" value={form.height} onChange={set('height')} />
          </label>
          <span />
          {Object.entries(NUTRITION).map(([key, def]) => (
            <Select key={key} label={def.label} value={form[key]} onChange={set(key)} options={def.options} placeholder="None" />
          ))}
          {HEALTH_FIELDS.map((f) => (
            <Select key={f.key} label={f.label} value={form[f.key]} onChange={set(f.key)} options={f.options} placeholder="None" />
          ))}
        </div>
        <p className="muted small">Age and the malnutrition indicators are recalculated automatically when you save.</p>
      </form>
    </Modal>
  )
}

/* ---------- Edit many records ---------- */
export function BulkEditModal({ ids, onClose, onDone }) {
  const queryClient = useQueryClient()
  const barangays = useQuery({ queryKey: ['barangays'], queryFn: getBarangays })
  const [form, setForm] = useState({
    barangay_id: '', zone: '', is_ip_group: '',
    wfa_status: '', hfa_status: '', wfh_status: '',
    deworming: '', vitamins: '', immunization: '', breastfeeding: '', recent_illness: '', feeding_program: '',
  })
  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }))

  const save = useMutation({
    mutationFn: () => {
      const changes = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
      if (changes.barangay_id) changes.barangay_id = Number(changes.barangay_id)
      if (changes.is_ip_group) changes.is_ip_group = changes.is_ip_group === 'yes'
      return bulkUpdateRecords(ids, changes)
    },
    onSuccess: (result) => {
      invalidateData(queryClient)
      onDone(`Updated ${result.updated} record${result.updated === 1 ? '' : 's'}.`)
    },
  })

  const nothingChosen = Object.values(form).every((v) => v === '')

  return (
    <Modal title={`Edit ${ids.length} selected record${ids.length === 1 ? '' : 's'}`} onClose={onClose} wide
      footer={
        <>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Cancel</button>
          <button type="submit" form="bulk-edit-form" className="btn btn-primary" disabled={save.isPending || nothingChosen}>
            {save.isPending ? 'Saving…' : `Apply to ${ids.length}`}
          </button>
        </>
      }>
      <form id="bulk-edit-form" onSubmit={(e) => { e.preventDefault(); save.mutate() }}>
        <Notice kind="info">Only the fields you fill in are changed. Everything left on “Keep as is” stays the way it is.</Notice>
        {save.isError && <Notice kind="bad">{errorMessage(save.error)}</Notice>}
        <div className="form-grid">
          <Select label="Barangay" value={form.barangay_id} onChange={set('barangay_id')} placeholder="Keep as is"
            options={(barangays.data ?? []).map((b) => [String(b.id), b.name])} />
          <label>Zone
            <input value={form.zone} onChange={set('zone')} maxLength={4} placeholder="Keep as is" />
          </label>
          <Select label="IP group" value={form.is_ip_group} onChange={set('is_ip_group')} placeholder="Keep as is"
            options={[['yes', 'Belongs to an IP group'], ['no', 'Does not belong']]} />
          {Object.entries(NUTRITION).map(([key, def]) => (
            <Select key={key} label={def.label} value={form[key]} onChange={set(key)} options={def.options} placeholder="Keep as is" />
          ))}
          {HEALTH_FIELDS.map((f) => (
            <Select key={f.key} label={f.label} value={form[f.key]} onChange={set(f.key)} options={f.options} placeholder="Keep as is" />
          ))}
        </div>
      </form>
    </Modal>
  )
}

/* ---------- Delete one or many records ---------- */
export function DeleteRecordsModal({ ids, label, onClose, onDone }) {
  const queryClient = useQueryClient()
  const [scope, setScope] = useState('records')
  const many = ids.length > 1

  const remove = useMutation({
    mutationFn: () => bulkDeleteRecords(ids, scope),
    onSuccess: (result) => {
      invalidateData(queryClient)
      const kids = result.children ? ` ${result.children} child${result.children === 1 ? '' : 'ren'} with no records left ${result.children === 1 ? 'was' : 'were'} removed too.` : ''
      onDone(`Deleted ${result.records} record${result.records === 1 ? '' : 's'}.${kids}`)
    },
  })

  return (
    <Modal title={many ? `Delete ${ids.length} records?` : 'Delete this record?'} onClose={onClose}
      footer={
        <>
          <button type="button" className="btn btn-ghost" onClick={onClose}>Cancel</button>
          <button type="button" className="btn btn-danger" disabled={remove.isPending} onClick={() => remove.mutate()}>
            {remove.isPending ? 'Deleting…' : 'Delete permanently'}
          </button>
        </>
      }>
      {remove.isError && <Notice kind="bad">{errorMessage(remove.error)}</Notice>}
      <p>{many ? `You are about to delete ${ids.length} selected records.` : <>You are about to delete the record of <strong>{label}</strong>.</>}</p>
      <div className="radio-group">
        <label className="radio">
          <input type="radio" name="scope" checked={scope === 'records'} onChange={() => setScope('records')} />
          <span>
            <strong>Only {many ? 'these records' : 'this record'}</strong>
            <span className="muted small"> A child with no other records is removed as well.</span>
          </span>
        </label>
        <label className="radio">
          <input type="radio" name="scope" checked={scope === 'children'} onChange={() => setScope('children')} />
          <span>
            <strong>{many ? 'These children and all of their records' : 'This child and all of their records'}</strong>
            <span className="muted small"> Every year of data for {many ? 'them' : 'the child'} is deleted.</span>
          </span>
        </label>
      </div>
      <Notice kind="warn">This cannot be undone. The dashboard numbers and the forecast update afterwards.</Notice>
    </Modal>
  )
}
