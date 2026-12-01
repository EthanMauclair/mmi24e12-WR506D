<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

// « Articles 1 à 20 sur 24 · Précédent · Page 1 / 2 · Suivant » (maquettes 08 et 16)
const props = defineProps({
  page: { type: Object, required: true },
  // Clé de traduction du résumé : pagination.articles, pagination.annonces…
  resume: { type: String, default: 'pagination.elements' },
})
const emit = defineEmits(['changer'])
const { t } = useI18n()

const debut = computed(() => (props.page.total === 0 ? 0 : (props.page.page - 1) * 20 + 1))
const fin = computed(() => Math.min(props.page.page * 20, props.page.total))
</script>

<template>
  <nav v-if="props.page.pages > 1" class="pagination" :aria-label="t('pagination.libelle')">
    <p class="texte-secondaire">{{ t(props.resume, { debut, fin, total: props.page.total }) }}</p>
    <div class="pagination__boutons">
      <button type="button" class="bouton bouton--contour bouton--petit" :disabled="props.page.page <= 1" @click="emit('changer', props.page.page - 1)">
        {{ t('pagination.precedent') }}
      </button>
      <span class="texte-gras">{{ t('pagination.page', { page: props.page.page, pages: props.page.pages }) }}</span>
      <button type="button" class="bouton bouton--contour bouton--petit" :disabled="props.page.page >= props.page.pages" @click="emit('changer', props.page.page + 1)">
        {{ t('pagination.suivant') }}
      </button>
    </div>
  </nav>
</template>

<style scoped>
.pagination {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding-top: 8px;
}

.pagination__boutons {
  display: flex;
  align-items: center;
  gap: 14px;
}
</style>
