<script setup lang="ts">
import ApiTokenSettings from '~/components/account/ApiTokenSettings.vue'
import PasskeyConfirmButton from '~/components/account/PasskeyConfirmButton.vue'
import PasskeySettings from '~/components/account/PasskeySettings.vue'
import SocialProfileSettings from '~/components/account/SocialProfileSettings.vue'
import BackupCodesDisplay from '~/components/BackupCodesDisplay.vue'
import Icon from '~/components/Icon.vue'
import TwoFactorSetupDialog from '~/components/TwoFactorSetupDialog.vue'
import { Alert } from '~/components/ui/alert'
import { Button } from '~/components/ui/button'
import ContentHeader from '~/components/ui/ContentHeader.vue'
import { Dialog, DialogContent, DialogFooter, DialogHeaderCombined } from '~/components/ui/dialog'
import { InputField } from '~/components/ui/form'
import { SettingsSection } from '~/components/ui/settings-section'
import { useAlertDialog } from '~/composables/useAlertDialog'

const { useChangePasswordMutation } = useUser()
const { mutate: changePassword, isPending: isChanging } = useChangePasswordMutation()
const { useTwoFactorStatusQuery, useTwoFactorDisableMutation, useRegenerateBackupCodesMutation } =
  useTwoFactor()
const { alert } = useAlertDialog()
const { t } = useI18n()

useSeoMeta({
  title: computed(() => t('labels.account.security.title')),
})

const { data: twoFactorStatus } = useTwoFactorStatusQuery()
const { mutate: disable2FA, isPending: isDisabling } = useTwoFactorDisableMutation()
const {
  mutate: regenerateBackupCodes,
  data: newBackupCodes,
  isPending: isRegenerating,
} = useRegenerateBackupCodesMutation()

const oldPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const passwordError = ref<string | null>(null)
const setupDialogOpen = ref(false)
const disablePassword = ref('')
const disableCode = ref('')
const showDisableDialog = ref(false)
const showBackupCodes = ref(false)
const showRegenerateDialog = ref(false)
const regeneratePassword = ref('')
const regenerateCode = ref('')

const handleChangePassword = async () => {
  passwordError.value = null

  if (newPassword.value !== confirmPassword.value) {
    passwordError.value = 'Passwords do not match'
    return
  }

  if (newPassword.value.length < 8) {
    passwordError.value = 'Password must be at least 8 characters'
    return
  }

  await changePassword({
    old_password: oldPassword.value,
    new_password: newPassword.value,
  })

  // Reset form on success
  oldPassword.value = ''
  newPassword.value = ''
  confirmPassword.value = ''
}

/** Without a password the session was just confirmed with a passkey. */
const handleDisable2FA = async (withPasskey = false) => {
  if (!withPasskey && (!disablePassword.value || !disableCode.value)) return

  const confirmed = await alert.confirm(
    'Are you sure you want to disable two-factor authentication? This will make your account less secure.',
    {
      title: 'Disable 2FA',
      confirmLabel: 'Disable',
      cancelLabel: 'Cancel',
      variant: 'destructive',
    }
  )

  if (confirmed) {
    disable2FA(withPasskey ? {} : { password: disablePassword.value, code: disableCode.value }, {
      onSuccess: () => {
        showDisableDialog.value = false
        disablePassword.value = ''
        disableCode.value = ''
      },
    })
  }
}

const handleRegenerateBackupCodes = () => {
  regeneratePassword.value = ''
  regenerateCode.value = ''
  showRegenerateDialog.value = true
}

const handleConfirmRegenerate = (withPasskey = false) => {
  if (!withPasskey && (!regeneratePassword.value || !regenerateCode.value)) return

  regenerateBackupCodes(
    withPasskey ? {} : { password: regeneratePassword.value, code: regenerateCode.value },
    {
      onSuccess: () => {
        showRegenerateDialog.value = false
        regeneratePassword.value = ''
        regenerateCode.value = ''
        showBackupCodes.value = true
      },
    }
  )
}
</script>

