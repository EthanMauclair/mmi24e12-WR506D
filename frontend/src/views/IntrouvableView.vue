<script setup>
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'

const { t } = useI18n()
</script>

<template>
  <EtatVide icone="alerte" :titre="t('erreurs.pageIntrouvable')" :texte="t('erreurs.pageIntrouvableTexte')">
    <RouterLink :to="{ name: 'logement' }" class="bouton">{{ t('erreurs.retourAccueil') }}</RouterLink>
  </EtatVide>
</template>
