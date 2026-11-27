import { useMemo, useState } from 'react'

/** Click on the active column flips the direction; click on another column starts ascending. */
export const nextSort = (sort, key) =>
  sort?.key === key ? { key, dir: sort.dir === 'asc' ? 'desc' : 'asc' } : { key, dir: 'asc' }

const isEmpty = (v) => v === null || v === undefined || v === ''

/**
 * Sorting for small tables that are fully loaded in the browser.
 * accessors: { columnKey: (row) => value }.  Empty values always go last.
 */
export function useSorted(rows, accessors, initial) {
  const [sort, setSort] = useState(initial)

  const sorted = useMemo(() => {
    const get = sort && accessors[sort.key]
    if (!get) return rows
    const factor = sort.dir === 'desc' ? -1 : 1
    return [...rows].sort((a, b) => {
      const x = get(a)
      const y = get(b)
      if (isEmpty(x) && isEmpty(y)) return 0
      if (isEmpty(x)) return 1
      if (isEmpty(y)) return -1
      if (typeof x === 'number' && typeof y === 'number') return (x - y) * factor
      return String(x).localeCompare(String(y), undefined, { numeric: true, sensitivity: 'base' }) * factor
    })
  }, [rows, sort, accessors])

  return { rows: sorted, sort, setSort, onSort: (key) => setSort((s) => nextSort(s, key)) }
}
