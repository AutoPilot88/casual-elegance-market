const BASE = '/api/shop'

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

async function request(path, options = {}) {
  let res
  try {
    res = await fetch(BASE + path, {
      ...options,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(options.headers || {}) },
    })
  } catch {
    throw new ApiError('Нет соединения с интернетом. Попробуйте ещё раз.', 0)
  }
  if (res.status === 204) return null
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    const msg = res.status === 429 ? 'Слишком много попыток. Подождите минуту.' : data.message || 'Что-то пошло не так'
    throw new ApiError(msg, res.status, data.errors || {})
  }
  return data
}

// tiny in-memory cache for GET requests (per page session)
const cache = new Map()
function cached(path, ttl = 60_000) {
  const hit = cache.get(path)
  if (hit && Date.now() - hit.t < ttl) return hit.p
  const p = request(path).catch((e) => { cache.delete(path); throw e })
  cache.set(path, { t: Date.now(), p })
  return p
}

export const api = {
  config: () => cached('/config', 600_000),
  home: () => cached('/home'),
  categories: () => cached('/categories'),
  catalog: () => cached('/catalog'),
  category: (slug, page = 1, section = '') =>
    cached(`/categories/${encodeURIComponent(slug)}?page=${page}${section ? `&section=${section}` : ''}`),
  product: (slug) => cached(`/products/${encodeURIComponent(slug)}`),
  productsByIds: (ids) => request(`/products?ids=${ids.join(',')}`),
  contacts: () => cached('/contacts', 600_000),
  page: (slug) => cached(`/pages/${encodeURIComponent(slug)}`, 600_000),
  createOrder: (payload) => request('/orders', { method: 'POST', body: JSON.stringify(payload) }),
}
