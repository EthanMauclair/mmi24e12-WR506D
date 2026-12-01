<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import CadreAcces from '@/components/cadre/CadreAcces.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// Page ouverte depuis le lien de l'e-mail : /mot-de-passe/reinitialisation?jeton=…
const { t } = useI18n()
const route = useRoute()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const motDePasse = ref('')
const reussi = ref(false)

async function reinitialiser() {
  await envoyer(async () => {
    await api('/mot-de-passe/reinitialisation', { methode: 'POST', corps: { jeton: String(route.query.jeton ?? ''), motDePasse: motDePasse.value } })
    reussi.value = true
  })
}
</script>

<template>
  <CadreAcces :titre="t('motDePasse.nouveauTitre')">
    <template v-if="reussi">
      <p class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('motDePasse.change') }}</p>
      <RouterLink :to="{ name: 'connexion' }" class="bouton bouton--large">{{ t('connexion.bouton') }}</RouterLink>
    </template>
    <form v-else class="formulaire" novalidate @submit.prevent="reinitialiser">
      <p v-if="erreur || erreurs.jeton" class="bandeau bandeau--erreur" role="alert">{{ erreur || erreurs.jeton }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('motDePasse.nouveau')" :aide="t('inscription.aideMotDePasse')" :erreur="erreurs.motDePasse">
        <input v-bind="attributs" v-model="motDePasse" class="saisie" type="password" autocomplete="new-password" />
      </Champ>
      <button type="submit" class="bouton bouton--large" :disabled="enCours">{{ t('motDePasse.enregistrer') }}</button>
      <RouterLink v-if="erreurs.jeton" :to="{ name: 'motDePasseOublie' }" class="bouton bouton--contour bouton--large">{{ t('motDePasse.nouveauLien') }}</RouterLink>
    </form>
  </CadreAcces>
</template>
