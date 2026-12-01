<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import BadgeStatut from '@/components/BadgeStatut.vue'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import ChoixEmplacement from '@/components/articles/ChoixEmplacement.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import BlocCommentaires from '@/components/social/BlocCommentaires.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { jourCourt } from '@/utils/dates'
import { formatPrix } from '@/utils/prix'

// Maquettes 11a (vêtement), 11b (vinyle), 11c (article d'un autre membre)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const article = ref(null)
const introuvable = ref(false)
const photoActive = ref(0)
const deplacement = ref(false)
const emplacement = ref({ pieceId: null, stockageId: null })
const confirmation = ref(null)

const droits = computed(() => article.value?.droits ?? {})
const details = computed(() => Object.entries(article.value?.details ?? {}).filter(([champ, valeur]) => valeur && champ !== 'isbn' && champ !== 'ean'))
const cheminEmplacement = computed(() => {
  const e = article.value?.emplacement
  return e ? [e.logement.nom, e.piece.nom, e.stockage?.nom].filter(Boolean).join(' › ') : null
})
const retour = computed(() => {
  const e = article.value?.emplacement
  if (!e) {
    return true
  }
  return e.stockage ? { name: 'stockage', params: { id: e.stockage.id } } : { name: 'piece', params: { id: e.piece.id } }
})

async function charger() {
  try {
    article.value = await api(`/articles/${props.id}`)
  } catch (e) {
    if (e.statut === 404 || e.statut === 401) {
      introuvable.value = true
    } else {
      throw e
    }
  }
}

function ouvrirDeplacement() {
  emplacement.value = { logementId: article.value.emplacement.logement.id, pieceId: article.value.emplacement.piece.id, stockageId: article.value.emplacement.stockage?.id ?? null }
  deplacement.value = true
}

async function deplacer() {
  await envoyer(async () => {
    article.value = await api(`/articles/${props.id}/emplacement`, { methode: 'PUT', corps: { pieceId: emplacement.value.pieceId, stockageId: emplacement.value.stockageId } })
    deplacement.value = false
  })
}

