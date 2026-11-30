export const eventCategories = [
  {
    value: 'Seminar',
    label: 'Seminar',
    description: 'Diskusi, wawasan, dan pembicara inspiratif.',
    icon: 'seminar',
    tone: 'teal',
    color: 'var(--cat-seminar)',
    soft: 'var(--cat-seminar-soft)',
  },
  {
    value: 'Workshop',
    label: 'Workshop',
    description: 'Belajar praktik langsung bersama mentor.',
    icon: 'workshop',
    tone: 'amber',
    color: 'var(--cat-workshop)',
    soft: 'var(--cat-workshop-soft)',
  },
  {
    value: 'Kompetisi',
    label: 'Kompetisi',
    description: 'Adu ide, karya, dan bakat antar mahasiswa.',
    icon: 'kompetisi',
    tone: 'violet',
    color: 'var(--cat-kompetisi)',
    soft: 'var(--cat-kompetisi-soft)',
  },
  {
    value: 'Konser',
    label: 'Konser',
    description: 'Musik, panggung, dan energi komunitas kampus.',
    icon: 'konser',
    tone: 'rose',
    color: 'var(--cat-konser)',
    soft: 'var(--cat-konser-soft)',
  },
]

const fallbackCategory = {
  value: '',
  label: 'Event',
  description: 'Kegiatan kampus pilihan.',
  icon: 'spark',
  tone: 'teal',
  color: 'var(--cat-seminar)',
  soft: 'var(--cat-seminar-soft)',
}

const categoryMap = new Map(eventCategories.map((category) => [category.value, category]))

/*
 * Event records may carry a compound label such as "Workshop / IT" or
 * "Festival / Music". The public filter only exposes the four campus
 * categories, so the label is mapped to its closest category without
 * rewriting the stored value.
 */
const categoryAliases = [
  {
    value: 'Seminar',
    keywords: [
      'seminar',
      'forum',
      'talk',
      'diskusi',
      'discussion',
      'career',
      'academic',
      'exhibition',
      'pameran',
    ],
  },
  {
    value: 'Workshop',
    keywords: [
      'workshop',
      'training',
      'pelatihan',
      'class',
      'kelas',
      'bootcamp',
      'masterclass',
      'practice',
      'praktik',
      'leadership',
      'volunteer',
      'lingkungan',
    ],
  },
  {
    value: 'Kompetisi',
    keywords: ['kompetisi', 'competition', 'challenge', 'contest', 'lomba'],
  },
  {
    value: 'Konser',
    keywords: [
      'konser',
      'concert',
      'festival',
      'music',
      'musik',
      'entertainment',
      'acoustic',
      'performance',
    ],
  },
]

function tokensOf(value) {
  return String(value)
    .toLowerCase()
    .split(/[/,&|+-]+/)
    .map((token) => token.trim())
    .filter(Boolean)
}

/**
 * Resolve any stored category label to one of the four public categories.
 * Unknown labels are returned as-is so they are never silently grouped.
 */
export function normalizeCategory(value) {
  if (!value) {
    return ''
  }

  const raw = String(value).trim()

  if (categoryMap.has(raw)) {
    return raw
  }

  const tokens = tokensOf(raw)
  const exact = eventCategories.find(
    (category) => category.value.toLowerCase() === raw.toLowerCase(),
  )

  if (exact) {
    return exact.value
  }

  for (const alias of categoryAliases) {
    if (tokens.some((token) => alias.keywords.includes(token))) {
      return alias.value
    }
  }

  return raw
}

export function categoryMeta(value) {
  const normalized = normalizeCategory(value)
  const known = categoryMap.get(normalized)

  if (known) {
    return {
      ...known,
      raw: value ?? '',
      topic: String(value ?? '')
        .split('/')
        .slice(1)
        .join('/')
        .trim(),
    }
  }

  return {
    ...fallbackCategory,
    value: normalized,
    label: value || 'Event',
    raw: value ?? '',
    topic: '',
  }
}

export function categoryLabel(value) {
  return categoryMeta(value).label
}

export function categoryOptions() {
  return eventCategories.map(({ value, label }) => ({ value, label }))
}
