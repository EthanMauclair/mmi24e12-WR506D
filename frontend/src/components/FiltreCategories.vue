<script setup>
import { useI18n } from 'vue-i18n'

// Puces « Tous, Robe, Pull… » : filtre d'une liste d'articles par catégorie
const props = defineProps({
  categories: { type: Array, required: true },
  modelValue: { type: Number, default: null },
})
const emit = defineEmits(['update:modelValue'])
const { t } = useI18n()
</script>

<template>
  <div v-if="props.categories.length > 1" class="puces" role="group" :aria-label="t('filtre.libelle')">
    <button type="button" class="puce" :aria-pressed="props.modelValue === null" @click="emit('update:modelValue', null)">
      {{ t('filtre.tous') }}
    </button>
    <button
      v-for="categorie in props.categories"
      :key="categorie.id"
      type="button"
      class="puce"
      :aria-pressed="props.modelValue === categorie.id"
      @click="emit('update:modelValue', categorie.id)"
    >
      {{ categorie.nom }}
    </button>
  </div>
</template>
