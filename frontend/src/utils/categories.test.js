import { describe, expect, it } from 'vitest'

import {
  categoryLabel,
  categoryMeta,
  categoryOptions,
  eventCategories,
  normalizeCategory,
} from '@/utils/categories'

describe('category utils', () => {
  it('keeps the four public categories', () => {
    expect(eventCategories.map((category) => category.value)).toEqual([
      'Seminar',
      'Workshop',
      'Kompetisi',
      'Konser',
    ])
    expect(categoryOptions()).toHaveLength(4)
  })

  it('maps compound and aliased labels to a public category', () => {
    expect(normalizeCategory('Workshop / IT')).toBe('Workshop')
    expect(normalizeCategory('Festival / Music')).toBe('Konser')
    expect(normalizeCategory('Career')).toBe('Seminar')
    expect(normalizeCategory('seminar')).toBe('Seminar')
  })

  it('does not silently group an unknown category', () => {
    expect(normalizeCategory('Bazaar')).toBe('Bazaar')
    expect(categoryLabel('Bazaar')).toBe('Bazaar')
  })

  it('provides a safe fallback for missing categories', () => {
    const meta = categoryMeta(null)

    expect(meta.label).toBe('Event')
    expect(meta.icon).toBe('spark')
  })

  it('keeps the raw topic after a slash for display', () => {
    expect(categoryMeta('Workshop / IT').topic).toBe('IT')
  })
})
