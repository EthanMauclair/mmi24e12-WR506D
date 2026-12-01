<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import VignetteArticle from '@/components/VignetteArticle.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import ChoixLieu from '@/components/logement/ChoixLieu.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import { corpsLieu } from '@/utils/lieux'

// Maquette 08 : contenu d'un stockage (ou de toute une pièce) ; les articles prêtés sont masqués
const props = defineProps({
  id: { type: String, required: true },
  lieu: { type: String, required: true },
})
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const referentiels = useReferentielsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const fiche = ref(null)
const page = ref(null)
const introuvable = ref(false)
const renommage = ref(false)
const suppression = ref(false)
const formulaire = ref({ typeId: null, nom: '' })

const chemin = computed(() => `/${props.lieu === 'piece' ? 'pieces' : 'stockages'}/${props.id}`)
const sousTitre = computed(() =>
  fiche.value ? [props.lieu === 'stockage' ? fiche.value.piece.nom : null, fiche.value.logement.nom].filter(Boolean).join(' · ') : '',
)
const types = computed(() => (props.lieu === 'piece' ? referentiels.typesPieces : referentiels.typesStockages))
const peutModifier = computed(() => fiche.value?.estAdulte && !session.utilisateur?.lectureSeule)

async function chargerPage(numero = 1) {
  page.value = await api(`${chemin.value}/articles?page=${numero}`)
}

async function charger() {
  try {
    ;[fiche.value] = await Promise.all([api(chemin.value), chargerPage()])
  } catch (e) {
    if (e.statut === 404) {
      introuvable.value = true
    } else {
      throw e
    }
  }
}

async function ouvrirRenommage() {
  await referentiels.charger()
  formulaire.value = { typeId: fiche.value.type.id, nom: fiche.value.nom }
  renommage.value = true
}

async function renommer() {
  await envoyer(async () => {
    const corps = corpsLieu(formulaire.value.typeId, formulaire.value.nom, types.value)
    fiche.value = { ...fiche.value, ...(await api(chemin.value, { methode: 'PATCH', corps })) }
    renommage.value = false
  })
}

async function supprimer() {
  await envoyer(async () => {
    await api(chemin.value, { methode: 'DELETE' })
    router.replace({ name: 'logement' })
  })
}

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="alerte" :titre="t('erreurs.introuvableTitre')" :texte="t('erreurs.introuvableTexte')" />
  <div v-else>
    <EnTete :titre="fiche?.nom ?? ''" :sous-titre="sousTitre" :retour="{ name: 'logement' }">
      <template v-if="peutModifier" #actions>
        <button type="button" class="bouton-icone" :aria-label="t('rangement.renommer')" @click="ouvrirRenommage"><Icone nom="crayon" /></button>
        <button type="button" class="bouton-icone danger" :aria-label="t('rangement.supprimer')" @click="suppression = true"><Icone nom="poubelle" /></button>
      </template>
    </EnTete>

    <div class="page page--serree">
      <p v-if="page?.pretesMasques" class="bandeau bandeau--alerte" role="note">
        <Icone nom="pret" />{{ t('rangement.pretesMasques', page.pretesMasques) }}
      </p>

      <div v-if="!page" class="pile pile--petite" aria-busy="true">
        <div v-for="n in 4" :key="n" class="miroitement" style="height: 84px" />
      </div>
      <EtatVide v-else-if="!page.total" icone="vetement" :titre="t('rangement.vide')" :texte="t('rangement.videTexte')" />
      <div v-else class="liste-articles">
        <VignetteArticle v-for="article in page.elements" :key="article.id" :article="article" />
      </div>

      <Pagination v-if="page" :page="page" resume="pagination.articles" @changer="chargerPage" />
    </div>

    <Feuille :ouverte="renommage" :titre="t('rangement.renommer')" icone="crayon" @fermer="renommage = false">
      <form class="formulaire" @submit.prevent="renommer">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <ChoixLieu
          v-model:type-id="formulaire.typeId"
          v-model:nom="formulaire.nom"
          :types="types"
          :libelle-nom="t(props.lieu === 'piece' ? 'lieux.nomPiece' : 'lieux.nomStockage')"
          :erreurs="erreurs"
        />
        <button type="submit" class="bouton bouton--large" :disabled="enCours">{{ t('commun.enregistrer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="renommage = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>

    <Feuille :ouverte="suppression" :titre="t('rangement.supprimerTitre', { nom: fiche?.nom })" icone="alerte" danger @fermer="suppression = false">
      <p>{{ t(props.lieu === 'piece' ? 'rangement.supprimerPiece' : 'rangement.supprimerStockage') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="button" class="bouton bouton--danger bouton--large" :disabled="enCours" @click="supprimer"><Icone nom="poubelle" :taille="20" />{{ t('commun.supprimer') }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="suppression = false">{{ t('commun.annuler') }}</button>
    </Feuille>
  </div>
</template>

<style scoped>
.danger {
  color: var(--danger);
}

.liste-articles {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

@media (min-width: 1024px) {
  .liste-articles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 12px;
  }
}
</style>
