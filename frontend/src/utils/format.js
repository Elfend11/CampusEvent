const DISPLAY_TIME_ZONE = 'Asia/Makassar'

const witaPartsFormatter = new Intl.DateTimeFormat('en-GB', {
  timeZone: DISPLAY_TIME_ZONE,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
  fractionalSecondDigits: 3,
  hourCycle: 'h23',
})

function getWitaParts(date) {
  return Object.fromEntries(
    witaPartsFormatter
      .formatToParts(date)
      .filter((part) => part.type !== 'literal')
      .map((part) => [part.type, Number(part.value)]),
  )
}

export function formatDateTime(value) {
  const date = safeDate(value)

  if (!date) {
    return '-'
  }

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: DISPLAY_TIME_ZONE,
  }).format(date)
}

function safeDate(value) {
  if (!value) {
    return null
  }

  const date = new Date(value)

  return Number.isNaN(date.getTime()) ? null : date
}

export function formatEventDay(value) {
  const date = safeDate(value)

  return date
    ? new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        timeZone: DISPLAY_TIME_ZONE,
      }).format(date)
    : '--'
}

export function formatEventMonth(value) {
  const date = safeDate(value)

  return date
    ? new Intl.DateTimeFormat('id-ID', {
        month: 'short',
        timeZone: DISPLAY_TIME_ZONE,
      }).format(date).replace('.', '')
    : '---'
}

export function formatEventDate(value) {
  const date = safeDate(value)

  if (!date) {
    return 'Jadwal menyusul'
  }

  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: DISPLAY_TIME_ZONE,
  }).format(date)
}

export function formatEventTime(value) {
  const date = safeDate(value)

  return date
    ? new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: DISPLAY_TIME_ZONE,
      }).format(date)
    : '--.--'
}

export function formatEventMoment(value) {
  const date = safeDate(value)

  if (!date) {
    return 'Jadwal menyusul'
  }

  return `${formatEventDate(value)} · ${formatEventTime(value)}`
}

export function isFutureDate(value) {
  const date = safeDate(value)

  return Boolean(date && date.getTime() > Date.now())
}

export function isDateWithin(value, start, end) {
  const date = safeDate(value)

  if (!date) {
    return false
  }

  const now = Date.now()
  const from = safeDate(start)
  const to = safeDate(end)

  return (!from || from.getTime() <= now) && (!to || now <= to.getTime())
}

export function formatPrice(value) {
  if (value === null || value === undefined) {
    return '-'
  }

  if (Number(value) === 0) {
    return 'Gratis'
  }

  return formatCurrencyAmount(value)
}

export function formatCurrencyAmount(value) {
  if (value === null || value === undefined) {
    return '-'
  }

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value))
}

export function toDateTimeLocal(value) {
  const date = safeDate(value)

  if (!date) {
    return ''
  }

  const parts = getWitaParts(date)

  return `${parts.year}-${String(parts.month).padStart(2, '0')}-${String(parts.day).padStart(2, '0')}T${String(parts.hour).padStart(2, '0')}:${String(parts.minute).padStart(2, '0')}`
}

export function witaDateTimeToUtcIso(value) {
  const match = value.match(
    /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2})(?:\.(\d{1,3}))?)?$/,
  )

  if (!match) {
    throw new RangeError('Jadwal WITA tidak valid.')
  }

  const [, year, month, day, hour, minute, second = '0', fraction = ''] = match
  const milliseconds = Number(fraction.padEnd(3, '0'))
  const wallTimeAsUtc = Date.UTC(
    Number(year),
    Number(month) - 1,
    Number(day),
    Number(hour),
    Number(minute),
    Number(second),
    milliseconds,
  )

  let timestamp = wallTimeAsUtc

  for (let attempt = 0; attempt < 3; attempt += 1) {
    const parts = getWitaParts(new Date(timestamp))
    const representedWallTime = Date.UTC(
      parts.year,
      parts.month - 1,
      parts.day,
      parts.hour,
      parts.minute,
      parts.second,
      parts.fractionalSecond,
    )
    const correction = wallTimeAsUtc - representedWallTime

    timestamp += correction

    if (correction === 0) {
      break
    }
  }

  const localDate = new Date(wallTimeAsUtc)
  if (
    localDate.getUTCFullYear() !== Number(year) ||
    localDate.getUTCMonth() + 1 !== Number(month) ||
    localDate.getUTCDate() !== Number(day) ||
    localDate.getUTCHours() !== Number(hour) ||
    localDate.getUTCMinutes() !== Number(minute) ||
    localDate.getUTCSeconds() !== Number(second) ||
    localDate.getUTCMilliseconds() !== milliseconds
  ) {
    throw new RangeError('Jadwal WITA tidak valid.')
  }

  return new Date(timestamp).toISOString()
}

export const registrationStatusLabels = {
  PENDING: 'Menunggu Pembayaran',
  CONFIRMED: 'Terkonfirmasi',
  EXPIRED: 'Kedaluwarsa',
  CANCELLED: 'Dibatalkan',
}

export const paymentStatusLabels = {
  PENDING: 'Belum Dibayar',
  PAID: 'Lunas',
  FAILED: 'Gagal',
}

export function registrationStatusLabel(status) {
  return registrationStatusLabels[status] ?? status
}

export function paymentStatusLabel(status) {
  return paymentStatusLabels[status] ?? status
}

