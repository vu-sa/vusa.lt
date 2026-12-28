<template>
  <div>
    <p class="mb-4 text-sm text-muted-foreground">
      {{ $t('navigation.builder.footer_description') }}
    </p>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
      <div v-for="column in columns" :key="column.id" class="u-panel">
        <div class="flex items-center gap-2 border-b p-3">
          <span
            class="min-w-0 flex-1 truncate text-sm font-semibold"
            :class="[!column.is_active && 'text-muted-foreground']"
          >
            {{ column.name || `#${column.id}` }}
          </span>
          <Badge v-if="!column.url || column.url === '#'" variant="secondary">
            {{ $t('navigation.builder.footer_column_text_only') }}
          </Badge>
          <Badge v-if="!column.is_active" variant="secondary">
            {{ $t('navigation.builder.inactive') }}
          </Badge>

          <div class="ml-auto flex items-center gap-1">
            <Button
              :as="Link"
              size="icon-xs"
              variant="ghost"
              :href="route('navigation.edit', { navigation: column.id })"
              :aria-label="`${$t('common.edit')}: ${column.name || `#${column.id}`}`"
            >
              <Pencil class="size-3.5" aria-hidden="true" />
            </Button>
            <AlertDialog>
              <AlertDialogTrigger as-child>
                <Button
                  size="icon-xs"
                  variant="ghost"
                  class="text-destructive hover:text-destructive"
                  :aria-label="`${$t('common.delete')}: ${column.name || `#${column.id}`}`"
                >
                  <Trash2 class="size-3.5" />
                </Button>
              </AlertDialogTrigger>
              <AlertDialogContent>
                <AlertDialogHeader>
                  <AlertDialogTitle destructive>
                    {{ $t('navigation.builder.delete_confirm_title') }}
                  </AlertDialogTitle>
                  <AlertDialogDescription>{{
                    $t('navigation.builder.delete_confirm_description')
                  }}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                  <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
                  <AlertDialogAction variant="destructive" @click="$emit('delete-column', column)">
                    {{ $t('common.delete') }}
                  </AlertDialogAction>
                </AlertDialogFooter>
              </AlertDialogContent>
            </AlertDialog>
          </div>
        </div>

        <div
          class="flex flex-col gap-1.5 p-2"
          :class="[!column.is_active && 'text-muted-foreground']"
        >
          <NavigationLinkCard
            v-for="link in column.links"
            :key="link.id"
            :link
            @toggle-active="(val) => $emit('toggle-link-active', link, val)"
            @delete="$emit('delete-link', link)"
          />
          <p v-if="column.links.length === 0" class="p-2 text-center text-xs text-muted-foreground">
            {{ $t('navigation.builder.empty_column') }}
          </p>
        </div>

        <div class="border-t p-2">
          <Button
            :as="Link"
            variant="ghost"
            size="sm"
            class="gap-1.5"
            :href="route('navigation.create', { parent_id: column.id, lang })"
          >
            <Plus class="size-3.5" />
            {{ $t('navigation.builder.add_link') }}
          </Button>
        </div>
      </div>

      <Button
        v-if="columns.length < maxColumns"
        :as="Link"
        variant="outline"
        class="min-h-24 gap-1.5 border-dashed"
        :href="route('navigation.create', { parent_id: 0, lang, location: 'footer' })"
      >
        <Plus class="size-4" />
        {{ $t('navigation.builder.add_footer_column') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/Components/ui/alert-dialog';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';

import NavigationLinkCard from './NavigationLinkCard.vue';
import type { AdminFooterColumn, AdminNavigationLink } from './types';

defineProps<{
  columns: AdminFooterColumn[];
  lang: 'lt' | 'en';
  maxColumns: number;
}>();

defineEmits<{
  (event: 'toggle-link-active', link: AdminNavigationLink, value: boolean): void;
  (event: 'delete-link', link: AdminNavigationLink): void;
  (event: 'delete-column', column: AdminFooterColumn): void;
}>();
</script>
