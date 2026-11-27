import { createContext, useCallback, useContext, useEffect, useMemo } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { ensureCsrf, http } from '../api/client.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const queryClient = useQueryClient()

  const me = useQuery({
    queryKey: ['me'],
    queryFn: async () => {
      try {
        return (await http.get('/auth/me')).data
      } catch (error) {
        if (error.response?.status === 401) return null
        throw error
      }
    },
    staleTime: Infinity,
  })

  useEffect(() => {
    const onUnauthorized = () => queryClient.setQueryData(['me'], null)
    window.addEventListener('nutriml:unauthorized', onUnauthorized)
    return () => window.removeEventListener('nutriml:unauthorized', onUnauthorized)
  }, [queryClient])

  const login = useCallback(
    async (email, password) => {
      await ensureCsrf()
      const { data } = await http.post('/auth/login', { email, password })
      queryClient.setQueryData(['me'], data.user)
    },
    [queryClient],
  )

  const logout = useCallback(async () => {
    try {
      await http.post('/auth/logout')
    } finally {
      queryClient.clear()
      queryClient.setQueryData(['me'], null)
    }
  }, [queryClient])

  const value = useMemo(
    () => ({ user: me.data ?? null, loading: me.isLoading, login, logout }),
    [me.data, me.isLoading, login, logout],
  )
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export const useAuth = () => useContext(AuthContext)
