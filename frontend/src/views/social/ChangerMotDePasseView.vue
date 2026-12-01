<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'

// Le mot de passe actuel est demandé ; Symfony ferme ensuite la session ouverte avec l'ancien
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const actuel = ref('')
const nouveau = ref('')
const change = ref(false)

async function changer() {
  await envoyer(async () => {
    await api('/moi/mot-de-passe', { methode: 'PUT', corps: { actuel: actuel.value, nouveau: nouveau.value } })
    change.value = true
    session.oublier()
  })
}
</script>

<template>
  <div>
    <EnTete :titre="t('parametres.changerMotDePasse')" :retour="{ name: 'parametres' }" />
    <div class="page colonne">
      <template v-if="change">
        <p class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('motDePasse.changeReconnexion') }}</p>
        <button type="button" class="bouton bouton--large" @click="router.replace({ name: 'connexion' })">{{ t('connexion.bouton') }}</button>
      </template>
      <form v-else class="formulaire" novalidate @submit.prevent="changer">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <Champ v-slot="{ attributs }" :libelle="t('motDePasse.actuel')" :erreur="erreurs.actuel">
          <input v-bind="attributs" v-model="actuel" class="saisie" type="password" autocomplete="current-password" />
        </Champ>
        <Champ v-slot="{ attributs }" :libelle="t('motDePasse.nouveau')" :aide="t('inscription.aideMotDePasse')" :erreur="erreurs.nouveau">
          <input v-bind="attributs" v-model="nouveau" class="saisie" type="password" autocomplete="new-password" />
        </Champ>
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !actuel || !nouveau">{{ t('motDePasse.enregistrer') }}</button>
      </form>
    </div>
  </div>
</template>

<style scoped>
@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
