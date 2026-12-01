<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Icone from '@/components/Icone.vue'
import Illustration from '@/components/Illustration.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// Lien d'invitation (/invitation/:code) : demande à rejoindre, qu'un adulte du logement accepte
const props = defineProps({ code: { type: String, required: true } })
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const demande = ref(null)

async function demander() {
  await envoyer(async () => {
    demande.value = await api(`/invitations/lien/${props.code}`, { methode: 'POST' })
  })
}
</script>

<template>
  <div>
    <EnTete :titre="t('lienInvitation.titre')" :retour="{ name: 'logement' }" />
    <div class="page">
      <div class="illustration"><Illustration /></div>
      <template v-if="demande">
        <p class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('lienInvitation.envoyee', { logement: demande.logement.nom }) }}</p>
        <RouterLink :to="{ name: 'logement' }" class="bouton bouton--contour bouton--large">{{ t('lienInvitation.retour') }}</RouterLink>
      </template>
      <template v-else>
        <p>{{ t('lienInvitation.texte') }}</p>
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <button type="button" class="bouton bouton--large" :disabled="enCours" @click="demander">{{ t('lienInvitation.demander') }}</button>
      </template>
    </div>
  </div>
</template>

<style scoped>
.illustration {
  padding: 12px 16px;
  border-radius: 16px;
  background: var(--primaire-pale);
}

@media (min-width: 1024px) {
  .page {
    max-width: 640px;
  }
}
</style>
