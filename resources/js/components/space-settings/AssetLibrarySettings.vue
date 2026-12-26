<script setup lang="ts">
import { deepClone } from '@vue/devtools-shared'
import { toast } from 'vue-sonner'

import AssetAiClassifyDialog from '~/components/assets/AssetAiClassifyDialog.vue'
import Icon from '~/components/Icon.vue'
import { Button } from '~/components/ui/button'
import { ComboboxField, FormField, Label } from '~/components/ui/form'
import { SettingsSection } from '~/components/ui/settings-section'
import SettingsTable, {
  type ColumnDefinition,
  type TableItem,
} from '~/components/ui/settings-table.vue'
import { Switch } from '~/components/ui/switch'
import { TooltipIcon } from '~/components/ui/tooltip'
import { useAiSettings } from '~/composables/useAiModels'

const { useUpdateSpaceMutation } = useSpaces()
const { mutateAsync: updateSpace } = useUpdateSpaceMutation()
const { $t } = useI18n()
const { useAccessControl } = useAuthorization()

const props = defineProps<{ space: SpaceResource }>()
const { settingsMutation: aiSettingsMutation } = useAiSettings(computed(() => props.space.id))
const access = useAccessControl(computed(() => ({ space_id: props.space.id })))
const canUpdateSpace = computed(() => access.hasAbility('space.update'))
const canManageAi = computed(() => access.hasAbility('ai.manage'))
const canManageAssets = computed(() => access.hasAbility('assets.manage'))
const assetFields = ref(deepClone(props.space.settings.asset_fields ?? []))

const aiEnabled = computed(() => props.space.settings.ai?.enabled !== false)
const classification = props.space.settings.ai?.asset_classification
const autoOnUpload = ref(classification?.auto_on_upload ?? false)
const suggestTags = ref(classification?.suggest_tags ?? false)
const allowedFields = ref<string[]>(
  (classification?.allowed_fields ?? ['title', 'alt', 'description']).filter((key) =>
    assetFields.value.some((field) => field.key === key)
  )
)
const classifyAllOpen = ref(false)

const allowedFieldOptions = computed(() =>
  assetFields.value.map((field) => ({ value: field.key, label: field.label || field.key }))
)
const newItemTemplate = {
  key: '',
  label: '',
  required: false,
}

const defaultFields = ['alt', 'description']

const rightsLicensingFields = [
  { key: 'copyright_holder', label: $t('labels.settings.assetLibrary.rights.copyrightHolder'), required: false },
  { key: 'license_type', label: $t('labels.settings.assetLibrary.rights.licenseType'), required: false },
  { key: 'license_notes', label: $t('labels.settings.assetLibrary.rights.licenseNotes'), required: false },
  { key: 'usage_restrictions', label: $t('labels.settings.assetLibrary.rights.usageRestrictions'), required: false },
]

const hasAllRightsLicensingFields = computed(() =>
  rightsLicensingFields.every((field) =>
    assetFields.value.some((existing: { key: string }) => existing.key === field.key)
  )
)

const addRightsLicensingGroup = () => {
  rightsLicensingFields.forEach((field) => addField(field))
}

const columns: ColumnDefinition[] = [
  {
    key: 'key',
    label: $t('labels.settings.assetLibrary.key'),
    type: 'text',
    placeholder: $t('labels.settings.assetLibrary.fieldKeyPlaceholder'),
    required: true,
    readonly: true,
  },
  {
    key: 'label',
    label: $t('labels.settings.assetLibrary.label'),
    type: 'text',
    placeholder: $t('labels.settings.assetLibrary.fieldLabelPlaceholder'),
    required: true,
  },
  {
    key: 'required',
    label: $t('labels.settings.assetLibrary.required'),
    width: 'w-16',
    type: 'switch',
  },
]

const removeField = (index: number) => {
  const item = assetFields.value[index] as TableItem
  if (!defaultFields.includes(item.key as string)) {
    assetFields.value.splice(index, 1)
  }
}

const addField = (newField: { key: string; label: string; required: boolean }) => {
  if (assetFields.value.find((field) => field.key === newField.key)) {
    return
  }
  assetFields.value.push(newField)
}

