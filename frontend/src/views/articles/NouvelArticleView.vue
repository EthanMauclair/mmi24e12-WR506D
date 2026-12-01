<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import ChampsArticle from '@/components/articles/ChampsArticle.vue'
import ChoixEmplacement from '@/components/articles/ChoixEmplacement.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useReferentielsStore } from '@/stores/referentiels'
import { reprendreFiche } from '@/utils/ficheCodeBarres'

/**
 * Maquettes 10a (analyse en cours), 10b (remplie), 10c (échec), 10d (saisie à la main).
 * Le scan photo se suit par son numéro de tâche ; l'IA ne remplit que les champs encore vides.
 */
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const referentiels = useReferentielsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const scanId = typeof route.query.scan === 'string' ? route.query.scan : null
const fiche = route.query.code ? reprendreFiche() : null
const tache = ref(null)
const suggeres = ref([])
let minuterie = null

const formulaire = ref({ categorieId: null, titre: '', details: {}, note: '', estPrive: false })
const emplacement = ref({ pieceId: null, stockageId: null })

const photo = computed(() => tache.value?.photo ?? fiche?.couverture ?? null)
const etat = computed(() => {
  if (scanId) {
    return tache.value?.statut ?? 'EN_COURS'
  }
  return fiche ? 'CODE' : 'MANUEL'
})
const messageEchec = computed(() => {
  const raison = tache.value?.raison
  return t(raison === 'INDISPONIBLE' ? 'nouvelArticle.iaIndisponible' : raison === 'LIMITE' ? 'nouvelArticle.iaLimite' : 'nouvelArticle.echec')
})

// Propositions de l'IA : seulement dans les champs que la personne n'a pas encore remplis
function appliquer(proposition) {
  const remplis = []
  if (proposition.categorie && !formulaire.value.categorieId) {
    formulaire.value.categorieId = proposition.categorie.id
    remplis.push('categorieId')
  }
  if (proposition.titre && !formulaire.value.titre) {
    formulaire.value.titre = proposition.titre
    remplis.push('titre')
  }
  for (const [champ, valeur] of Object.entries(proposition.details ?? {})) {
    if (valeur && !formulaire.value.details[champ]) {
      formulaire.value.details[champ] = valeur
      remplis.push(champ)
    }
  }
  suggeres.value = remplis
}

async function suivre() {
  try {
    tache.value = await api(`/scans/${scanId}`)
  } catch {
    tache.value = { statut: 'ECHEC', raison: 'SANS_REPONSE', photo: null }
  }
  if (tache.value.statut === 'EN_COURS') {
    minuterie = setTimeout(suivre, 2000)
  } else if (tache.value.statut === 'TERMINE' && tache.value.proposition) {
    appliquer(tache.value.proposition)
  }
}

async function valider() {
  await envoyer(async () => {
    const corps = {
      categorieId: formulaire.value.categorieId,
      titre: formulaire.value.titre.trim(),
      details: { ...formulaire.value.details },
      note: formulaire.value.note.trim() || null,
      estPrive: formulaire.value.estPrive,
      pieceId: emplacement.value.pieceId,
      stockageId: emplacement.value.stockageId,
    }
    if (scanId) {
      corps.scanId = scanId
    } else if (fiche) {
      corps.modeAjout = 'SCAN_CODE_BARRES'
      if (fiche.couverture?.startsWith('https://')) {
        corps.couverture = fiche.couverture
      }
    } else if (route.query.mode === 'code') {
      corps.modeAjout = 'SCAN_CODE_BARRES'
    }
    const article = await api('/articles', { methode: 'POST', corps })
    router.replace({ name: 'article', params: { id: article.id } })
  })
}

async function abandonner() {
  clearTimeout(minuterie)
  if (scanId) {
    await api(`/scans/${scanId}`, { methode: 'DELETE' }).catch(() => {})
  }
  router.replace({ name: 'logement' })
}

