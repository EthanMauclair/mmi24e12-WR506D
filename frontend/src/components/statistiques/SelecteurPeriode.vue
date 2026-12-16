<script setup>
import { useI18n } from 'vue-i18n'
import { DUREES } from '@/composables/statistiques'

// 7, 30 ou 90 jours : règle tous les chiffres placés en dessous
const jours = defineModel({ type: Number, required: true })
const { t } = useI18n()
</script>

<template>
  <div class="periode">
    <div class="segments" role="group" :aria-label="t('statistiques.periode')">
      <button v-for="duree in DUREES" :key="duree" type="button" class="segment" :aria-pressed="jours === duree" @click="jours = duree">
        {{ t('statistiques.jours', { n: duree }) }}
      </button>
    </div>
    <p class="texte-petit">{{ t('statistiques.comparaison', { n: jours }) }}</p>
  </div>
</template>

<style scoped>
.periode {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

@media (min-width: 1024px) {
  .segments {
    width: 360px;
  }
}
</style>
