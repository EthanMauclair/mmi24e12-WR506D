<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'

/**
 * S'abonner (compte public), Demander à suivre (compte privé), Demande envoyée, Abonné·e (se désabonner).
 * v-model:relation : AUCUN, EN_ATTENTE, ABONNE, AMI, MOI.
 */
const props = defineProps({
  membre: { type: Object, required: true },
  petit: { type: Boolean, default: false },
})
const relation = defineModel('relation', { type: String, required: true })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const enCours = ref(false)

async function basculer() {
  if (!session.utilisateur) {
    router.push({ name: 'connexion' })
    return
  }
  enCours.value = true
  try {
    if (relation.value === 'AUCUN') {
      relation.value = (await api(`/profils/${props.membre.pseudo}/abonnement`, { methode: 'POST' })).relation
    } else {
      await api(`/profils/${props.membre.pseudo}/abonnement`, { methode: 'DELETE' })
      relation.value = 'AUCUN'
    }
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <button
    v-if="relation !== 'MOI'"
    type="button"
    class="bouton"
    :class="{ 'bouton--contour': relation !== 'AUCUN', 'bouton--petit': props.petit }"
    :disabled="enCours"
    :aria-pressed="relation !== 'AUCUN'"
    @click="basculer"
  >
    <template v-if="relation === 'AUCUN'">{{ t(props.membre.estPrive ? 'abonnement.demander' : 'abonnement.suivre') }}</template>
    <template v-else-if="relation === 'EN_ATTENTE'">{{ t('abonnement.enAttente') }}</template>
    <template v-else>{{ t('abonnement.abonne') }}</template>
  </button>
</template>
