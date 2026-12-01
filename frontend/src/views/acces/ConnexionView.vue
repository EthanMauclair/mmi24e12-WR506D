<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import CadreAcces from '@/components/cadre/CadreAcces.vue'
import { useEnvoi } from '@/composables/envoi'
import { useSessionStore } from '@/stores/session'

// Maquettes 02 et D02
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()

const email = ref('')
const motDePasse = ref('')

async function seConnecter() {
  await envoyer(async () => {
    await session.connexion(email.value.trim(), motDePasse.value)
    const redirection = route.query.redirection
    router.push(typeof redirection === 'string' && redirection.startsWith('/') ? redirection : { name: 'logement' })
  })
}
</script>

<template>
  <CadreAcces :titre="t('connexion.titre')" :sous-titre="t('connexion.sousTitre')">
    <form class="formulaire" novalidate @submit.prevent="seConnecter">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('champs.email')">
        <input v-bind="attributs" v-model="email" class="saisie" type="email" autocomplete="email" :placeholder="t('champs.emailExemple')" required />
      </Champ>
      <Champ v-slot="{ attributs }" :libelle="t('champs.motDePasse')">
        <input v-bind="attributs" v-model="motDePasse" class="saisie" type="password" autocomplete="current-password" :placeholder="t('connexion.motDePasseExemple')" required />
      </Champ>
      <div class="oubli">
        <RouterLink :to="{ name: 'motDePasseOublie' }" class="lien">{{ t('connexion.oubli') }}</RouterLink>
      </div>
      <button type="submit" class="bouton bouton--large" :disabled="enCours">{{ t(enCours ? 'connexion.enCours' : 'connexion.bouton') }}</button>
    </form>
    <p class="pied texte-secondaire">
      {{ t('connexion.pasDeCompte') }}
      <RouterLink :to="{ name: 'inscription' }" class="lien">{{ t('connexion.creerCompte') }}</RouterLink>
    </p>
  </CadreAcces>
</template>

<style scoped>
.oubli {
  display: flex;
  justify-content: flex-end;
  margin-top: -8px;
}

.oubli .lien {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  padding: 0 4px;
  font-size: 15px;
}

.pied {
  text-align: center;
  font-size: 15px;
}
</style>
