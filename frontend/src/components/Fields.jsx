/** A labelled drop-down. The current value is always listed, even if it is not one of the standard options. */
export function Select({ label, value, onChange, options, required = false, placeholder = 'Select…' }) {
  const list = options.map((o) => (Array.isArray(o) ? o : [o, o]))
  if (value && !list.some(([v]) => String(v) === String(value))) list.unshift([value, value])
  return (
    <label>{label}
      <select value={value} onChange={onChange} required={required}>
        <option value="">{placeholder}</option>
        {list.map(([v, text]) => <option key={v} value={v}>{text}</option>)}
      </select>
    </label>
  )
}

export const NUTRITION = {
  wfa_status: { label: 'Weight for age', options: [['N', 'Normal'], ['MUW', 'Moderately underweight'], ['SUW', 'Severely underweight']] },
  hfa_status: { label: 'Height for age', options: [['N', 'Normal'], ['MSt', 'Moderately stunted'], ['SSt', 'Severely stunted'], ['T', 'Tall']] },
  wfh_status: { label: 'Weight for height', options: [['N', 'Normal'], ['MW/MAM', 'Moderately wasted'], ['SW/SAM', 'Severely wasted'], ['OW', 'Overweight'], ['Ob', 'Obese']] },
}

export const HEALTH_FIELDS = [
  { key: 'deworming', label: 'Deworming', options: ['200 mg Albendazole', '400 mg Albendazole'] },
  { key: 'vitamins', label: 'Vitamin A', options: ['100,000 IU Vit A', '200,000 IU Vit A'] },
  { key: 'immunization', label: 'Immunization', options: ['Completed', 'Partially', 'Not Completed'] },
  { key: 'breastfeeding', label: 'Breastfeeding', options: ['Yes', 'No'] },
  { key: 'recent_illness', label: 'Recent illness', options: ['Asymptomatic', 'Cold', 'Cough', 'Fever', 'Flu', 'Allergy'] },
  { key: 'feeding_program', label: 'Feeding program', options: ['Yes', 'No'] },
]
