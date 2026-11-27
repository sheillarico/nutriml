import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { getBarangays, saveMeasurement, uploadImport } from '../api/endpoints.js'
import { errorMessage } from '../api/client.js'
import { Card, Notice, PageHeader } from '../components/Common.jsx'

const REQUIRED_COLUMNS = [
  'FULL NAME OF CHILD', "ADDRESS OR LOCATION OF CHILD'S RESIDENCE", 'DATE MEASURED', 'WEIGHT', 'HEIGHT',
]

function UploadTab() {
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [file, setFile] = useState(null)
  const [progress, setProgress] = useState(0)

  const upload = useMutation({
    mutationFn: () => uploadImport(file, setProgress),
    onSuccess: (batch) => {
      queryClient.invalidateQueries({ queryKey: ['imports'] })
      navigate(`/imports/${batch.id}`)
    },
  })

  return (
    <Card title="Upload a CSV file" subtitle="Use the same format as your yearly lists. Re-uploading a file is safe: records that already exist are skipped.">
      <div className="upload-box">
        <input type="file" accept=".csv,text/csv" onChange={(e) => { setFile(e.target.files?.[0] ?? null); upload.reset(); setProgress(0) }} />
        {file && <p className="muted small">{file.name} · {(file.size / 1024 / 1024).toFixed(2)} MB</p>}
        {upload.isPending && (
          <div className="progress" aria-label="Upload progress"><div style={{ width: `${progress}%` }} /></div>
        )}
        {upload.isError && <Notice kind="bad">{errorMessage(upload.error, 'The upload failed.')}</Notice>}
        <button className="btn btn-primary" disabled={!file || upload.isPending} onClick={() => upload.mutate()}>
          {upload.isPending ? `Uploading… ${progress}%` : 'Upload and import'}
        </button>
      </div>
      <p className="muted small">
        The file needs these columns: {REQUIRED_COLUMNS.join(', ')}. Other columns (sex, date of birth, the three
        nutrition status columns, immunization, and so on) are used when present. Large files are processed in the
        background and may take a few minutes. You can watch progress on the next page.
      </p>
    </Card>
  )
}

const NUTRITION = {
  wfa_status: { label: 'Weight for age', options: [['N', 'Normal'], ['MUW', 'Moderately underweight'], ['SUW', 'Severely underweight']] },
  hfa_status: { label: 'Height for age', options: [['N', 'Normal'], ['MSt', 'Moderately stunted'], ['SSt', 'Severely stunted'], ['T', 'Tall']] },
  wfh_status: { label: 'Weight for height', options: [['N', 'Normal'], ['MW/MAM', 'Moderately wasted'], ['SW/SAM', 'Severely wasted'], ['OW', 'Overweight'], ['Ob', 'Obese']] },
}

const EMPTY = {
  child_name: '', sex: '', date_of_birth: '', guardian_name: '', is_ip_group: false,
  barangay: '', zone: '', date_measured: '', weight: '', height: '',
  wfa_status: '', hfa_status: '', wfh_status: '',
  deworming: '', vitamins: '', immunization: '', breastfeeding: '', recent_illness: '', feeding_program: '',
}

function Select({ label, value, onChange, options, required, placeholder = 'Select…' }) {
  return (
    <label>{label}
      <select value={value} onChange={onChange} required={required}>
        <option value="">{placeholder}</option>
        {options.map((o) => {
          const [v, text] = Array.isArray(o) ? o : [o, o]
          return <option key={v} value={v}>{text}</option>
        })}
      </select>
    </label>
  )
}

