<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BadgeStatut from '@/components/BadgeStatut.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { jourCourt } from '@/utils/dates'

// Maquettes 22a (en cours, du plus ancien au plus récent) et 22b (historique, lignes supprimables)
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const onglet = ref('en-cours')
const page = ref(null)

async function charger(numero = 1) {
  page.value = null
  page.value = await api(`/prets?onglet=${onglet.value === 'historique' ? 'historique' : 'en-cours'}&page=${numero}`)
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

const emprunteur = (pret) => (pret.emprunteur ? `@${pret.emprunteur.pseudo}` : pret.emprunteurNom)

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('prets.titre')" :retour="{ name: 'profil' }" />
    <div class="page page--serree colonne">
      <div class="onglets" role="tablist">
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'en-cours'" @click="changer('en-cours')">{{ t('prets.enCours') }}</button>
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'historique'" @click="changer('historique')">{{ t('prets.historique') }}</button>
      </div>
      <p class="texte-secondaire">{{ t(onglet === 'historique' ? 'prets.historiqueAide' : 'prets.enCoursAide') }}</p>
      <p v-if="page?.enRetard && onglet === 'en-cours'" class="bandeau bandeau--alerte"><Icone nom="alerte" />{{ t('prets.retards', page.enRetard) }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 120px" /></div>
      <EtatVide v-else-if="!page.total" icone="pret" :titre="t(onglet === 'historique' ? 'prets.aucunRendu' : 'prets.aucun')" :texte="onglet === 'historique' ? null : t('prets.aucunTexte')" />
      <div v-else class="pile">
        <article v-for="pret in page.elements" :key="pret.id" class="pret carte">
          <RouterLink :to="{ name: 'article', params: { id: pret.article.id } }" class="pret__haut">
            <Miniature :photo="pret.article.photo" :famille="pret.article.famille" :graine="pret.article.id" :taille="64" />
            <span class="flexible">
              <span class="pret__titre">{{ pret.article.titre }}</span>
              <span class="texte-secondaire bloc">{{ t('prets.emprunteur', { nom: emprunteur(pret) }) }}</span>
              <span class="texte-secondaire bloc">
                <template v-if="pret.enCours">{{ t('prets.depuis', { date: jourCourt(pret.datePret) }) }}</template>
                <template v-else>{{ t('prets.du', { debut: jourCourt(pret.datePret), fin: jourCourt(pret.dateRetourReelle) }) }}</template>
              </span>
              <span v-if="pret.enCours && pret.dateRetourPrevue" class="texte-secondaire bloc">{{ t('prets.retourPrevu', { date: jourCourt(pret.dateRetourPrevue) }) }}</span>
            </span>
            <BadgeStatut v-if="pret.enRetard" type="RETARD" />
          </RouterLink>
          <p v-if="pret.note" class="pret__note">« {{ pret.note }} »</p>
          <button v-if="pret.enCours" type="button" class="bouton bouton--contour bouton--large" :disabled="enCours" @click="agir(`/prets/${pret.id}/retour`, 'POST')">
            <Icone nom="rendre" :taille="20" />{{ t('article.rendre') }}
          </button>
          <button v-else type="button" class="bouton bouton--danger-contour bouton--large" :disabled="enCours" @click="agir(`/prets/${pret.id}`, 'DELETE')">
            <Icone nom="poubelle" :taille="20" />{{ t('prets.supprimerLigne') }}
          </button>
        </article>
      </div>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.pret {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 12px;
}

.pret__haut {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  color: var(--texte);
  text-decoration: none;
}

.pret__titre {
  display: block;
  font: 600 16px/1.3 var(--police);
}

.bloc {
  display: block;
  margin-top: 2px;
}

.pret__note {
  font-style: italic;
  color: var(--texte-secondaire);
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