onMounted(async () => {
  await referentiels.charger({ types: false })
  if (fiche) {
    formulaire.value.categorieId = fiche.categorie?.id ?? null
    formulaire.value.titre = fiche.titre ?? ''
    formulaire.value.details = { ...fiche.details }
    suggeres.value = ['categorieId', 'titre', ...Object.keys(fiche.details ?? {}).filter((c) => fiche.details[c])]
  }
  if (scanId) {
    suivre()
  }
})
onBeforeUnmount(() => clearTimeout(minuterie))
</script>

<template>
  <div>
    <EnTete :titre="t('nouvelArticle.titre')" :retour="{ name: 'scan' }" />
    <div class="page deux-colonnes">
      <div class="photo">
        <div v-if="photo" class="photo__image"><img :src="photo" :alt="t('nouvelArticle.photo')" /></div>
        <div v-else class="photo__vide">
          <Miniature :famille="'VETEMENT'" ratio="16 / 9" :arrondi="16" />
          <span class="photo__libelle"><Icone nom="image" :taille="20" />{{ t('nouvelArticle.aucunePhoto') }}</span>
        </div>
      </div>

      <form class="formulaire" novalidate @submit.prevent="valider">
        <p v-if="etat === 'EN_COURS'" class="bandeau" role="status">
          <svg class="tourne" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke-opacity=".25" /><path d="M21 12a9 9 0 00-9-9" />
          </svg>
          {{ t('nouvelArticle.analyse') }}
        </p>
        <p v-else-if="etat === 'TERMINE'" class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('nouvelArticle.termine') }}</p>
        <p v-else-if="etat === 'ECHEC'" class="bandeau bandeau--alerte" role="status"><Icone nom="alerte" />{{ messageEchec }}</p>
        <p v-else-if="etat === 'CODE'" class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('nouvelArticle.depuisCode', { source: fiche.source }) }}</p>
        <p v-else class="bandeau bandeau--info"><Icone nom="info" />{{ t('nouvelArticle.manuel') }}</p>

        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

        <ChampsArticle v-model:formulaire="formulaire" :categories="referentiels.categories" :erreurs="erreurs" :suggeres="suggeres" :chargement="etat === 'EN_COURS' && !formulaire.titre" />

        <h2 class="titre-section">{{ t('article.emplacement') }}</h2>
        <ChoixEmplacement v-model="emplacement" :erreurs="erreurs" />

        <Champ v-slot="{ attributs }" :libelle="t('champs.note')" :facultatif="t('commun.facultatif')" :erreur="erreurs.note">
          <textarea v-bind="attributs" v-model="formulaire.note" class="saisie" maxlength="1000" :placeholder="t('article.noteExemple')" />
        </Champ>

        <label class="ligne prive carte carte--remplie">
          <span class="flexible">
            <span class="texte-gras"><Icone nom="cadenas" :taille="18" /> {{ t('article.prive') }}</span>
            <span class="texte-secondaire bloc">{{ t('article.priveAide') }}</span>
          </span>
          <input v-model="formulaire.estPrive" type="checkbox" class="interrupteur" role="switch" />
        </label>

        <div class="actions">
          <button type="submit" class="bouton bouton--large" :disabled="enCours">{{ t('commun.valider') }}</button>
          <button type="button" class="bouton bouton--contour bouton--large" @click="abandonner">{{ t('nouvelArticle.abandonner') }}</button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.photo {
  margin: 0 -24px;
}

.photo__image {
  height: 220px;
  background: var(--neutre-fond);
}

.photo__image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.photo__vide {
  position: relative;
}

.photo__vide :deep(.miniature) {
  border-radius: 0 !important;
  height: 220px;
  aspect-ratio: auto !important;
}

.photo__libelle {
  position: absolute;
  bottom: 12px;
  left: 50%;
  transform: translateX(-50%);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.92);
  font: 600 14px var(--police);
  white-space: nowrap;
}

.prive {
  cursor: pointer;
  gap: 14px;
}

.bloc {
  display: block;
  margin-top: 2px;
}

@media (min-width: 1024px) {
  .photo {
    margin: 0;
    position: sticky;
    top: 40px;
  }

  .photo__image,
  .photo__vide :deep(.miniature) {
    height: auto;
    aspect-ratio: 4 / 5 !important;
    border-radius: 24px !important;
    overflow: hidden;
  }
}
</style>
