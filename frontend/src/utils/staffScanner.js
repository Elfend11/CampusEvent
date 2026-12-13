export const SCANNER_EVENT_STATUSES = ['PUBLISHED', 'CLOSED']

function toTimestamp(value) {
  if (value === null || value === undefined || value === '') {
    return NaN
  }

  const timestamp = new Date(value).getTime()

  return Number.isFinite(timestamp) ? timestamp : NaN
}

/**
 * Mirrors CheckInService::isEventOpen on the backend:
 * status must be PUBLISHED/CLOSED and the event window must be valid and
 * include the reference time. Invalid or missing dates never open the scanner.
 */
export function canUseScanner(event, now = Date.now()) {
  if (!event || !SCANNER_EVENT_STATUSES.includes(event.status)) {
    return false
  }

  const reference = now instanceof Date ? now.getTime() : Number(now)
  const start = toTimestamp(event.event_start)
  const end = toTimestamp(event.event_end)

  if (!Number.isFinite(reference) || Number.isNaN(start) || Number.isNaN(end)) {
    return false
  }

  return start <= reference && reference <= end
}
