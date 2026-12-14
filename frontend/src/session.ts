import { reactive } from 'vue'

interface Profile { name: string; email: string }
interface Credentials { email: string; password: string }

export class SessionError extends Error {
  constructor(readonly status: number, readonly fields: Record<string, string[]> = {}) {
    super('Permintaan akun gagal.')
  }
}

export async function request<T>(path: string, body?: object, method: 'GET' | 'POST' | 'PUT' = body ? 'POST' : 'GET'): Promise<T | null> {
  return (await requestEnvelope<T>(path, body, method))?.data ?? null
}

export async function requestEnvelope<T>(path: string, body?: object, method: 'GET' | 'POST' | 'PUT' = body ? 'POST' : 'GET'): Promise<{ data: T; meta?: { nextCursor?: string | null } } | null> {
  const headers = new Headers({ Accept: 'application/json' })
  if (method !== 'GET') {
    const csrf = await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', headers })
    if (!csrf.ok) throw new SessionError(csrf.status)
    const token = document.cookie.split('; ').find(part => part.startsWith('XSRF-TOKEN='))
    if (!token) throw new SessionError(419)
    headers.set('X-XSRF-TOKEN', decodeURIComponent(token.slice('XSRF-TOKEN='.length)))
  }
  if (body) headers.set('Content-Type', 'application/json')
  const response = await fetch('/api/v1' + path, {
    headers, credentials: 'same-origin', cache: 'no-store', method,
    body: body ? JSON.stringify(body) : undefined,
  })
  if (!response.ok) {
    if (response.status === 401) state.user = null
    const details = await response.json().catch(() => null)
    throw new SessionError(response.status, details?.errors)
  }
  return response.status === 204 ? null : await response.json()
}

const state = reactive<{ user: Profile | null }>({ user: null })

export const session = {
  get user() { return state.user },
  async restore() {
    try { state.user = await request<Profile>('/me') }
    catch (error) {
      if (!(error instanceof SessionError) || error.status !== 401) throw error
      state.user = null
    }
    return state.user
  },
  async register(fields: Credentials & { name: string }) { await request('/register', fields) },
  async login(fields: Credentials) { state.user = await request<Profile>('/login', fields) },
  async logout() {
    try { await request('/logout', {}) }
    catch (error) { if (!(error instanceof SessionError) || error.status !== 401) throw error }
    state.user = null
  },
}
