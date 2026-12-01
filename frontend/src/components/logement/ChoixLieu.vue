<script setup>
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Champ from '@/components/Champ.vue'

/**
 * Type d'une pièce ou d'un stockage (puces : Chambre, Salon… / Armoire, Commode…) et nom libre facultatif
 * (maquettes 06a et 06b). Le nom reprend celui du type tant qu'il n'a pas été modifié.
 */
const props = defineProps({
  types: { type: Array, required: true },
  typeId: { type: Number, default: null },
  nom: { type: String, default: '' },
  libelleNom: { type: String, required: true },
  aideNom: { type: String, default: null },
  erreurs: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['update:typeId', 'update:nom'])
const { t } = useI18n()

const nomDuType = (id) => props.types.find((type) => type.id === id)?.nom ?? ''

function choisir(id) {
  // Le nom suit le type tant que la personne ne l'a pas personnalisé
  if (!props.nom || props.nom === nomDuType(props.typeId)) {
    emit('update:nom', nomDuType(id))
  }
  emit('update:typeId', id)
}

const nomLocal = computed({ get: () => props.nom, set: (valeur) => emit('update:nom', valeur) })

watch(
  () => props.types,
  (types) => {
    if (!props.typeId && types.length) {
      choisir(types[0].id)
    }
  },
  { immediate: true },
)
</script>

<template>
  <div class="pile">
    <div class="types" role="group" :aria-label="t('lieux.type')">
      <button v-for="type in props.types" :key="type.id" type="button" class="puce" :aria-pressed="props.typeId === type.id" @click="choisir(type.id)">
        {{ type.nom }}
      </button>
    </div>
    <p v-if="props.erreurs.typeId" class="champ__erreur">{{ props.erreurs.typeId }}</p>
    <Champ v-slot="{ attributs }" :libelle="props.libelleNom" :aide="props.aideNom" :erreur="props.erreurs.nom">
      <input v-bind="attributs" v-model="nomLocal" class="saisie" maxlength="50" />
    </Champ>
  </div>
</template>

<style scoped>
.types {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
</style>
