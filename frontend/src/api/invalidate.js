// After data changes, every screen that shows numbers must reload.
export function invalidateData(queryClient) {
  for (const key of ['records', 'summary', 'barangay-stats', 'model', 'imports', 'import']) {
    queryClient.invalidateQueries({ queryKey: [key] })
  }
}