<template>
  <div class="content-grid gap-6 pb-6">
    <ContentHeader
      :header="$t('labels.account.security.title')"
    />

    <div class="divide-y divide-border pt-6">
      <SettingsSection
        :title="$t('labels.account.security.changePassword')"
        :description="$t('labels.account.security.changePasswordDescription')"
      >
        <InputField
          v-model="oldPassword"
          type="password"
          :label="$t('labels.account.security.oldPassword')"
          :placeholder="$t('labels.account.security.oldPasswordPlaceholder')"
          name="old-password"
          required
        />

        <InputField
          v-model="newPassword"
          type="password"
          :label="$t('labels.account.security.newPassword')"
          :placeholder="$t('labels.account.security.newPasswordPlaceholder')"
          name="new-password"
          required
        />

        <InputField
          v-model="confirmPassword"
          type="password"
          :label="$t('labels.account.security.confirmPassword')"
          :placeholder="$t('labels.account.security.confirmPasswordPlaceholder')"
          name="confirm-password"
          required
          :error="passwordError"
        />
        <template #footer>
          <Button
            variant="primary"
            :loading="isChanging"
            :disabled="!oldPassword || !newPassword || !confirmPassword"
            @click="handleChangePassword"
          >
            {{ $t('labels.account.security.changePasswordButton') }}
          </Button>
        </template>
      </SettingsSection>

      <PasskeySettings />

      <ApiTokenSettings />

      <SocialProfileSettings />

      <SettingsSection
        :title="$t('labels.twoFactor.title')"
        :description="$t('labels.twoFactor.description')"
      >
        <div
          v-if="twoFactorStatus?.enabled"
          class="space-y-4"
        >
          <Alert
            color="success"
            variant="modern"
            icon="lucide:shield-check"
          >
            <b>{{ $t('labels.twoFactor.enabled') }}</b>
          </Alert>

          <div class="flex flex-wrap gap-2">
            <Button
              variant="outline"
              @click="handleRegenerateBackupCodes"
            >
              <Icon name="lucide:refresh-cw" />
              {{ $t('labels.twoFactor.regenerateCodes') }}
            </Button>
            <Button
              variant="destructive"
              @click="showDisableDialog = true"
            >
              <Icon name="lucide:shield-off" />
              {{ $t('labels.twoFactor.disable') }}
            </Button>
          </div>
        </div>

        <div
          v-else
          class="space-y-4"
        >
          <Alert
            color="destructive"
            variant="modern"
            icon="lucide:shield-off"
          >
            <b>{{ $t('labels.twoFactor.disabled') }}</b>
          </Alert>

          <Button @click="setupDialogOpen = true">
            <Icon name="lucide:shield-plus" />
            {{ $t('labels.twoFactor.enable') }}
          </Button>
        </div>
      </SettingsSection>
    </div>

    <Dialog v-model:open="showDisableDialog">
      <DialogContent class="sm:max-w-md">
        <DialogHeaderCombined
          :title="$t('labels.twoFactor.disableTitle')"
          :description="$t('labels.twoFactor.disableDescription')"
        />

        <Alert
          variant="modern"
          color="destructive"
          icon="lucide:shield-off"
        >
          <p>{{ $t('labels.twoFactor.disableWarning') }}</p>
        </Alert>

        <InputField
          name="password"
          v-model="disablePassword"
          type="password"
          :label="$t('labels.twoFactor.passwordLabel')"
          :placeholder="$t('labels.twoFactor.passwordPlaceholder')"
        />

        <InputField
          name="disable-code"
          v-model="disableCode"
          autocomplete="one-time-code"
          inputmode="numeric"
          :label="$t('labels.twoFactor.codeLabel')"
          :placeholder="$t('labels.twoFactor.codePlaceholder')"
        />

        <DialogFooter>
          <PasskeyConfirmButton
            class="sm:mr-auto"
            @confirmed="handleDisable2FA(true)"
          />
          <Button
            variant="outline"
            @click="showDisableDialog = false"
          >
            {{ $t('actions.cancel') }}
          </Button>
          <Button
            variant="destructive"
            :loading="isDisabling"
            :disabled="!disablePassword || !disableCode"
            @click="handleDisable2FA()"
          >
            {{ $t('labels.twoFactor.disableConfirm') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <Dialog v-model:open="showRegenerateDialog">
      <DialogContent class="sm:max-w-md">
        <DialogHeaderCombined
          :title="$t('labels.twoFactor.backupCodes.regenerateTitle')"
          :description="$t('labels.twoFactor.backupCodes.regenerateDescription')"
        />

        <Alert
          variant="modern"
          color="warning"
          icon="lucide:alert-triangle"
        >
          <p>{{ $t('labels.twoFactor.backupCodes.regenerateWarning') }}</p>
        </Alert>

        <InputField
          name="regenerate-password"
          v-model="regeneratePassword"
          type="password"
          autocomplete="current-password"
          :label="$t('labels.twoFactor.passwordLabel')"
          :placeholder="$t('labels.twoFactor.passwordPlaceholder')"
        />

        <InputField
          name="regenerate-code"
          v-model="regenerateCode"
          autocomplete="one-time-code"
          inputmode="numeric"
          :label="$t('labels.twoFactor.codeLabel')"
          :placeholder="$t('labels.twoFactor.codePlaceholder')"
        />

        <DialogFooter>
          <PasskeyConfirmButton
            class="sm:mr-auto"
            @confirmed="handleConfirmRegenerate(true)"
          />
          <Button
            variant="outline"
            @click="showRegenerateDialog = false"
          >
            {{ $t('actions.cancel') }}
          </Button>
          <Button
            variant="primary"
            :loading="isRegenerating"
            :disabled="!regeneratePassword || !regenerateCode"
            @click="handleConfirmRegenerate()"
          >
            {{ $t('labels.twoFactor.backupCodes.regenerateConfirm') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <Dialog v-model:open="showBackupCodes">
      <DialogContent class="sm:max-w-md">
        <DialogHeaderCombined
          :title="$t('labels.twoFactor.backupCodes.title')"
          :description="$t('labels.twoFactor.backupCodes.description')"
        />
        <div
          v-if="newBackupCodes?.backup_codes"
          class="space-y-4"
        >
          <BackupCodesDisplay :codes="newBackupCodes.backup_codes" />
        </div>
        <DialogFooter>
          <Button
            variant="primary"
            @click="showBackupCodes = false"
          >
            {{ $t('actions.close') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <TwoFactorSetupDialog v-model:open="setupDialogOpen" />
  </div>
</template>
