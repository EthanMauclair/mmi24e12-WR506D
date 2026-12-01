<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import BadgeStatut from '@/components/BadgeStatut.vue'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import PiecesLook from '@/components/looks/PiecesLook.vue'
import BlocCommentaires from '@/components/social/BlocCommentaires.vue'
import Signaler from '@/components/social/Signaler.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { ilYA } from '@/utils/dates'
import { imageLook } from '@/utils/imageLook'

// Maquettes 25a (vue d'un ami : peut commenter) et 25b (vue d'un abonné)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()

const look = ref(null)
const introuvable = ref(false)
const suppression = ref(false)
const signalement = ref(false)
const partage = ref('')
const peutSupprimer = computed(() => look.value && (look.value.estAMoi || session.utilisateur?.estAdmin))

async function charger() {
  try {
    look.value = await api(`/looks/${props.id}`)
  } catch (e) {
    if (e.statut === 404) {
      introuvable.value = true
    } else {
      throw e
    }
  }
}

async function aimer() {
  if (!session.utilisateur) {
    router.push({ name: 'connexion', query: { redirection: `/looks/${props.id}` } })
    return
  }
  const reponse = await api(`/looks/${props.id}/like`, { methode: look.value.aime ? 'DELETE' : 'PUT' })
  look.value = { ...look.value, ...reponse }
}

// Instagram ne permet pas de publier depuis un site : on partage une image du look, ou on copie le lien
async function partager() {
  partage.value = ''
  const lien = `${window.location.origin}/looks/${props.id}`
  try {
    const image = await imageLook(look.value)
    const fichier = new File([image], `look-${props.id}.png`, { type: 'image/png' })
    if (navigator.canShare?.({ files: [fichier] })) {
      await navigator.share({ files: [fichier], title: look.value.titre, text: lien })
      return
    }
    const telechargement = document.createElement('a')
    telechargement.href = URL.createObjectURL(image)
    telechargement.download = fichier.name
    telechargement.click()
    URL.revokeObjectURL(telechargement.href)
    await navigator.clipboard?.writeText(lien)
    partage.value = t('look.imageTelechargee')
  } catch (e) {
    if (e?.name !== 'AbortError') {
      partage.value = t('look.partageImpossible')
    }
  }
}

async function supprimer() {
  await envoyer(async () => {
    await api(`/looks/${props.id}`, { methode: 'DELETE' })
    router.replace(look.value.estAMoi ? { name: 'mesLooks' } : { name: 'fil' })
  })
}

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="cintre" :titre="t('look.introuvable')" :texte="t('look.introuvableTexte')" />
  <div v-else-if="look">
    <EnTete :titre="t(look.statut === 'PUBLIE' ? 'look.publie' : 'look.brouillon')" retour />
    <div class="page colonne">
      <div class="auteur">
        <Avatar :membre="look.createur" :taille="44" />
        <div class="flexible">
          <RouterLink :to="{ name: 'profilMembre', params: { pseudo: look.createur.pseudo } }" class="auteur__pseudo">@{{ look.createur.pseudo }}</RouterLink>
          <p class="texte-petit">{{ look.publieAt ? t('look.publieIl', { quand: ilYA(look.publieAt) }) : t('look.creeIl', { quand: ilYA(look.createdAt) }) }}</p>
        </div>
        <span v-if="look.relation === 'AMI'" class="badge badge--vente"><Icone nom="etoile" :taille="13" />{{ t('abonnes.ami') }}</span>
        <span v-else-if="look.relation === 'ABONNE'" class="badge">{{ t('look.abonne') }}</span>
        <BadgeStatut v-if="look.statut === 'BROUILLON'" type="BROUILLON" />
      </div>

      <h1 class="titre-look">{{ look.titre }}</h1>
      <p v-if="look.motifBrouillon" class="bandeau bandeau--alerte"><Icone nom="info" />{{ look.motifBrouillon }}</p>
      <PiecesLook :articles="look.articles" />

      <div v-if="look.statut === 'PUBLIE'" class="interactions">
        <button type="button" class="bouton bouton--contour bouton--petit" :aria-pressed="look.aime" @click="aimer">
          <Icone nom="coeur" :taille="18" :class="{ aime: look.aime }" />{{ t('look.jaime', look.nbLikes) }}
        </button>
        <button type="button" class="bouton bouton--contour bouton--petit" @click="partager"><Icone nom="publier" :taille="18" />{{ t('look.partager') }}</button>
        <button v-if="session.utilisateur && !look.estAMoi" type="button" class="bouton-icone" :aria-label="t('look.signaler')" @click="signalement = true"><Icone nom="drapeau" :taille="20" /></button>
        <button v-if="peutSupprimer" type="button" class="bouton-icone danger" :aria-label="t('commun.supprimer')" @click="suppression = true"><Icone nom="poubelle" :taille="20" /></button>
      </div>
      <div v-else-if="look.estAMoi" class="interactions">
        <RouterLink :to="{ name: 'mesLooks' }" class="bouton bouton--contour bouton--petit">{{ t('mesLooks.titre') }}</RouterLink>
        <button type="button" class="bouton-icone danger" :aria-label="t('commun.supprimer')" @click="suppression = true"><Icone nom="poubelle" :taille="20" /></button>
      </div>
      <p v-if="partage" class="bandeau bandeau--info" role="status"><Icone nom="info" />{{ partage }}</p>

      <BlocCommentaires v-if="look.statut === 'PUBLIE'" :cible="`/looks/${look.id}`" :auteur="look.createur.pseudo" />
    </div>

    <Feuille :ouverte="suppression" :titre="t('look.supprimerTitre')" icone="alerte" danger @fermer="suppression = false">
      <p>{{ t(look.estAMoi ? 'look.supprimerTexte' : 'look.supprimerAdmin') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="button" class="bouton bouton--danger bouton--large" :disabled="enCours" @click="supprimer">{{ t('commun.supprimer') }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="suppression = false">{{ t('commun.annuler') }}</button>
    </Feuille>
    <Signaler v-if="signalement" :ouverte="signalement" type="LOOK" :cible-id="look.id" @fermer="signalement = false" />
  </div>
</template>

<style scoped>
.auteur {
  display: flex;
  align-items: center;
  gap: 10px;
}

.auteur__pseudo {
  font: 600 16px/1.3 var(--police);
  color: var(--texte);
}

.titre-look {
  font: 700 24px/1.25 var(--police);
}

.interactions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.aime {
  fill: currentColor;
}

.danger {
  color: var(--danger);
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 880px;
  }

  .titre-look {
    font-size: 34px;
  }
}
</style>