function ManualTab() {
  const queryClient = useQueryClient()
  const barangays = useQuery({ queryKey: ['barangays'], queryFn: getBarangays })
  const [form, setForm] = useState(EMPTY)
  const today = new Date().toISOString().slice(0, 10)

  const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  const save = useMutation({
    mutationFn: () => saveMeasurement(Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['summary'] })
      queryClient.invalidateQueries({ queryKey: ['barangay-stats'] })
      queryClient.invalidateQueries({ queryKey: ['records'] })
      // Keep where and when (convenient for entering many children), clear the child.
      setForm((f) => ({ ...EMPTY, barangay: f.barangay, zone: f.zone, date_measured: f.date_measured }))
    },
  })

  const submit = (e) => {
    e.preventDefault()
    save.mutate()
  }

  return (
    <form onSubmit={submit}>
      {save.isSuccess && <Notice kind="good">Record saved. You can enter the next child.</Notice>}
      {save.isError && <Notice kind="bad">{errorMessage(save.error)}</Notice>}

      <Card title="Child">
        <div className="form-grid">
          <label>Full name of child
            <input value={form.child_name} onChange={set('child_name')} required placeholder="LASTNAME, FIRSTNAME" />
          </label>
          <Select label="Sex" value={form.sex} onChange={set('sex')} options={[['M', 'Male'], ['F', 'Female']]} />
          <label>Date of birth
            <input type="date" value={form.date_of_birth} onChange={set('date_of_birth')} max={today} required />
          </label>
          <label>Mother or caregiver
            <input value={form.guardian_name} onChange={set('guardian_name')} />
          </label>
          <Select label="Barangay" value={form.barangay} onChange={set('barangay')} required
            options={(barangays.data ?? []).map((b) => b.name)} />
          <label>Zone (optional)
            <input value={form.zone} onChange={set('zone')} maxLength={4} placeholder="e.g. 4B" />
          </label>
          <label className="check">
            <input type="checkbox" checked={form.is_ip_group} onChange={set('is_ip_group')} /> Belongs to an IP group
          </label>
        </div>
      </Card>

      <Card title="Measurement" subtitle="The nutrition status is entered as classified from the growth standards.">
        <div className="form-grid">
          <label>Date measured
            <input type="date" value={form.date_measured} onChange={set('date_measured')} max={today} required />
          </label>
          <label>Weight (kg)
            <input type="number" step="0.01" min="1" max="40" value={form.weight} onChange={set('weight')} />
          </label>
          <label>Height or length (cm)
            <input type="number" step="0.1" min="30" max="140" value={form.height} onChange={set('height')} />
          </label>
          {Object.entries(NUTRITION).map(([key, def]) => (
            <Select key={key} label={def.label} value={form[key]} onChange={set(key)} options={def.options} />
          ))}
        </div>
        <p className="muted small">Enter at least one nutrition status.</p>
      </Card>

      <Card title="Health and programs (optional)">
        <div className="form-grid">
          <Select label="Deworming" value={form.deworming} onChange={set('deworming')} options={['200 mg Albendazole', '400 mg Albendazole']} />
          <Select label="Vitamin A" value={form.vitamins} onChange={set('vitamins')} options={['100,000 IU Vit A', '200,000 IU Vit A']} />
          <Select label="Immunization" value={form.immunization} onChange={set('immunization')} options={['Completed', 'Partially', 'Not Completed']} />
          <Select label="Breastfeeding" value={form.breastfeeding} onChange={set('breastfeeding')} options={['Yes', 'No']} />
          <Select label="Recent illness" value={form.recent_illness} onChange={set('recent_illness')}
            options={['Asymptomatic', 'Cold', 'Cough', 'Fever', 'Flu', 'Allergy']} />
          <Select label="Feeding program" value={form.feeding_program} onChange={set('feeding_program')} options={['Yes', 'No']} />
        </div>
      </Card>

      <div className="form-actions">
        <button className="btn btn-primary" disabled={save.isPending}>{save.isPending ? 'Saving…' : 'Save record'}</button>
        <button type="button" className="btn btn-ghost" onClick={() => { setForm(EMPTY); save.reset() }}>Clear form</button>
      </div>
    </form>
  )
}

export default function AddDataPage() {
  const [tab, setTab] = useState('upload')
  return (
    <>
      <PageHeader title="Add data" subtitle="Import a yearly list from a CSV file, or enter one child at a time" />
      <div className="tabs">
        <button className={tab === 'upload' ? 'tab active' : 'tab'} onClick={() => setTab('upload')}>Upload CSV</button>
        <button className={tab === 'manual' ? 'tab active' : 'tab'} onClick={() => setTab('manual')}>Manual entry</button>
      </div>
      {tab === 'upload' ? <UploadTab /> : <ManualTab />}
    </>
  )
}
