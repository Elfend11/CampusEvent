import { describe, expect, it } from 'vitest'

import { canUseScanner } from '@/utils/staffScanner'

const NOW = Date.parse('2026-12-12T12:00:00+08:00')

function event(overrides = {}) {
  return {
    id: 1,
    status: 'PUBLISHED',
    event_start: '2026-12-12T10:00:00+08:00',
    event_end: '2026-12-12T14:00:00+08:00',
    ...overrides,
  }
}

describe('canUseScanner', () => {
  it('rejects an event that has not started yet', () => {
    expect(canUseScanner(event({
      event_start: '2026-12-12T13:00:00+08:00',
      event_end: '2026-12-12T15:00:00+08:00',
    }), NOW)).toBe(false)
  })

  it('accepts an event that is currently running', () => {
    expect(canUseScanner(event(), NOW)).toBe(true)
    expect(canUseScanner(event({ status: 'CLOSED' }), NOW)).toBe(true)
  })

  it('rejects an event that has already ended', () => {
    expect(canUseScanner(event({
      event_start: '2026-12-12T08:00:00+08:00',
      event_end: '2026-12-12T11:00:00+08:00',
    }), NOW)).toBe(false)
  })

  it.each([
    ['missing start', { event_start: null }],
    ['invalid start', { event_start: 'not-a-date' }],
    ['empty start', { event_start: '' }],
    ['missing end', { event_end: null }],
    ['invalid end', { event_end: 'not-a-date' }],
    ['empty end', { event_end: '' }],
  ])('rejects an event with %s', (_label, overrides) => {
    expect(canUseScanner(event(overrides), NOW)).toBe(false)
  })

  it.each(['DRAFT', 'CANCELLED', 'ARCHIVED', null, undefined])(
    'rejects ineligible status %s',
    (status) => {
      expect(canUseScanner(event({ status }), NOW)).toBe(false)
    },
  )

  it('rejects a missing event', () => {
    expect(canUseScanner(null, NOW)).toBe(false)
  })
})
