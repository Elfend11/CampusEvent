import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import CountdownTimer from '@/components/CountdownTimer.vue'

describe('CountdownTimer', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2027-01-01T00:00:00.000Z'))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('shows the remaining reservation time and expires at zero', async () => {
    const wrapper = mount(CountdownTimer, {
      props: { expiresAt: '2027-01-01T00:02:05.000Z' },
    })

    expect(wrapper.text()).toBe('02:05')

    await vi.advanceTimersByTimeAsync(126_000)

    expect(wrapper.text()).toBe('Kedaluwarsa')
    expect(wrapper.classes()).toContain('countdown-expired')

    wrapper.unmount()
  })

  it('never shows a negative countdown', () => {
    const wrapper = mount(CountdownTimer, {
      props: { expiresAt: '2026-12-31T23:00:00.000Z' },
    })

    expect(wrapper.text()).toBe('Kedaluwarsa')

    wrapper.unmount()
  })
})
