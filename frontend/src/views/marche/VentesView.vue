<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import CarteAnnonce from '@/components/marche/CarteAnnonce.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { formatDate } from '@/utils/dates'

// Maquettes 19a (annonces en cours) et 19b (historique des ventes)
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const onglet = ref('annonces')
const page = ref(null)

async function charger(numero = 1) {
  page.value = null
  page.value = await api(`/moi/ventes?onglet=${onglet.value}&page=${numero}`)
}

function changer(nouvel) {
  onglet.value = nouvel
  charger()
}

async function agir(chemin, methode) {
  await envoyer(async () => {
    await api(chemin, { methode })
    await charger(page.value.page)
  })
}

const date = (iso) => formatDate(new Date(iso), { day: 'numeric', month: 'short', year: 'numeric' })

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('marche.mesVentes')" :retour="{ name: 'marche' }" />
    <div class="page page--serree colonne">
      <div class="onglets" role="tablist">
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'annonces'" @click="changer('annonces')">{{ t('ventes.annonces') }}</button>
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'historique'" @click="changer('historique')">{{ t('ventes.historique') }}</button>
      </div>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 96px" /></div>
      <EtatVide v-else-if="!page.total" icone="etiquette" :titre="t(onglet === 'annonces' ? 'ventes.aucuneAnnonce' : 'ventes.aucuneVente')" :texte="onglet === 'annonces' ? t('ventes.aucuneAnnonceTexte') : null" />
      <div v-else class="pile">
        <template v-if="onglet === 'annonces'">
          <CarteAnnonce
            v-for="annonce in page.elements"
            :key="annonce.id"
            :annonce="annonce"
            :detail="annonce.statut === 'RESERVEE' ? t('ventes.reservePar', { pseudo: annonce.acheteur?.pseudo, date: date(annonce.reserveeAt) }) : null"
          >
            <template v-if="annonce.statut === 'RESERVEE'">
              <button type="button" class="bouton" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/vente`, 'POST')"><Icone nom="coche" :taille="20" />{{ t('ventes.marquerVendu') }}</button>
              <button type="button" class="bouton bouton--contour" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/reservation`, 'DELETE')">{{ t('ventes.annulerReservation') }}</button>
            </template>
          </CarteAnnonce>
        </template>
        <template v-else>
          <CarteAnnonce
            v-for="annonce in page.elements"
            :key="annonce.id"
            :annonce="annonce"
            badge="VENDU"
            :detail="t('ventes.venduA', { pseudo: annonce.acheteur?.pseudo ?? '—', date: date(annonce.vendueAt) })"
          />
        </template>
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
