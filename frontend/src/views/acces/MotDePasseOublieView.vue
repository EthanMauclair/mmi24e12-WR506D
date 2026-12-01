<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import CadreAcces from '@/components/cadre/CadreAcces.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// La réponse est toujours la même, qu'un compte existe ou non (contrat, section 1)
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const email = ref('')
const message = ref('')

async function demander() {
  await envoyer(async () => {
    message.value = (await api('/mot-de-passe/oubli', { methode: 'POST', corps: { email: email.value.trim() } })).message
  })
}
</script>

<template>
  <CadreAcces :titre="t('motDePasse.oubliTitre')" :sous-titre="t('motDePasse.oubliTexte')">
    <p v-if="message" class="bandeau bandeau--succes" role="status"><Icone nom="enveloppe" />{{ message }}</p>
    <form v-else class="formulaire" novalidate @submit.prevent="demander">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('champs.email')">
        <input v-bind="attributs" v-model="email" class="saisie" type="email" autocomplete="email" :placeholder="t('champs.emailExemple')" required />
      </Champ>
      <button type="submit" class="bouton bouton--large" :disabled="enCours || !email.trim()">{{ t('motDePasse.envoyerLien') }}</button>
    </form>
    <RouterLink :to="{ name: 'connexion' }" class="bouton bouton--contour bouton--large">{{ t('motDePasse.retourConnexion') }}</RouterLink>
  </CadreAcces>
</template>
