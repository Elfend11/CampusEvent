import { describe, expect, it } from 'vitest'

import {
  formatDateTime,
  formatEventDate,
  formatEventTime,
  formatPrice,
  isDateWithin,
  isFutureDate,
  paymentStatusLabel,
  registrationStatusLabel,
  toDateTimeLocal,
  witaDateTimeToUtcIso,
} from '@/utils/format'

describe('format utils', () => {
  it('formats free and paid prices for the UI', () => {
    expect(formatPrice(0)).toBe('Gratis')
    expect(formatPrice(25000)).toContain('25.000')
    expect(formatPrice(null)).toBe('-')
  })

  it('maps registration and payment statuses to Indonesian labels', () => {
    expect(registrationStatusLabel('PENDING')).toBe('Menunggu Pembayaran')
    expect(registrationStatusLabel('CONFIRMED')).toBe('Terkonfirmasi')
    expect(registrationStatusLabel('UNKNOWN')).toBe('UNKNOWN')
    expect(paymentStatusLabel('PAID')).toBe('Lunas')
    expect(paymentStatusLabel('FAILED')).toBe('Gagal')
  })

  it('round-trips a WITA wall-clock value without changing the intended time', () => {
    const iso = witaDateTimeToUtcIso('2027-01-15T05:30')

    expect(iso).toBe('2027-01-14T21:30:00.000Z')
    expect(toDateTimeLocal(iso)).toBe('2027-01-15T05:30')
  })

  it('rejects malformed WITA wall-clock values', () => {
    expect(() => witaDateTimeToUtcIso('2027-13-40T99:99')).toThrow(RangeError)
    expect(() => witaDateTimeToUtcIso('bukan tanggal')).toThrow(RangeError)
  })

  it('renders schedule placeholders and date helpers safely', () => {
    expect(formatDateTime(null)).toBe('-')
    expect(formatDateTime('not-a-date')).toBe('-')
    expect(formatEventDate(null)).toBe('Jadwal menyusul')
    expect(formatEventTime(null)).toBe('--.--')
    expect(isFutureDate('2999-01-01T00:00:00.000Z')).toBe(true)
    expect(isFutureDate('not-a-date')).toBe(false)
    expect(
      isDateWithin(
        '2027-01-15T00:00:00.000Z',
        '2020-01-01T00:00:00.000Z',
        '2999-01-01T00:00:00.000Z',
      ),
    ).toBe(true)
    expect(
      isDateWithin(
        '2027-01-15T00:00:00.000Z',
        '2020-01-01T00:00:00.000Z',
        '2020-02-01T00:00:00.000Z',
      ),
    ).toBe(false)
  })
})
