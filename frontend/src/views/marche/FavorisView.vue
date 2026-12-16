<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import CarteAnnonce from '@/components/marche/CarteAnnonce.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// Annonces gardées en favori, tant qu'elles sont disponibles
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const page = ref(null)

async function charger(numero = 1) {
  page.value = await api(`/moi/favoris?page=${numero}`)
}

async function retirer(annonce) {
  await envoyer(async () => {
    await api(`/annonces/${annonce.id}/favori`, { methode: 'DELETE' })
    // La dernière annonce d'une page retirée, on revient à la page précédente
    await charger(page.value.elements.length === 1 ? Math.max(1, page.value.page - 1) : page.value.page)
  })
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('favoris.titre')" :retour="{ name: 'marche' }" />
    <div class="page page--serree colonne">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 96px" /></div>
      <EtatVide v-else-if="!page.total" icone="coeur" :titre="t('favoris.aucun')" :texte="t('favoris.aucunTexte')">
        <RouterLink :to="{ name: 'marche' }" class="bouton">{{ t('annonce.retourMarche') }}</RouterLink>
      </EtatVide>
      <div v-else class="pile">
        <CarteAnnonce v-for="annonce in page.elements" :key="annonce.id" :annonce="annonce" :detail="`${t(`etats.${annonce.etat}`)} · @${annonce.vendeur.pseudo}`">
          <button type="button" class="bouton bouton--contour" :disabled="enCours" @click="retirer(annonce)">{{ t('favoris.retirer') }}</button>
        </CarteAnnonce>
      </div>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
