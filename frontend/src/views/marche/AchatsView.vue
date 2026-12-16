<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import CarteAnnonce from '@/components/marche/CarteAnnonce.vue'
import Etoiles from '@/components/marche/Etoiles.vue'
import Evaluer from '@/components/marche/Evaluer.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { formatDate } from '@/utils/dates'

// Maquette 20 : mes réservations en cours, puis mes achats, que l'on peut évaluer
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const page = ref(null)
const aEvaluer = ref(null)

async function charger(numero = 1) {
  page.value = await api(`/moi/achats?page=${numero}`)
}

async function annuler(annonce) {
  await envoyer(async () => {
    await api(`/annonces/${annonce.id}/reservation`, { methode: 'DELETE' })
    await charger(page.value.page)
  })
}

async function evaluee() {
  aEvaluer.value = null
  await charger(page.value.page)
}

const date = (iso) => formatDate(new Date(iso), { day: 'numeric', month: 'short' })
const detail = (annonce) =>
  t(annonce.statut === 'VENDUE' ? 'achats.achete' : 'achats.reserve', { pseudo: annonce.vendeur.pseudo, date: date(annonce.statut === 'VENDUE' ? annonce.vendueAt : annonce.reserveeAt) })

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('marche.mesAchats')" :retour="{ name: 'marche' }" />
    <div class="page page--serree colonne">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 96px" /></div>
      <EtatVide v-else-if="!page.total" icone="marche" :titre="t('achats.aucun')" :texte="t('achats.aucunTexte')" />
      <div v-else class="pile">
        <CarteAnnonce v-for="annonce in page.elements" :key="annonce.id" :annonce="annonce" :badge="annonce.statut === 'VENDUE' ? 'ACHETE' : 'RESERVEE'" :detail="detail(annonce)">
          <button v-if="annonce.statut === 'RESERVEE'" type="button" class="bouton bouton--contour" :disabled="enCours" @click="annuler(annonce)">{{ t('ventes.annulerReservation') }}</button>
          <button v-else-if="annonce.peutEvaluer" type="button" class="bouton bouton--contour" @click="aEvaluer = annonce"><Icone nom="etoile" :taille="20" />{{ t('evaluations.evaluer') }}</button>
          <p v-else-if="annonce.evaluation" class="ligne texte-petit">{{ t('evaluations.maNote') }} <Etoiles :note="annonce.evaluation.note" /></p>
        </CarteAnnonce>
      </div>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
    <Evaluer v-if="aEvaluer" ouverte :annonce="aEvaluer" @fermer="aEvaluer = null" @evaluee="evaluee" />
  </div>
</template>

<style scoped>
@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