// Actions à confirmer : supprimer, retirer de la vente, marquer comme rendu
async function confirmer() {
  const action = confirmation.value
  await envoyer(async () => {
    if (action === 'supprimer') {
      await api(`/articles/${props.id}`, { methode: 'DELETE' })
      router.replace(retour.value === true ? { name: 'logement' } : retour.value)
      return
    }
    if (action === 'retirer') {
      await api(`/annonces/${article.value.annonce.id}`, { methode: 'DELETE' })
    } else if (action === 'rendre') {
      await api(`/prets/${article.value.pret.id}/retour`, { methode: 'POST' })
    }
    confirmation.value = null
    await charger()
  })
}

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="alerte" :titre="t('erreurs.introuvableTitre')" :texte="t('article.introuvable')" />
  <article v-else-if="article" class="article">
    <div class="seulement-ordinateur">
      <EnTete :titre="t('article.ficheTitre')" :retour="retour" />
    </div>

    <div class="deux-colonnes page">
      <div class="galerie">
        <div class="galerie__principale">
          <img v-if="article.photos.length" :src="article.photos[photoActive]?.chemin" :alt="article.titre" class="galerie__photo" />
          <Miniature v-else :famille="article.categorie.famille" :graine="article.id" ratio="4 / 5" :arrondi="0" />
          <component :is="retour === true ? 'button' : RouterLink" :to="retour === true ? undefined : retour" type="button" class="galerie__retour seulement-mobile" :aria-label="t('commun.retour')" @click="retour === true && router.back()">
            <Icone nom="retour" />
          </component>
        </div>
        <div v-if="article.photos.length > 1" class="galerie__vignettes">
          <button v-for="(photo, index) in article.photos" :key="photo.id" type="button" class="galerie__vignette" :aria-pressed="index === photoActive" :aria-label="t('article.photoNumero', { n: index + 1 })" @click="photoActive = index">
            <img :src="photo.chemin" alt="" />
          </button>
        </div>
      </div>

      <div class="contenu">
        <div class="pile pile--petite">
          <span class="badge badge--categorie">{{ article.categorie.nom }}</span>
          <h1 class="titre-article">{{ article.titre }}</h1>
        </div>

        <RouterLink v-if="!article.estAMoi" :to="{ name: 'profilMembre', params: { pseudo: article.proprietaire.pseudo } }" class="proprietaire carte">
          <Avatar :membre="article.proprietaire" :taille="44" />
          <span class="flexible">
            <span class="texte-secondaire bloc">{{ t('article.appartientA') }}</span>
            <span class="texte-gras">@{{ article.proprietaire.pseudo }}</span>
          </span>
          <Icone nom="chevron" />
        </RouterLink>

        <div class="sections">
          <section v-if="details.length">
            <h2 class="titre-section">{{ t('article.details') }}</h2>
            <dl class="details">
              <div v-for="[champ, valeur] in details" :key="champ">
                <dt>{{ t(`champs.${champ}`) }}</dt>
                <dd>{{ valeur }}</dd>
              </div>
            </dl>
          </section>

          <section v-if="article.note">
            <h2 class="titre-section">{{ t('champs.note') }}</h2>
            <p class="note">{{ article.note }}</p>
          </section>

          <section v-if="cheminEmplacement">
            <h2 class="titre-section">{{ t('article.emplacement') }}</h2>
            <div class="carte carte--remplie">
              <p class="ligne texte-gras"><Icone nom="lieu" :taille="20" />{{ cheminEmplacement }}</p>
              <p class="ligne texte-secondaire espace"><Icone nom="membres" :taille="18" />{{ t('article.visibleMembres') }}</p>
            </div>
          </section>

          <section>
            <h2 class="titre-section">{{ t('article.situation') }}</h2>
            <div class="pile pile--petite">
              <p v-if="article.estPrive" class="ligne ligne--retour"><BadgeStatut type="PRIVE" /><span class="texte-secondaire">{{ t('article.priveAide') }}</span></p>
              <p v-if="article.statut === 'EN_VENTE'" class="ligne ligne--retour">
                <BadgeStatut :type="article.annonce?.statut === 'RESERVEE' ? 'RESERVEE' : 'EN_VENTE'" />
                <span class="texte-secondaire">{{ t('article.visibleMarche') }}</span>
                <RouterLink v-if="article.annonce" :to="{ name: 'annonce', params: { id: article.annonce.id } }" class="lien">{{ formatPrix(article.annonce.prix) }}</RouterLink>
              </p>
              <p v-if="article.statut === 'PRETE' && article.pret" class="ligne ligne--retour">
                <BadgeStatut :type="article.pret.enRetard ? 'RETARD' : 'PRETE'" />
                <span class="texte-secondaire">{{ t('article.preteA', { nom: article.pret.emprunteurNom, date: jourCourt(article.pret.datePret) }) }}</span>
              </p>
              <p v-if="article.statut === 'RANGE' && !article.estPrive" class="ligne ligne--retour"><span class="badge">{{ t('statuts.RANGE') }}</span><span class="texte-secondaire">{{ t('article.dansCollection') }}</span></p>
            </div>
          </section>
        </div>

        <p v-if="erreur && !confirmation && !deplacement" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

        <div v-if="article.estAMoi && droits.peutModifier" class="actions">
          <div class="grille-2">
            <RouterLink :to="{ name: 'modifierArticle', params: { id: article.id } }" class="bouton bouton--contour"><Icone nom="crayon" :taille="20" />{{ t('article.modifier') }}</RouterLink>
            <button type="button" class="bouton bouton--contour" @click="ouvrirDeplacement"><Icone nom="deplacer" :taille="20" />{{ t('article.deplacer') }}</button>
            <RouterLink v-if="droits.peutPreter" :to="{ name: 'preter', params: { id: article.id } }" class="bouton bouton--contour"><Icone nom="pret" :taille="20" />{{ t('article.preter') }}</RouterLink>
            <button v-if="droits.peutRendre" type="button" class="bouton bouton--contour" @click="confirmation = 'rendre'"><Icone nom="rendre" :taille="20" />{{ t('article.rendre') }}</button>
            <RouterLink v-if="droits.peutVendre" :to="{ name: 'vendre', params: { id: article.id } }" class="bouton"><Icone nom="etiquette" :taille="20" />{{ t('article.vendre') }}</RouterLink>
            <button v-if="droits.peutRetirerVente" type="button" class="bouton bouton--contour" @click="confirmation = 'retirer'"><Icone nom="croix" :taille="20" />{{ t('article.retirerVente') }}</button>
          </div>
          <button v-if="droits.peutSupprimer" type="button" class="bouton bouton--danger-contour bouton--large" @click="confirmation = 'supprimer'"><Icone nom="poubelle" :taille="20" />{{ t('commun.supprimer') }}</button>
        </div>
        <div v-else-if="!article.estAMoi" class="actions">
          <p v-if="article.emplacement" class="bandeau bandeau--info"><Icone nom="info" />{{ t('article.seulProprietaire') }}</p>
          <button v-if="droits.peutSupprimer" type="button" class="bouton bouton--danger-contour bouton--large" @click="confirmation = 'supprimer'"><Icone nom="poubelle" :taille="20" />{{ t('article.supprimerMineur') }}</button>
        </div>

        <BlocCommentaires v-if="droits.commentairesVisibles" :cible="`/articles/${article.id}`" :auteur="article.proprietaire.pseudo" />
      </div>
    </div>

    <Feuille :ouverte="deplacement" :titre="t('article.deplacerTitre')" icone="deplacer" @fermer="deplacement = false">
      <form class="formulaire" @submit.prevent="deplacer">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <ChoixEmplacement v-model="emplacement" :erreurs="erreurs" />
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !emplacement.pieceId">{{ t('article.deplacer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="deplacement = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>

    <Feuille :ouverte="Boolean(confirmation)" :titre="confirmation ? t(`article.confirmer.${confirmation}.titre`) : ''" :icone="confirmation === 'supprimer' ? 'alerte' : 'info'" :danger="confirmation === 'supprimer'" @fermer="confirmation = null">
      <p>{{ t(`article.confirmer.${confirmation}.texte`, { titre: article.titre }) }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="button" class="bouton bouton--large" :class="{ 'bouton--danger': confirmation === 'supprimer' }" :disabled="enCours" @click="confirmer">
        {{ t(`article.confirmer.${confirmation}.bouton`) }}
      </button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="confirmation = null">{{ t('commun.annuler') }}</button>
    </Feuille>
  </article>
</template>

<style scoped>
.galerie {
  margin: 0 -24px;
}

.galerie__principale {
  position: relative;
  height: 300px;
  background: var(--neutre-fond);
}

.galerie__principale :deep(.miniature) {
  height: 300px;
  aspect-ratio: auto !important;
}

.galerie__photo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.galerie__retour {
  position: absolute;
  top: 12px;
  left: 12px;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 50%;
  background: var(--surface);
  color: var(--texte);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: var(--ombre);
  cursor: pointer;
}

.galerie__vignettes {
  display: flex;
  gap: 8px;
  padding: 10px 24px 0;
  overflow-x: auto;
}

.galerie__vignette {
  flex: none;
  width: 64px;
  height: 64px;
  padding: 0;
  border: 2px solid transparent;
  border-radius: 10px;
  overflow: hidden;
  cursor: pointer;
}

.galerie__vignette[aria-pressed='true'] {
  border-color: var(--primaire);
}

.galerie__vignette img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.contenu {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.titre-article {
  font: 700 26px/1.2 var(--police);
  overflow-wrap: anywhere;
}

.badge--categorie {
  align-self: flex-start;
}

.proprietaire {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  color: var(--texte);
  text-decoration: none;
}

.sections {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.sections .titre-section {
  margin-bottom: 8px;
}

.note {
  line-height: 1.5;
}

.bloc {
  display: block;
}

.espace {
  margin-top: 8px;
}

@media (min-width: 1024px) {
  .galerie {
    margin: 0;
  }

  .galerie__principale,
  .galerie__principale :deep(.miniature) {
    height: auto;
    aspect-ratio: 4 / 5 !important;
    border-radius: 24px;
    overflow: hidden;
  }

  .galerie__vignettes {
    padding: 12px 0 0;
  }

  .titre-article {
    font-size: 34px;
  }

  .sections {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
    gap: 24px;
  }
}
</style>
