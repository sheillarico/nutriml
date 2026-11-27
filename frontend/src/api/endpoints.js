import { http } from './client.js'

export const getSummary = () => http.get('/dashboard/summary').then((r) => r.data)
export const getBarangayStats = (indicator) =>
  http.get('/dashboard/barangays', { params: { indicator } }).then((r) => r.data)
export const getModelInfo = () => http.get('/dashboard/model').then((r) => r.data)
export const runForecast = () => http.post('/forecast/run').then((r) => r.data)

export const getBarangays = () => http.get('/barangays').then((r) => r.data.data)
export const getRecords = (params) => http.get('/records', { params }).then((r) => r.data)

export const getImports = () => http.get('/imports').then((r) => r.data.data)
export const getImport = (id) => http.get(`/imports/${id}`).then((r) => r.data)
export const uploadImport = (file, onProgress) => {
  const form = new FormData()
  form.append('file', file)
  return http
    .post('/imports', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 180000,   // small files are imported during the upload request
      onUploadProgress: (e) => e.total && onProgress?.(Math.round((e.loaded / e.total) * 100)),
    })
    .then((r) => r.data.data)
}

export const saveMeasurement = (payload) => http.post('/measurements', payload).then((r) => r.data)

// Editing and deleting
export const updateRecord = (id, payload) => http.put(`/records/${id}`, payload).then((r) => r.data.data)
export const bulkUpdateRecords = (ids, changes) => http.post('/records/bulk-update', { ids, ...changes }).then((r) => r.data)
export const bulkDeleteRecords = (ids, scope) => http.post('/records/bulk-delete', { ids, scope }).then((r) => r.data)
export const deleteImport = (id) => http.delete(`/imports/${id}`).then((r) => r.data)

// Delete every record (needs the typed phrase and the admin's password)
export const resetAllData = (password) =>
  http.post('/data/reset', { confirmation: 'DELETE ALL', password }).then((r) => r.data)
