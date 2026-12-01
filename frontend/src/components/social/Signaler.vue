<script setup>
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Champ from '@/components/Champ.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// Signaler un profil, un look publié, une annonce ou un commentaire, avec un motif (contrat, section 7)
const props = defineProps({
  ouverte: { type: Boolean, required: true },
  type: { type: String, required: true },
  cibleId: { type: Number, required: true },
})
const emit = defineEmits(['fermer'])
const { t } = useI18n()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const MOTIFS = ['CONTENU_INAPPROPRIE', 'HARCELEMENT', 'ARNAQUE', 'SPAM', 'AUTRE']
const motif = ref(null)
const precision = ref('')
const merci = ref('')

watch(
  () => props.ouverte,
  (ouverte) => {
    if (ouverte) {
      motif.value = null
      precision.value = ''
      merci.value = ''
    }
  },
)

async function signaler() {
  await envoyer(async () => {
    const reponse = await api('/signalements', {
      methode: 'POST',
      corps: { cibleType: props.type, cibleId: props.cibleId, motif: motif.value, precision: precision.value.trim() || null },
    })
    merci.value = reponse.message
  })
}
</script>

<template>
  <Feuille :ouverte="props.ouverte" :titre="t(`signaler.titre.${props.type}`)" icone="drapeau" @fermer="emit('fermer')">
    <template v-if="merci">
      <p class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ merci }}</p>
      <button type="button" class="bouton bouton--large" @click="emit('fermer')">{{ t('commun.fermer') }}</button>
    </template>
    <form v-else class="formulaire" @submit.prevent="signaler">
      <p class="texte-secondaire">{{ t('signaler.texte') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <fieldset class="motifs">
        <legend class="champ__libelle">{{ t('signaler.motif') }}</legend>
        <label v-for="m in MOTIFS" :key="m" class="choix-carte">
          <input v-model="motif" type="radio" name="motif" :value="m" />
          <span>{{ t(`motifs.${m}`) }}</span>
        </label>
      </fieldset>
      <p v-if="erreurs.motif" class="champ__erreur">{{ erreurs.motif }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('signaler.precision')" :facultatif="t('commun.facultatif')">
        <textarea v-bind="attributs" v-model="precision" class="saisie" maxlength="500" />
      </Champ>
      <button type="submit" class="bouton bouton--large" :disabled="enCours || !motif">{{ t('signaler.envoyer') }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="emit('fermer')">{{ t('commun.annuler') }}</button>
    </form>
  </Feuille>
</template>

<style scoped>
.motifs {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  border: 0;
}

.motifs legend {
  margin-bottom: 8px;
}
</style>