// Classification runs paid AI calls, so it is saved through the AI settings
// endpoint (`ai.manage`); the space update keeps whatever value is stored.
// Sequential, so the space update cannot write back a stale section.
const saveSettings = async () => {
  try {
    await updateSpace({
      id: props.space.id,
      payload: {
        settings: {
          ...props.space.settings,
          asset_fields: assetFields.value,
        },
      },
    })
  } catch {
    return
  }

  if (!canManageAi.value) return

  aiSettingsMutation.mutate(
    {
      asset_classification: {
        auto_on_upload: autoOnUpload.value,
        suggest_tags: suggestTags.value,
        allowed_fields: allowedFields.value,
      },
    },
    {
      onError: (error) =>
        toast.error($t('composables.spaces.updateError', { error: error.message }) as string),
    }
  )
}
</script>

<template>
  <SettingsSection
    wide
    :title="$t('labels.settings.assetLibrary.title')"
    :description="$t('labels.settings.assetLibrary.description')"
  >
    <FormField
      name="metadata-fields"
      :label="$t('labels.settings.assetLibrary.metadataFields')"
      :description="$t('labels.settings.assetLibrary.requiredHint')"
    >
      <div class="flex justify-end">
        <Button
          v-if="canUpdateSpace && !hasAllRightsLicensingFields"
          variant="outline"
          size="sm"
          @click="addRightsLicensingGroup"
          >{{ $t('labels.settings.assetLibrary.rights.addGroup') }}
        </Button>
      </div>
      <SettingsTable
        v-model:items="assetFields"
        :columns="columns"
        :new-item-template="newItemTemplate"
        :allow-sort="true"
        :empty-message="$t('labels.settings.assetLibrary.noMetadataFields')"
        :remove-button-label="$t('actions.remove')"
        @add="addField"
        @remove="removeField"
      />
    </FormField>

    <div
      v-if="aiEnabled"
      class="space-y-4 border-t border-border pt-6"
    >
      <div class="space-y-1">
        <h4 class="text-sm font-semibold text-primary">{{ $t('labels.settings.assetLibrary.ai.title') }}</h4>
        <p class="text-sm text-muted">{{ $t('labels.settings.assetLibrary.ai.description') }}</p>
      </div>

      <div class="flex items-center gap-2">
        <Switch
          id="ai-auto-on-upload"
          v-model="autoOnUpload"
          :disabled="!canUpdateSpace || !canManageAi"
        />
        <Label
          for="ai-auto-on-upload"
          class="text-sm font-medium"
          :label="$t('labels.settings.assetLibrary.ai.autoOnUpload')"
        />
        <TooltipIcon>
          <span class="block max-w-xs whitespace-pre-line">
            {{ $t('labels.settings.assetLibrary.ai.autoOnUploadHint') }}
          </span>
        </TooltipIcon>
      </div>

      <div class="flex items-center gap-2">
        <Switch
          id="ai-suggest-tags"
          v-model="suggestTags"
          :disabled="!canUpdateSpace || !canManageAi"
        />
        <Label
          for="ai-suggest-tags"
          class="text-sm font-medium"
          :label="$t('labels.settings.assetLibrary.ai.suggestTags')"
        />
        <TooltipIcon>
          <span class="block max-w-xs whitespace-pre-line">
            {{ $t('labels.settings.assetLibrary.ai.suggestTagsHint') }}
          </span>
        </TooltipIcon>
      </div>

      <ComboboxField
        v-model="allowedFields"
        name="ai_allowed_fields"
        :label="$t('labels.settings.assetLibrary.ai.allowedFields')"
        :description="$t('labels.settings.assetLibrary.ai.allowedFieldsHint')"
        :options="allowedFieldOptions"
        :disabled="!canUpdateSpace || !canManageAi"
        multiple
      />

      <div
        v-if="canManageAssets"
        class="space-y-2"
      >
        <Button
          variant="ai"
          size="sm"
          @click="classifyAllOpen = true"
        >
          <Icon name="ai:bot-star" />
          {{ $t('labels.settings.assetLibrary.ai.classifyExisting') }}
        </Button>
        <p class="text-sm text-muted">
          {{ $t('labels.settings.assetLibrary.ai.requiresVision') }}
        </p>
      </div>

      <AssetAiClassifyDialog
        v-model:open="classifyAllOpen"
        :space-id="space.id"
        scope="all"
      />
    </div>
    <template #footer>
      <Button
        v-if="canUpdateSpace"
        variant="primary"
        @click="saveSettings"
        >{{ $t('actions.saveChanges') }}
      </Button>
    </template>
  </SettingsSection>
</template>
