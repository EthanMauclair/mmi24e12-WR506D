<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Champ from '@/components/Champ.vue'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'

/**
 * Emplacement d'un article : logement, pièce (obligatoire), stockage (facultatif).
 * v-model : { pieceId, stockageId }.
 */
const props = defineProps({
  modelValue: { type: Object, required: true },
  erreurs: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['update:modelValue'])
const { t } = useI18n()
const logements = useLogementsStore()

const logementId = ref(null)
const detail = ref(null)
const pieces = computed(() => detail.value?.pieces ?? [])
const stockages = computed(() => pieces.value.find((p) => p.id === props.modelValue.pieceId)?.stockages ?? [])

async function chargerLogement(id) {
  detail.value = id ? await api(`/logements/${id}`) : null
}

function definir(changements) {
  emit('update:modelValue', { ...props.modelValue, ...changements })
}

watch(logementId, async (id, ancien) => {
  await chargerLogement(id)
  if (ancien !== null && ancien !== undefined) {
    definir({ pieceId: null, stockageId: null })
  }
})

onMounted(async () => {
  if (!logements.charge) {
    await logements.charger()
  }
  // Logement de la pièce déjà choisie (déplacement), sinon celui affiché sur l'onglet Logement
  logementId.value = props.modelValue.logementId ?? logements.actifId ?? logements.liste[0]?.id ?? null
})
</script>

<template>
  <div class="formulaire">
    <Champ v-slot="{ attributs }" :libelle="t('champs.logement')">
      <select v-bind="attributs" v-model="logementId" class="saisie">
        <option :value="null" disabled>{{ t('emplacement.choisirLogement') }}</option>
        <option v-for="logement in logements.liste" :key="logement.id" :value="logement.id">{{ logement.nom }}</option>
      </select>
    </Champ>
    <Champ v-slot="{ attributs }" :libelle="t('champs.piece')" :erreur="props.erreurs.pieceId">
      <select v-bind="attributs" :value="props.modelValue.pieceId" class="saisie" :disabled="!pieces.length" @change="definir({ pieceId: Number($event.target.value), stockageId: null })">
        <option :value="null" disabled :selected="!props.modelValue.pieceId">{{ pieces.length ? t('emplacement.choisirPiece') : t('emplacement.aucunePiece') }}</option>
        <option v-for="piece in pieces" :key="piece.id" :value="piece.id" :selected="piece.id === props.modelValue.pieceId">{{ piece.nom }}</option>
      </select>
    </Champ>
    <Champ v-slot="{ attributs }" :libelle="t('champs.stockage')" :facultatif="t('commun.facultatif')" :erreur="props.erreurs.stockageId">
      <select v-bind="attributs" class="saisie" :disabled="!props.modelValue.pieceId" @change="definir({ stockageId: $event.target.value ? Number($event.target.value) : null })">
        <option value="" :selected="!props.modelValue.stockageId">{{ t('emplacement.aucunStockage') }}</option>
        <option v-for="stockage in stockages" :key="stockage.id" :value="stockage.id" :selected="stockage.id === props.modelValue.stockageId">{{ stockage.nom }}</option>
      </select>
    </Champ>
  </div>
</template>
