import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'

import ProviderNotes from '~/pages/provider/notes.vue'

const authorization = ref({ is_root: true, is_elevated: false })

vi.mock('~/composables/useAuthorization', () => ({
  useAuthorization: () => ({ useAccessControl: () => ({ authorization }) }),
}))
vi.mock('~/composables/useAlertDialog', () => ({ useAlertDialog: () => ({ alert: {} }) }))
vi.mock('~/composables/useProvider', () => ({
  useProvider: () => ({
    useProviderNotesQuery: () => ({
      data: ref({ data: [{ id: '1', title: 'Billing handover', updated_at: '2026-12-01' }] }),
    }),
    useCreateProviderNoteMutation: () => ({ isPending: ref(false) }),
    useUpdateProviderNoteMutation: () => ({ isPending: ref(false) }),
    useDeleteProviderNoteMutation: () => ({}),
  }),
}))

it('keeps notes readable and enables create, edit and the row menu only during elevation', async () => {
  const page = mount(ProviderNotes, {
    global: { stubs: { Icon: true, TooltipIcon: true, IconNameField: true } },
  })
  const controls = () => page.findAll('button').map((button) => button.element.disabled)
  expect(page.text()).toContain('Billing handover')
  expect(controls()).toEqual([true, true, true])
  expect(page.findAll('[title="Elevate to use this action"]')).toHaveLength(2)

  authorization.value.is_elevated = true
  await nextTick()
  expect(controls()).toEqual([false, false, false])
  expect(page.find('[title="Elevate to use this action"]').exists()).toBe(false)
  await page.get('tbody button').trigger('click')
  await flushPromises()
  const save = Array.from(
    document.querySelectorAll<HTMLButtonElement>('[role="dialog"] button')
  ).find((button) => button.textContent?.trim() === 'Save Changes')
  expect(save?.disabled).toBe(false)
  authorization.value.is_elevated = false
  await nextTick()
  expect(save?.disabled).toBe(true)
  expect(document.body.textContent).toContain('Elevate to use this action')
  page.unmount()
})
