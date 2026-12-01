<script setup>
import { useI18n } from 'vue-i18n'
import { LANGUES, changerLangue } from '@/i18n'

// FR · EN · PT : langue de l'interface avant la connexion (ensuite, Paramètres › Langue)
const { t, locale } = useI18n()
</script>

<template>
  <div class="langues" role="group" :aria-label="t('parametres.langue')">
    <button
      v-for="langue in LANGUES"
      :key="langue.code"
      type="button"
      class="langues__bouton"
      :lang="langue.code"
      :aria-pressed="locale === langue.code"
      :aria-label="langue.libelle"
      @click="changerLangue(langue.code)"
    >
      {{ langue.abrege }}
    </button>
  </div>
</template>

<style scoped>
.langues {
  display: flex;
  gap: 2px;
  padding: 3px;
  border-radius: 12px;
  background: var(--neutre-fond);
}

.langues__bouton {
  min-width: 44px;
  min-height: 38px;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: var(--texte-secondaire);
  font: 700 13px/1 var(--police);
  cursor: pointer;
}

.langues__bouton[aria-pressed='true'] {
  background: var(--surface);
  color: var(--primaire);
  box-shadow: 0 1px 3px rgba(31, 27, 29, 0.12);
}
</style>
