<script setup lang="ts">
import { Button } from '~/components/ui/button'
import { Dialog, DialogContent, DialogFooter, DialogHeaderCombined } from '~/components/ui/dialog'
import { InputField, SelectField, TextField } from '~/components/ui/form'
import type { StepUpCredential } from '~/api/resources/personal-access-tokens'
import { useRootAccess } from '~/composables/useRootAccess'
import { ELEVATION_DURATIONS, type ElevationDuration } from '~/types/provider-console'

const open = defineModel<boolean>('open', { required: true })

const { t } = useI18n()
const { useElevateMutation } = useRootAccess()
const elevate = useElevateMutation()

const reason = ref('')
const duration = ref<ElevationDuration>(30)
const stepUpFactor = ref<StepUpCredential['factor'] | null>(null)
const stepUpValue = ref('')
const stepUpError = ref<string | null>(null)
const form = useTemplateRef<HTMLFormElement>('form')

const durationOptions = computed(() =>
  ELEVATION_DURATIONS.map((minutes) => ({
    value: minutes,
    label: t('rootAccess.elevate.minutes', { count: minutes }),
  }))
)

const canSubmit = computed(
  () =>
    reason.value.trim().length >= 3 &&
    (stepUpFactor.value === null || stepUpValue.value !== '') &&
    !elevate.isPending.value
)

watch(open, (isOpen) => {
  if (isOpen) {
    reason.value = ''
    duration.value = 30
    stepUpFactor.value = null
    stepUpValue.value = ''
    stepUpError.value = null
  }
})

/**
 * The first request goes out without a credential. The API answers 423 saying
 * which factor it wants, and the field for it then shows in the form.
 */
const submit = () => {
  if (!canSubmit.value) return

  elevate.mutate(
    {
      reason: reason.value.trim(),
      duration: duration.value,
      credential: stepUpFactor.value
        ? { factor: stepUpFactor.value, value: stepUpValue.value }
        : undefined,
    },
    {
      onSuccess: () => (open.value = false),
      onError: (error) => {
        if (error.status === 423) {
          stepUpFactor.value = error.data?.requires_2fa ? 'totp' : 'password'
          stepUpValue.value = ''
          stepUpError.value = null
          void nextTick(() =>
            form.value?.querySelector<HTMLInputElement>('[name^="elevate-step-up"]')?.focus()
          )
        } else if (error.status === 403 && stepUpFactor.value) {
          stepUpError.value = error.message
        }
      },
    }
  )
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md">
      <DialogHeaderCombined
        :title="$t('rootAccess.elevate.title')"
        :description="$t('rootAccess.elevate.description')"
      />
      <form
        ref="form"
        class="space-y-4"
        @submit.prevent="submit"
      >
        <TextField
          v-model="reason"
          name="reason"
          :label="$t('rootAccess.elevate.reason')"
          :placeholder="$t('rootAccess.elevate.reasonPlaceholder')"
          :rows="2"
          required
        />
        <SelectField
          v-model="duration"
          name="duration"
          :label="$t('rootAccess.elevate.duration')"
          :options="durationOptions"
        />
        <InputField
          v-if="stepUpFactor === 'totp'"
          v-model="stepUpValue"
          name="elevate-step-up-code"
          autocomplete="one-time-code"
          inputmode="numeric"
          required
          :label="$t('labels.account.apiTokens.stepUpTotpLabel')"
          :description="$t('rootAccess.elevate.stepUpTotp')"
          :error="stepUpError"
        />
        <InputField
          v-else-if="stepUpFactor === 'password'"
          v-model="stepUpValue"
          name="elevate-step-up-password"
          type="password"
          autocomplete="current-password"
          required
          :label="$t('labels.account.apiTokens.stepUpPasswordLabel')"
          :description="$t('rootAccess.elevate.stepUpPassword')"
          :error="stepUpError"
        />
        <DialogFooter>
          <Button
            type="button"
            variant="outline"
            @click="open = false"
          >
            {{ $t('actions.cancel') }}
          </Button>
          <Button
            type="submit"
            variant="warning"
            :loading="elevate.isPending.value"
            :disabled="!canSubmit"
          >
            {{ $t('rootAccess.elevate.submit') }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
