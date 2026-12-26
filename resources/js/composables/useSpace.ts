import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import type { MaybeRefOrGetter } from 'vue'
import { toast } from 'vue-sonner'

import { api } from '~/api'
import type { SpaceQueryParams } from '~/api/resources/spaces'

import { queryKeys } from './useQueryClient'

export function useSpaces() {
  const { t } = useI18n()
  const { isAuthenticated } = useAuth()
  const queryClient = useQueryClient()

  const useSpacesQuery = (
    params: MaybeRefOrGetter<SpaceQueryParams>,
    enabled: MaybeRefOrGetter<boolean> = true
  ) => {
    return useQuery({
      queryKey: queryKeys.spaces.list(params),
      queryFn: async () => {
        const response = await api.spaces.index({
          sort: '+name',
          ...toValue(params),
        })
        return response.data
      },
      enabled: computed(() => !!toValue(isAuthenticated) && toValue(enabled)),
      placeholderData: keepPreviousData,
    })
  }

  const fetchSpace = async (id: string) => {
    const response = await api.spaces.get(id)
    return response.data
  }

  const useSpaceQuery = (id: MaybeRefOrGetter<string | null | undefined>) => {
    return useQuery({
      queryKey: computed(() => queryKeys.spaces.detail(toValue(id) || '')),
      queryFn: async () => {
        const resolvedId = toValue(id)

        if (!resolvedId) {
          throw new Error('Space ID is required')
        }

        return fetchSpace(resolvedId)
      },
      enabled: computed(() => !!toValue(isAuthenticated) && !!toValue(id)),
    })
  }

  /** Warms the cache entry useSpaceQuery reads. Never throws. */
  const prefetchSpace = (id: string) =>
    queryClient.prefetchQuery({
      queryKey: queryKeys.spaces.detail(id),
      queryFn: () => fetchSpace(id),
    })

  const useCreateSpaceMutation = () => {
    return useMutation({
      mutationFn: async (payload: CreateSpacePayload) => {
        // Return the full response so callers can access top-level fields like checkout_url
        return api.spaces.create(payload) as Promise<
          ApiResponse<SpaceResource> & { checkout_url?: string | null }
        >
      },
      onSuccess: (response) => {
        queryClient.invalidateQueries({ queryKey: queryKeys.spaces.lists() })
        toast.success(t('composables.spaces.createSuccess', { name: response.data.name }) as string)
      },
      onError: (error: Error) => {
        toast.error(
          t('composables.spaces.createError', {
            error: error.message || 'Unknown error',
          }) as string
        )
      },
    })
  }

  const useUpdateSpaceMutation = () => {
    return useMutation({
      mutationFn: async ({ id, payload }: { id: string; payload: UpdateSpacePayload }) => {
        const response = await api.spaces.update(id, payload)
        return response.data
      },
      onSuccess: (data, { payload }) => {
        const previousDefaultLanguage = queryClient.getQueryData<SpaceResource>(
          queryKeys.spaces.detail(data.id)
        )?.settings?.default_language
        const nextDefaultLanguage = data.settings?.default_language

        queryClient.invalidateQueries({ queryKey: queryKeys.spaces.lists() })
        queryClient.invalidateQueries({ queryKey: queryKeys.spaces.detail(data.id) })

        // The content menu picks one row per family from the space's default
        // language, so changing it makes the cached tree stale until refetched.
        if (payload.settings && previousDefaultLanguage !== nextDefaultLanguage) {
          queryClient.invalidateQueries({ queryKey: queryKeys.contentMenu(data.id).all() })
        }

        toast.success(t('composables.spaces.updateSuccess', { name: data.name }) as string)
      },
      onError: (error: Error) => {
        toast.error(
          t('composables.spaces.updateError', {
            error: error.message || 'Unknown error',
          }) as string
        )
      },
    })
  }

  const useDeleteSpaceMutation = () => {
    return useMutation({
      mutationFn: async (id: string) => {
        await api.spaces.delete(id)
        return id
      },
      onSuccess: (id) => {
        queryClient.invalidateQueries({ queryKey: queryKeys.spaces.lists() })
        queryClient.removeQueries({ queryKey: queryKeys.spaces.detail(id) })
        toast.success(t('composables.spaces.deleteSuccess') as string)
      },
      onError: (error: Error) => {
        toast.error(
          t('composables.spaces.deleteError', {
            error: error.message || 'Unknown error',
          }) as string
        )
      },
    })
  }

  const useArchiveSpaceMutation = () => {
    return useMutation({
      mutationFn: async (id: string) => {
        await api.spaces.archive(id)
        return id
      },
      onSuccess: (id) => {
        queryClient.invalidateQueries({ queryKey: queryKeys.spaces.lists() })
        queryClient.removeQueries({ queryKey: queryKeys.spaces.detail(id) })
        toast.success(t('composables.spaces.archiveSuccess') as string)
      },
      onError: (error: Error) => {
        toast.error(
          t('composables.spaces.archiveError', {
            error: error.message || 'Unknown error',
          }) as string
        )
      },
    })
  }

  return {
    // Queries
    useSpacesQuery: useSpacesQuery,
    useSpaceQuery: useSpaceQuery,
    prefetchSpace,
    useCurrentSpaceQuery() {
      const route = useRoute()
      const spaceId = computed(() => (route.params?.space as string) || null)

      return useSpaceQuery(spaceId)
    },

    // Mutations
    useCreateSpaceMutation,
    useUpdateSpaceMutation,
    useArchiveSpaceMutation,
    useDeleteSpaceMutation,
  }
}
