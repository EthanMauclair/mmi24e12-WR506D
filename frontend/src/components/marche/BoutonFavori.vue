<script setup>
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Icone from '@/components/Icone.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'

// Garder une annonce en favori, ou l'enlever. Un visiteur est invité à se connecter.
const annonce = defineModel('annonce', { type: Object, required: true })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()

async function basculer() {
  if (!session.utilisateur) {
    router.push({ name: 'connexion', query: { redirection: `/annonces/${annonce.value.id}` } })
    return
  }
  await envoyer(async () => {
    const reponse = await api(`/annonces/${annonce.value.id}/favori`, { methode: annonce.value.favori ? 'DELETE' : 'PUT' })
    annonce.value = { ...annonce.value, ...reponse }
  })
}
</script>

<template>
  <div>
    <button type="button" class="bouton bouton--contour bouton--petit" :aria-pressed="annonce.favori" :disabled="enCours" @click="basculer">
      <Icone nom="coeur" :taille="18" :class="{ plein: annonce.favori }" />{{ t('favoris.nombre', annonce.nbFavoris) }}
    </button>
    <p v-if="erreur" class="texte-petit" role="alert">{{ erreur }}</p>
  </div>
</template>

<style scoped>
.plein {
  fill: currentColor;
}
</style>
