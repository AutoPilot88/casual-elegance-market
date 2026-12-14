// Browser database (IndexedDB) wrapper. Falls back to memory when IDB is unavailable (e.g. private mode).
import { get, set, del } from 'idb-keyval'

const memory = new Map()

export async function load(key, fallback = null) {
  try {
    const v = await get(key)
    return v === undefined ? fallback : v
  } catch {
    return memory.has(key) ? memory.get(key) : fallback
  }
}

export async function save(key, value) {
  // structuredClone strips Vue proxies
  const plain = JSON.parse(JSON.stringify(value))
  try {
    await set(key, plain)
  } catch {
    memory.set(key, plain)
  }
}

export async function remove(key) {
  try { await del(key) } catch { memory.delete(key) }
}
