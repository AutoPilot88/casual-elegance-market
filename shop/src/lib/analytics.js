// First-party analytics. Events are only sent after the user accepts the agreement (consent === 'granted').
import { ref } from 'vue'
import { load, save } from './storage'

export const consent = ref(null) // null = not asked yet, 'granted' | 'denied'

let visitorId = null
let sessionId = null
let queue = []
let timer = null
let attribution = null // utm/referrer for the first event of the session

const uid = () => (crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + Math.random().toString(36).slice(2))

export async function initAnalytics() {
  const state = await load('analytics', {})
  consent.value = state.consent ?? null
  visitorId = state.visitorId || uid()
  if (!state.visitorId) await save('analytics', { ...state, visitorId })

  sessionId = sessionStorage.getItem('ce_session')
  if (!sessionId) {
    sessionId = uid()
    sessionStorage.setItem('ce_session', sessionId)
    const params = new URLSearchParams(location.search)
    const ref = document.referrer && !document.referrer.startsWith(location.origin) ? document.referrer : null
    attribution = {
      referrer: ref,
      utm_source: params.get('utm_source'),
      utm_medium: params.get('utm_medium'),
      utm_campaign: params.get('utm_campaign'),
    }
  }

  document.addEventListener('visibilitychange', () => document.visibilityState === 'hidden' && flush(true))
  window.addEventListener('pagehide', () => flush(true))
}

export async function setConsent(value) {
  consent.value = value
  const state = await load('analytics', {})
  await save('analytics', { ...state, visitorId, consent: value })
  if (value !== 'granted') queue = []
}

export function getVisitorId() {
  return visitorId
}

export function track(type, data = {}) {
  if (consent.value !== 'granted') return
  const event = { type, path: location.pathname, ts: Date.now(), ...data }
  if (attribution) {
    Object.assign(event, attribution)
    attribution = null
  }
  queue.push(event)
  if (queue.length >= 10) flush()
  else if (!timer) timer = setTimeout(flush, 4000)
}

function flush(beacon = false) {
  clearTimeout(timer)
  timer = null
  if (!queue.length || consent.value !== 'granted') return
  const body = JSON.stringify({ visitor_id: visitorId, session_id: sessionId, events: queue.splice(0, 50) })
  if (beacon && navigator.sendBeacon) {
    navigator.sendBeacon('/api/shop/events', new Blob([body], { type: 'application/json' }))
  } else {
    fetch('/api/shop/events', { method: 'POST', body, keepalive: true, headers: { 'Content-Type': 'application/json' } }).catch(() => {})
  }
}
