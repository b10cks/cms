<script setup lang="ts">
import type { TagsInputItemDeleteProps } from 'reka-ui'
import { injectTagsInputItemContext, TagsInputItemDelete, useForwardProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { computed } from 'vue'

import { cn } from '@/lib/utils'
import Icon from '~/components/Icon.vue'

const props = defineProps<TagsInputItemDeleteProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = computed(() => {
  const { class: _, ...delegated } = props

  return delegated
})

const forwardedProps = useForwardProps(delegatedProps)
const item = injectTagsInputItemContext()
</script>

<template>
  <TagsInputItemDelete
    v-bind="forwardedProps"
    :aria-label="$t('actions.remove')"
    :aria-describedby="item.textId || undefined"
    :class="
      cn('mr-1 flex cursor-pointer rounded-sm bg-transparent transition-colors duration-100 hover:text-destructive-ink focus-visible:outline-2 focus-visible:outline-ring', props.class)
    "
  >
    <slot>
      <Icon
        name="lucide:x"
        size="14"
      />
    </slot>
  </TagsInputItemDelete>
</template>
