<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Icone from '@/components/Icone.vue'
import Signaler from '@/components/social/Signaler.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { ilYA } from '@/utils/dates'

/**
 * Commentaires d'un look ou d'un article (maquettes 25a et 25b) : seuls les amis de l'auteur
 * (et les membres du logement pour un article) peuvent écrire.
 */
const props = defineProps({
  // Chemin de l'API : /looks/12 ou /articles/34
  cible: { type: String, required: true },
  auteur: { type: String, default: null },
})
const emit = defineEmits(['compte'])
const { t } = useI18n()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const page = ref(null)
const contenu = ref('')
const signale = ref(null)

async function charger() {
  page.value = await api(`${props.cible}/commentaires`)
  emit('compte', page.value.total)
}

async function publier() {
  await envoyer(async () => {
    await api(`${props.cible}/commentaires`, { methode: 'POST', corps: { contenu: contenu.value.trim() } })
    contenu.value = ''
    await charger()
  })
}

async function supprimer(commentaire) {
  await envoyer(async () => {
    await api(`/commentaires/${commentaire.id}`, { methode: 'DELETE' })
    await charger()
  })
}

onMounted(charger)
</script>

<template>
  <section v-if="page" class="commentaires">
    <h2 class="titre-section">{{ t('commentaires.titre', { n: page.total }) }}</h2>
    <ul class="commentaires__liste">
      <li v-for="commentaire in page.elements" :key="commentaire.id" class="commentaire">
        <Avatar :membre="commentaire.auteur" :taille="40" />
        <div class="flexible">
          <p class="commentaire__entete">
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: commentaire.auteur.pseudo } }" class="commentaire__auteur">@{{ commentaire.auteur.pseudo }}</RouterLink>
            <span class="texte-secondaire"> · {{ ilYA(commentaire.createdAt) }}</span>
          </p>
          <p class="commentaire__texte">{{ commentaire.contenu }}</p>
        </div>
        <button v-if="commentaire.peutSupprimer" type="button" class="bouton-icone" :aria-label="t('commentaires.supprimer')" @click="supprimer(commentaire)">
          <Icone nom="poubelle" :taille="20" />
        </button>
        <button v-else-if="commentaire.peutSignaler" type="button" class="bouton-icone" :aria-label="t('commentaires.signaler')" @click="signale = commentaire.id">
          <Icone nom="drapeau" :taille="20" />
        </button>
      </li>
    </ul>
    <p v-if="!page.total" class="texte-secondaire">{{ t('commentaires.aucun') }}</p>

    <form v-if="page.peutCommenter" class="formulaire" @submit.prevent="publier">
      <label for="nouveau-commentaire" class="champ__libelle">{{ t('commentaires.ajouter') }}</label>
      <textarea id="nouveau-commentaire" v-model="contenu" class="saisie" maxlength="1000" :aria-invalid="erreurs.contenu ? 'true' : undefined" />
      <p v-if="erreurs.contenu || erreur" class="champ__erreur">{{ erreurs.contenu || erreur }}</p>
      <button type="submit" class="bouton bouton--large" :disabled="enCours || !contenu.trim()"><Icone nom="commentaire" :taille="20" />{{ t('commentaires.publier') }}</button>
    </form>
    <p v-else-if="session.utilisateur && props.auteur" class="bandeau bandeau--info"><Icone nom="cadenas" />{{ t('commentaires.amisSeulement', { pseudo: props.auteur }) }}</p>

    <Signaler v-if="signale" :ouverte="Boolean(signale)" type="COMMENTAIRE" :cible-id="signale" @fermer="signale = null" />
  </section>
</template>

<style scoped>
.commentaires {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.commentaires__liste {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.commentaire {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.commentaire__entete {
  font-size: 14px;
}

.commentaire__auteur {
  font-weight: 700;
  color: var(--texte);
  text-decoration: none;
}

.commentaire__texte {
  margin-top: 2px;
  line-height: 1.45;
  overflow-wrap: anywhere;
}
</style>
