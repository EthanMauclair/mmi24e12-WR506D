<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import BadgeStatut from '@/components/BadgeStatut.vue'
import Champ from '@/components/Champ.vue'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import BoutonFavori from '@/components/marche/BoutonFavori.vue'
import Etoiles from '@/components/marche/Etoiles.vue'
import Evaluer from '@/components/marche/Evaluer.vue'
import Signaler from '@/components/social/Signaler.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { formatPrix } from '@/utils/prix'

// Maquettes 17a (annonce), 17b (visiteur), 17c (compte mineur), 17d (déjà réservée)
const props = defineProps({ id: { type: String, required: true } })
const { t, n } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()

const annonce = ref(null)
const introuvable = ref(false)
const contact = ref(false)
const message = ref('')
const signalement = ref(false)
const evaluation = ref(false)
const details = computed(() => Object.entries(annonce.value?.details ?? {}).filter(([, valeur]) => valeur))
const estAcheteur = computed(() => annonce.value?.acheteur && annonce.value.acheteur.pseudo === session.utilisateur?.pseudo)

async function charger() {
  try {
    annonce.value = await api(`/annonces/${props.id}`)
  } catch (e) {
    if (e.statut === 404) {
      introuvable.value = true
    } else {
      throw e
    }
  }
}

async function agir(chemin, methode) {
  await envoyer(async () => {
    annonce.value = await api(chemin, { methode })
  })
}

async function contacter() {
  await envoyer(async () => {
    const reponse = await api(`/annonces/${props.id}/conversations`, { methode: 'POST', corps: { contenu: message.value.trim() } })
    router.push({ name: 'conversation', params: { id: reponse.conversation.id } })
  })
}

