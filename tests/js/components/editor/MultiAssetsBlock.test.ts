import { shallowMount } from '@vue/test-utils'
import { expect, it } from 'vitest'

import AssetDetailsDialog from '~/components/assets/AssetDetailsDialog.vue'
import MultiAssetsBlock from '~/components/editor/MultiAssetsBlock.vue'

it('edits only the selected use of a repeated gallery image', async () => {
  const image = (alt: string): AssetValue => ({
    type: 'asset',
    id: 'lake',
    full_path: 'images/lake.jpg',
    filename: 'lake.jpg',
    extension: 'jpg',
    mime_type: 'image/jpeg',
    size: 1024,
    data: { fields: { _default: { alt } } },
  })
  const wrapper = shallowMount(MultiAssetsBlock, {
    props: {
      spaceId: 'space',
      item: { key: 'gallery' },
      modelValue: [image('First'), image('Second')],
    },
  })

  await wrapper.findAll('[aria-label="Details"]')[1].trigger('click')
  const dialog = wrapper.getComponent(AssetDetailsDialog)
  expect(dialog.props('asset')).toEqual(image('Second'))
  dialog.vm.$emit('update:asset', image('Updated'))

  expect(wrapper.emitted('update:modelValue')?.[0][0]).toEqual([image('First'), image('Updated')])
  wrapper.unmount()
})
