<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'

// Maquettes 28c (un autre adulte reste) et 28d (seul adulte : « Supprimer le logement », même demande à l'API)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const logements = useLogementsStore()
const { enCours, erreur, envoyer } = useEnvoi()

const logement = ref(null)
const compris = ref(false)
const seulAdulte = computed(() => logement.value?.estAdulte && logement.value.membres.filter((m) => m.role === 'ADULTE').length === 1)

async function confirmer() {
  await envoyer(async () => {
    await api(`/logements/${props.id}/membres/moi`, { methode: 'DELETE', corps: { confirmation: true } })
    await logements.charger()
    router.replace({ name: 'logement' })
  })
}

onMounted(async () => {
  logement.value = await api(`/logements/${props.id}`)
})
</script>

<template>
  <div>
    <EnTete :titre="t(seulAdulte ? 'quitter.supprimer' : 'quitter.quitter')" :retour="{ name: 'membresLogement', params: { id: props.id } }" />
    <div v-if="logement" class="page">
      <div class="pile">
        <div class="ligne alerte">
          <Icone nom="alerte" :taille="28" />
          <h2 class="titre-page">{{ t(seulAdulte ? 'quitter.supprimerQuestion' : 'quitter.quitterQuestion', { nom: logement.nom }) }}</h2>
        </div>
        <p class="texte-gras">{{ t(seulAdulte ? 'quitter.definitifSeul' : 'quitter.definitif') }}</p>
        <ul class="consequences">
          <li>{{ t(seulAdulte ? 'quitter.tousArticles' : 'quitter.mesArticles') }}</li>
          <li>{{ t(seulAdulte ? 'quitter.mineursSupprimes' : 'quitter.dernierAdulte') }}</li>
        </ul>
      </div>
      <label class="case carte carte--remplie">
        <input v-model="compris" type="checkbox" />
        <span>{{ t(seulAdulte ? 'quitter.comprisSeul' : 'quitter.compris') }}</span>
      </label>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div class="actions actions--ligne">
        <button type="button" class="bouton bouton--danger" :disabled="!compris || enCours" @click="confirmer">
          <Icone :nom="seulAdulte ? 'poubelle' : 'sortie'" :taille="20" />{{ t(seulAdulte ? 'quitter.supprimer' : 'quitter.quitter') }}
        </button>
        <RouterLink :to="{ name: 'membresLogement', params: { id: props.id } }" class="bouton bouton--contour">{{ t('commun.annuler') }}</RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.alerte {
  color: var(--danger);
  align-items: flex-start;
}

.alerte .titre-page {
  color: var(--texte);
}

.consequences {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding-left: 20px;
  list-style: disc;
  line-height: 1.5;
}

@media (min-width: 1024px) {
  .page {
    max-width: 720px;
  }
}
</style>
