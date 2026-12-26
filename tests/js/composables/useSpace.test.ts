import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'

import { queryKeys } from '~/composables/useQueryClient'

import { withSetup, type Harness } from '../support/harness'

const update = vi.fn()

const success = vi.fn()
const failure = vi.fn()

vi.mock('~/api', () => ({ api: { spaces: { update } } }))
vi.mock('vue-sonner', () => ({ toast: { success, error: failure } }))

/** useAuth pulls in the router; the mutations only read isAuthenticated. */
const isAuthenticated = ref(true)
vi.mock('~/composables/useAuth', () => ({ useAuth: () => ({ isAuthenticated }) }))

const { useSpaces } = await import('~/composables/useSpace')

const SPACE = 'space-1'

const spaceResource = (defaultLanguage: string, overrides: Partial<SpaceResource> = {}) =>
  ({
    id: SPACE,
    name: 'B10cks',
    slug: 'b10cks',
    settings: { default_language: defaultLanguage },
    ...overrides,
  }) as unknown as SpaceResource

let harness: Harness<ReturnType<typeof setup>> | undefined

const setup = () => {
  const spaces = useSpaces()

  return { updateSpace: spaces.useUpdateSpaceMutation() }
}

const mount = (seed?: SpaceResource) => {
  harness = withSetup(setup, {
    seed: seed
      ? [
          [queryKeys.spaces.detail(SPACE), seed],
          [queryKeys.contentMenu(SPACE).all(), { 'content-1': { id: 'content-1' } }],
        ]
      : undefined,
  })

  return harness
}

beforeEach(() => {
  update.mockReset()
  success.mockReset()
  failure.mockReset()
  isAuthenticated.value = true
})

afterEach(() => {
  harness?.unmount()
  harness = undefined
})

describe('useUpdateSpaceMutation', () => {
  it('invalidates the cached content menu when the default language changes', async () => {
    const local = mount(spaceResource('en'))
    update.mockResolvedValue({ data: spaceResource('tr') })

    await local.result.updateSpace.mutateAsync({
      id: SPACE,
      payload: { settings: { default_language: 'tr' } },
    })

    expect(local.queryClient.getQueryState(queryKeys.contentMenu(SPACE).all())?.isInvalidated).toBe(
      true
    )
  })

  it('keeps the cached content menu when a settings save leaves the default language alone', async () => {
    const local = mount(spaceResource('en'))
    update.mockResolvedValue({ data: spaceResource('en') })

    await local.result.updateSpace.mutateAsync({
      id: SPACE,
      payload: { settings: { default_language: 'en', content_sorting: true } },
    })

    expect(local.queryClient.getQueryState(queryKeys.contentMenu(SPACE).all())?.isInvalidated).toBe(
      false
    )
  })

  it('keeps the cached content menu for updates that do not touch settings', async () => {
    const local = mount(spaceResource('en'))
    update.mockResolvedValue({ data: spaceResource('en', { name: 'Renamed' }) })

    await local.result.updateSpace.mutateAsync({
      id: SPACE,
      payload: { name: 'Renamed' },
    })

    expect(local.queryClient.getQueryState(queryKeys.contentMenu(SPACE).all())?.isInvalidated).toBe(
      false
    )
  })
})
