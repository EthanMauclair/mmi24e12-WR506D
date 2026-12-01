<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'

// Maquette 30a : tableau de bord global
const { t, n } = useI18n()
const tableau = ref(null)
const TUILES = [
  { cle: 'comptes', icone: 'membres' },
  { cle: 'articles', icone: 'vetement' },
  { cle: 'ventes', icone: 'etiquette' },
  { cle: 'looks', icone: 'cintre' },
]

onMounted(async () => {
  tableau.value = await api('/admin/tableau-de-bord')
})
</script>

<template>
  <div>
    <EnTete :titre="t('admin.accueil.titre')" />
    <div v-if="tableau" class="page">
      <div class="tuiles">
        <div v-for="tuile in TUILES" :key="tuile.cle" class="tuile">
          <p class="tuile__libelle"><Icone :nom="tuile.icone" :taille="18" />{{ t(`admin.accueil.${tuile.cle}`) }}</p>
          <p class="tuile__valeur">{{ n(tableau[tuile.cle].total) }}</p>
          <p class="texte-petit">{{ t('admin.accueil.semaine', { n: n(tableau[tuile.cle].semaine) }) }}</p>
        </div>
      </div>
      <RouterLink v-if="tableau.signalementsOuverts" :to="{ name: 'adminSignalements' }" class="bandeau bandeau--alerte">
        <Icone nom="drapeau" />{{ t('admin.accueil.signalements', tableau.signalementsOuverts) }}
      </RouterLink>
      <div class="actions actions--ligne">
        <RouterLink :to="{ name: 'adminComptes' }" class="bouton"><Icone nom="membres" :taille="20" />{{ t('admin.accueil.gererComptes') }}</RouterLink>
        <RouterLink :to="{ name: 'adminJournal' }" class="bouton bouton--contour"><Icone nom="journal" :taille="20" />{{ t('admin.accueil.voirJournal') }}</RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.tuiles {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

@media (min-width: 1024px) {
  .tuiles {
    grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
    gap: 16px;
  }
}
</style>
