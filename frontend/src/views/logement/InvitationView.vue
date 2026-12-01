<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'
import { useSessionStore } from '@/stores/session'

// Maquette 28b : invitation reçue
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const logements = useLogementsStore()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()
const invitation = ref(null)
const introuvable = ref(false)

async function repondre(accepter) {
  await envoyer(async () => {
    await api(accepter ? `/invitations/${props.id}/acceptation` : `/invitations/${props.id}`, { methode: accepter ? 'POST' : 'DELETE' })
    if (accepter) {
      await logements.charger()
      logements.choisir(invitation.value.logement.id)
    }
    await session.rafraichir()
    router.replace({ name: accepter ? 'logement' : 'notifications' })
  })
}

onMounted(async () => {
  try {
    invitation.value = await api(`/invitations/${props.id}`)
  } catch {
    introuvable.value = true
  }
})
</script>

<template>
  <div>
    <EnTete :titre="t('invitation.titre')" retour />
    <EtatVide v-if="introuvable" icone="enveloppe" :titre="t('invitation.introuvable')" :texte="t('invitation.introuvableTexte')" />
    <div v-else-if="invitation" class="page">
      <section class="carte carte--remplie invitation">
        <Avatar v-if="invitation.auteur" :membre="invitation.auteur" :taille="64" />
        <p>
          <strong>@{{ invitation.auteur?.pseudo ?? invitation.membre.pseudo }}</strong>
          {{ t(invitation.type === 'DEMANDE' ? 'invitation.demandeTexte' : 'invitation.texte') }}
        </p>
        <p class="invitation__logement"><Icone nom="logement" />{{ invitation.logement.nom }}</p>
      </section>
      <p class="bandeau bandeau--info"><Icone nom="info" />{{ t('invitation.consequence') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div class="actions actions--ligne">
        <button type="button" class="bouton" :disabled="enCours" @click="repondre(true)"><Icone nom="coche" :taille="20" />{{ t('invitation.accepter') }}</button>
        <button type="button" class="bouton bouton--contour" :disabled="enCours" @click="repondre(false)">{{ t('commun.refuser') }}</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.invitation {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  text-align: center;
  padding: 24px;
}

.invitation__logement {
  display: flex;
  align-items: center;
  gap: 8px;
  font: 700 22px/1.25 var(--police);
  color: var(--primaire);
}

@media (min-width: 1024px) {
  .page {
    max-width: 640px;
  }
}
</style>
