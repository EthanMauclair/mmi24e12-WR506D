<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import Feuille from '@/components/Feuille.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

/**
 * Bloquer (ou débloquer), bannir, supprimer un compte, chaque fois après confirmation
 * (maquettes 30c, 30d, 30e). Chaque action est inscrite au journal par l'API.
 */
const props = defineProps({ compte: { type: Object, required: true } })
const emit = defineEmits(['change', 'supprime'])
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const action = ref(null)

const ACTIONS = {
  bloquer: { chemin: (id) => `/admin/comptes/${id}/blocage`, methode: 'POST', icone: 'cadenas' },
  debloquer: { chemin: (id) => `/admin/comptes/${id}/blocage`, methode: 'DELETE', icone: 'cadenas' },
  bannir: { chemin: (id) => `/admin/comptes/${id}/bannissement`, methode: 'POST', icone: 'interdit' },
  supprimer: { chemin: (id) => `/admin/comptes/${id}`, methode: 'DELETE', icone: 'poubelle' },
}
const desactive = computed(() => props.compte.estAdmin)

async function confirmer() {
  const choisie = ACTIONS[action.value]
  await envoyer(async () => {
    const reponse = await api(choisie.chemin(props.compte.id), { methode: choisie.methode })
    if (action.value === 'supprimer') {
      emit('supprime')
    } else {
      emit('change', reponse)
    }
    action.value = null
  })
}
</script>

<template>
  <div class="actions-compte">
    <button v-if="props.compte.statut === 'BLOQUE'" type="button" class="bouton bouton--contour bouton--petit" :disabled="desactive" @click="action = 'debloquer'">{{ t('admin.comptes.debloquer') }}</button>
    <button v-else type="button" class="bouton bouton--contour bouton--petit" :disabled="desactive || props.compte.statut === 'BANNI'" @click="action = 'bloquer'">{{ t('admin.comptes.bloquer') }}</button>
    <button type="button" class="bouton bouton--contour bouton--petit" :disabled="desactive || props.compte.statut === 'BANNI'" @click="action = 'bannir'">{{ t('admin.comptes.bannir') }}</button>
    <button type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="desactive" @click="action = 'supprimer'">{{ t('commun.supprimer') }}</button>

    <Feuille
      :ouverte="Boolean(action)"
      :titre="action ? t(`admin.comptes.confirmer.${action}.titre`, { pseudo: props.compte.pseudo }) : ''"
      :icone="action ? ACTIONS[action].icone : null"
      :danger="action !== 'debloquer'"
      @fermer="action = null"
    >
      <p>{{ action ? t(`admin.comptes.confirmer.${action}.texte`) : '' }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="button" class="bouton bouton--large" :class="{ 'bouton--danger': action !== 'debloquer' }" :disabled="enCours" @click="confirmer">
        {{ action ? t(`admin.comptes.confirmer.${action}.bouton`) : '' }}
      </button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="action = null">{{ t('commun.annuler') }}</button>
    </Feuille>
  </div>
</template>

<style scoped>
.actions-compte {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.actions-compte .bouton {
  padding: 0 6px;
}
</style>
