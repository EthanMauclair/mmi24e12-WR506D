<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'

// Maquette 05 : nom libre (une ville, une adresse ou un surnom), puis l'ajout guidé des premières pièces
const { t } = useI18n()
const router = useRouter()
const logements = useLogementsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const nom = ref('')

async function creer() {
  await envoyer(async () => {
    const logement = await api('/logements', { methode: 'POST', corps: { nom: nom.value.trim() } })
    logements.choisir(logement.id)
    router.push({ name: 'premiersPas', params: { id: logement.id } })
  })
}
</script>

<template>
  <div class="ecran-plein">
    <EnTete :titre="t('creationLogement.titre')" retour />
    <form class="page formulaire" novalidate @submit.prevent="creer">
      <h2 class="titre-page">{{ t('creationLogement.question') }}</h2>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('creationLogement.nom')" :aide="t('creationLogement.aide')" :erreur="erreurs.nom">
        <input v-bind="attributs" v-model="nom" class="saisie" maxlength="100" :placeholder="t('creationLogement.exemple')" />
      </Champ>
      <button type="submit" class="bouton bouton--large" :disabled="enCours || !nom.trim()">{{ t('commun.valider') }}</button>
    </form>
  </div>
</template>
