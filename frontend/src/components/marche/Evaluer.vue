<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Champ from '@/components/Champ.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// L'acheteur note le vendeur de 1 à 5 après une vente conclue
const props = defineProps({
  ouverte: { type: Boolean, required: true },
  annonce: { type: Object, required: true },
})
const emit = defineEmits(['fermer', 'evaluee'])
const { t } = useI18n()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const note = ref(0)
const commentaire = ref('')

async function valider() {
  await envoyer(async () => {
    emit('evaluee', await api(`/annonces/${props.annonce.id}/evaluation`, { methode: 'POST', corps: { note: note.value, commentaire: commentaire.value.trim() } }))
  })
}
</script>

<template>
  <Feuille :ouverte="props.ouverte" :titre="t('evaluations.evaluerTitre', { pseudo: props.annonce.vendeur.pseudo })" icone="etoile" @fermer="emit('fermer')">
    <form class="formulaire" @submit.prevent="valider">
      <fieldset class="note">
        <legend class="champ__libelle">{{ t('evaluations.note') }}</legend>
        <div class="note__etoiles">
          <label v-for="i in 5" :key="i" class="note__etoile">
            <input v-model="note" type="radio" name="note" :value="i" class="visuellement-cache" />
            <Icone nom="etoile" :taille="32" :class="{ pleine: i <= note }" />
            <span class="visuellement-cache">{{ t('evaluations.sur5', { note: i }) }}</span>
          </label>
        </div>
        <p v-if="erreurs.note" class="champ__erreur" role="alert">{{ erreurs.note }}</p>
      </fieldset>
      <Champ v-slot="{ attributs }" :libelle="t('evaluations.commentaire')" :facultatif="t('commun.facultatif')" :aide="t('evaluations.public')" :erreur="erreurs.commentaire">
        <textarea v-bind="attributs" v-model="commentaire" class="saisie" maxlength="500" :placeholder="t('evaluations.exemple')" />
      </Champ>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="submit" class="bouton bouton--large" :disabled="enCours || !note">{{ t('evaluations.publier') }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="emit('fermer')">{{ t('commun.annuler') }}</button>
    </form>
  </Feuille>
</template>

<style scoped>
.note {
  margin: 0;
  padding: 0;
  border: 0;
}

.note__etoiles {
  display: flex;
  gap: 4px;
  margin-top: 8px;
}

.note__etoile {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  color: var(--primaire);
  cursor: pointer;
}

.note__etoile:hover {
  background: var(--primaire-pale);
}

.note__etoile:has(input:focus-visible) {
  outline: 3px solid var(--primaire);
  outline-offset: -2px;
}

.pleine {
  fill: currentColor;
}
</style>