async function evaluee() {
  evaluation.value = false
  await charger()
}

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="marche" :titre="t('annonce.introuvable')" :texte="t('annonce.introuvableTexte')">
    <RouterLink :to="{ name: 'marche' }" class="bouton">{{ t('annonce.retourMarche') }}</RouterLink>
  </EtatVide>
  <article v-else-if="annonce">
    <div class="seulement-ordinateur">
      <EnTete :titre="t('annonce.titre')" :retour="{ name: 'marche' }" />
    </div>
    <div class="deux-colonnes page">
      <div class="galerie">
        <img v-if="annonce.photos.length" :src="annonce.photos[0]" :alt="annonce.article.titre" class="galerie__photo" />
        <Miniature v-else :famille="annonce.article.famille" :graine="annonce.article.id" ratio="4 / 5" :arrondi="0" />
        <RouterLink :to="{ name: 'marche' }" class="galerie__retour seulement-mobile" :aria-label="t('annonce.retourMarche')"><Icone nom="retour" /></RouterLink>
        <span v-if="annonce.statut === 'RESERVEE'" class="galerie__badge"><BadgeStatut type="RESERVEE" /></span>
      </div>

      <div class="contenu">
        <p class="prix">
          <span class="prix__valeur">{{ formatPrix(annonce.prix) }}</span>
          <span class="texte-secondaire">{{ t('annonce.prixFixe') }}</span>
        </p>
        <p class="ligne ligne--retour">
          <span class="etat">{{ t(`etats.${annonce.etat}`) }}</span>
          <span class="badge badge--categorie">{{ annonce.categorie.nom }}</span>
        </p>
        <h1 class="titre-annonce">{{ annonce.article.titre }}</h1>
        <BoutonFavori v-if="!annonce.estAMoi && ['EN_VENTE', 'RESERVEE'].includes(annonce.statut)" v-model:annonce="annonce" />
        <p v-if="annonce.estAMoi" class="ligne texte-secondaire">
          <span class="compteur"><Icone nom="oeil" :taille="18" />{{ t('tableauDeBord.vues', annonce.nbVues) }}</span>
          <span class="compteur"><Icone nom="coeur" :taille="18" />{{ t('favoris.nombre', annonce.nbFavoris) }}</span>
        </p>

        <section v-if="details.length">
          <h2 class="titre-section espace">{{ t('annonce.details') }}</h2>
          <dl class="details">
            <div v-for="[champ, valeur] in details" :key="champ">
              <dt>{{ t(`champs.${champ}`) }}</dt>
              <dd>{{ valeur }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="titre-section espace">{{ t('annonce.vendeur') }}</h2>
          <div class="vendeur carte">
            <Avatar :membre="annonce.vendeur" :taille="48" />
            <span class="flexible">
              <span class="texte-gras bloc">@{{ annonce.vendeur.pseudo }}</span>
              <RouterLink v-if="annonce.evaluationsVendeur.nombre" :to="{ name: 'evaluations', params: { pseudo: annonce.vendeur.pseudo } }" class="notes texte-petit">
                <Etoiles :note="annonce.evaluationsVendeur.moyenne" :taille="14" />{{ n(annonce.evaluationsVendeur.moyenne) }} · {{ t('evaluations.nombre', annonce.evaluationsVendeur.nombre) }}
              </RouterLink>
              <span v-else class="texte-petit">{{ t('evaluations.aucune') }}</span>
            </span>
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: annonce.vendeur.pseudo } }" class="bouton bouton--contour bouton--petit">{{ t('annonce.voirProfil') }}</RouterLink>
          </div>
        </section>

        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

        <!-- Le vendeur : gérer son annonce -->
        <div v-if="annonce.estAMoi" class="actions">
          <p v-if="annonce.statut === 'RESERVEE'" class="bandeau bandeau--alerte"><Icone nom="horloge" />{{ t('annonce.reserveePar', { pseudo: annonce.acheteur?.pseudo }) }}</p>
          <button v-if="annonce.statut === 'RESERVEE'" type="button" class="bouton bouton--large" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/vente`, 'POST')"><Icone nom="coche" :taille="20" />{{ t('ventes.marquerVendu') }}</button>
          <button v-if="annonce.peutAnnuler" type="button" class="bouton bouton--contour bouton--large" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/reservation`, 'DELETE')">{{ t('ventes.annulerReservation') }}</button>
          <RouterLink :to="{ name: 'ventes' }" class="bouton bouton--contour bouton--large">{{ t('marche.mesVentes') }}</RouterLink>
        </div>

        <!-- Les autres : réserver, ou pourquoi ce n'est pas possible -->
        <div v-else class="actions">
          <template v-if="annonce.refusReservation === 'VISITEUR'">
            <p class="bandeau bandeau--info"><Icone nom="info" />{{ t('annonce.visiteur') }}</p>
            <RouterLink :to="{ name: 'connexion', query: { redirection: `/annonces/${annonce.id}` } }" class="bouton bouton--large">{{ t('annonce.connecterPourReserver') }}</RouterLink>
          </template>
          <p v-else-if="annonce.refusReservation === 'MINEUR'" class="bandeau bandeau--alerte"><Icone nom="info" />{{ t('annonce.mineur') }}</p>
          <template v-else-if="annonce.refusReservation === 'RESERVEE' && !estAcheteur">
            <p class="bandeau bandeau--alerte"><Icone nom="horloge" />{{ t('annonce.dejaReservee') }}</p>
            <button type="button" class="bouton bouton--large" disabled>{{ t('annonce.dejaReserveeBouton') }}</button>
          </template>
          <template v-else-if="estAcheteur">
            <p class="bandeau bandeau--succes"><Icone nom="coche" />{{ t(annonce.statut === 'VENDUE' ? 'annonce.achete' : 'annonce.tuAsReserve') }}</p>
            <button v-if="annonce.peutEvaluer" type="button" class="bouton bouton--large" @click="evaluation = true"><Icone nom="etoile" :taille="20" />{{ t('evaluations.evaluer') }}</button>
            <p v-else-if="annonce.evaluation" class="ligne texte-secondaire">{{ t('evaluations.maNote') }} <Etoiles :note="annonce.evaluation.note" /></p>
            <button v-if="annonce.peutAnnuler" type="button" class="bouton bouton--contour bouton--large" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/reservation`, 'DELETE')">{{ t('ventes.annulerReservation') }}</button>
          </template>
          <button v-else-if="!annonce.refusReservation" type="button" class="bouton bouton--large" :disabled="enCours" @click="agir(`/annonces/${annonce.id}/reservation`, 'POST')">
            <Icone nom="marche" :taille="20" />{{ t('annonce.reserver') }}
          </button>
          <button v-if="session.utilisateur && !session.utilisateur.lectureSeule && annonce.statut !== 'VENDUE'" type="button" class="bouton bouton--contour bouton--large" @click="contact = true">
            <Icone nom="commentaire" :taille="20" />{{ t('annonce.contacter') }}
          </button>
          <button v-if="session.utilisateur" type="button" class="lien signaler" @click="signalement = true"><Icone nom="drapeau" :taille="16" /> {{ t('annonce.signaler') }}</button>
        </div>
      </div>
    </div>

    <Feuille :ouverte="contact" :titre="t('annonce.contacterTitre', { pseudo: annonce.vendeur.pseudo })" icone="commentaire" @fermer="contact = false">
      <form class="formulaire" @submit.prevent="contacter">
        <Champ v-slot="{ attributs }" :libelle="t('annonce.message')">
          <textarea v-bind="attributs" v-model="message" class="saisie" maxlength="2000" :placeholder="t('annonce.messageExemple')" />
        </Champ>
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !message.trim()"><Icone nom="envoyer" :taille="20" />{{ t('annonce.envoyer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="contact = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>
    <Evaluer v-if="evaluation" ouverte :annonce="annonce" @fermer="evaluation = false" @evaluee="evaluee" />
    <Signaler v-if="signalement" :ouverte="signalement" type="ANNONCE" :cible-id="annonce.id" @fermer="signalement = false" />
  </article>
</template>

<style scoped>
.galerie {
  position: relative;
  margin: 0 -24px;
  height: 340px;
  background: var(--neutre-fond);
}

.galerie :deep(.miniature) {
  height: 340px;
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
  border-radius: 50%;
  background: var(--surface);
  color: var(--texte);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: var(--ombre);
}

.galerie__badge {
  position: absolute;
  top: 18px;
  right: 16px;
}

.contenu {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.prix {
  display: flex;
  align-items: baseline;
  gap: 10px;
}

.prix__valeur {
  font: 700 30px/1.1 var(--police);
}

.etat {
  padding: 2px 8px;
  border: 1px solid var(--bordure-champ);
  border-radius: 6px;
  font: 600 12px/1.5 var(--police);
}

.titre-annonce {
  font: 700 24px/1.25 var(--police);
}

.espace {
  margin-bottom: 8px;
}

.vendeur {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
}

.bloc {
  display: block;
}

.compteur {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.notes {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 2px 6px;
  min-height: 32px;
}

.signaler {
  align-self: center;
  min-height: 44px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--texte-secondaire);
}

@media (min-width: 1024px) {
  .galerie {
    margin: 0;
    height: auto;
    aspect-ratio: 4 / 5;
    border-radius: 24px;
    overflow: hidden;
  }

  .galerie :deep(.miniature) {
    height: 100%;
  }

  .titre-annonce {
    font-size: 34px;
  }
}
</style>
