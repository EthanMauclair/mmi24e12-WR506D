<script setup>
import { useI18n } from 'vue-i18n'
import EnTete from '@/components/cadre/EnTete.vue'

// Conditions d'utilisation : règles du site, dont la consultation des conversations en cas de signalement
const { t, tm, rt } = useI18n()
</script>

<template>
  <div class="conditions">
    <EnTete :titre="t('conditions.titre')" retour />
    <div class="page">
      <section v-for="(section, index) in tm('conditions.sections')" :key="index" class="pile pile--petite">
        <h2 class="titre-section">{{ rt(section.titre) }}</h2>
        <p class="texte">{{ rt(section.texte) }}</p>
      </section>
    </div>
  </div>
</template>

<style scoped>
.conditions {
  max-width: 760px;
  margin: 0 auto;
}

.texte {
  line-height: 1.6;
}

@media (min-width: 1024px) {
  .conditions {
    padding: 40px 24px;
  }
}
</style>
