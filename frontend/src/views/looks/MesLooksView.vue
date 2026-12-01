<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { formatDate } from '@/utils/dates'

// Maquettes 24a (brouillons), 24b (publiés), 24c (repassé en brouillon, avec son motif)
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const onglet = ref('brouillons')
const page = ref(null)

async function charger(numero = 1) {
  page.value = null
  page.value = await api(`/moi/looks?onglet=${onglet.value}&page=${numero}`)
}

function changer(nouvel) {
  onglet.value = nouvel
  charger()
}

async function basculer(look) {
  await envoyer(async () => {
    await api(`/looks/${look.id}`, { methode: 'PATCH', corps: { statut: look.statut === 'PUBLIE' ? 'BROUILLON' : 'PUBLIE' } })
    await charger(page.value.page)
  })
}

const date = (iso) => formatDate(new Date(iso), { day: 'numeric', month: 'short' })

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('mesLooks.titre')" :retour="{ name: 'profil' }">
      <template #actions>
        <RouterLink :to="{ name: 'generateur' }" class="bouton bouton--contour bouton--petit"><Icone nom="plus" :taille="18" />{{ t('mesLooks.nouveau') }}</RouterLink>
      </template>
    </EnTete>
    <div class="page page--serree colonne">
      <div class="onglets" role="tablist">
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'brouillons'" @click="changer('brouillons')">{{ t('mesLooks.brouillons') }}</button>
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'publies'" @click="changer('publies')">{{ t('mesLooks.publies') }}</button>
      </div>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 150px" /></div>
      <EtatVide v-else-if="!page.total" icone="cintre" :titre="t(onglet === 'brouillons' ? 'mesLooks.aucunBrouillon' : 'mesLooks.aucunPublie')">
        <RouterLink :to="{ name: 'generateur' }" class="bouton">{{ t('generateur.generer') }}</RouterLink>
      </EtatVide>
      <div v-else class="pile">
        <article v-for="look in page.elements" :key="look.id" class="look carte">
          <p v-if="look.motifBrouillon" class="bandeau bandeau--alerte"><Icone nom="info" />{{ t('mesLooks.repasse', { motif: look.motifBrouillon }) }}</p>
          <RouterLink :to="{ name: 'look', params: { id: look.id } }" class="look__haut">
            <span class="look__pieces">
              <Miniature v-for="article in look.articles.slice(0, 4)" :key="article.id" :photo="article.photo" :famille="article.famille" :graine="article.id" :arrondi="6" />
            </span>
            <span class="flexible">
              <span class="look__titre">{{ look.titre }}</span>
              <span class="texte-petit">
                {{ t('mesLooks.pieces', look.nbArticles) }} ·
                {{ look.statut === 'PUBLIE' ? t('mesLooks.publieLe', { date: date(look.publieAt) }) : t('mesLooks.creeLe', { date: date(look.createdAt) }) }}
              </span>
            </span>
          </RouterLink>
          <button type="button" class="bouton bouton--large" :class="{ 'bouton--contour': look.statut === 'PUBLIE' }" :disabled="enCours || (look.statut !== 'PUBLIE' && !look.nbArticles)" @click="basculer(look)">
            <Icone :nom="look.statut === 'PUBLIE' ? 'oeilBarre' : 'publier'" :taille="20" />{{ t(look.statut === 'PUBLIE' ? 'mesLooks.depublier' : 'mesLooks.publier') }}
          </button>
        </article>
      </div>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.look {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px;
}

.look__haut {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--texte);
  text-decoration: none;
}

.look__pieces {
  flex: none;
  width: 88px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 4px;
}

.look__titre {
  display: block;
  font: 600 16px/1.3 var(--police);
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
