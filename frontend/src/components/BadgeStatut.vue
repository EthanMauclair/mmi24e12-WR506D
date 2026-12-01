<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Icone from '@/components/Icone.vue'

// Situation d'un article ou d'une annonce : privé, en vente, réservé, prêté, vendu…
const props = defineProps({
  type: { type: String, required: true },
})
const { t } = useI18n()

const STYLES = {
  PRIVE: { classe: '', icone: 'cadenas' },
  EN_VENTE: { classe: 'badge--vente', icone: 'etiquette' },
  RESERVEE: { classe: 'badge--reserve', icone: 'horloge' },
  PRETE: { classe: 'badge--prete', icone: 'pret' },
  VENDU: { classe: '', icone: 'coche' },
  VENDUE: { classe: '', icone: 'coche' },
  ACHETE: { classe: 'badge--vente', icone: 'coche' },
  RETARD: { classe: 'badge--retard', icone: 'alerte' },
  BROUILLON: { classe: '', icone: 'crayon' },
  PUBLIE: { classe: 'badge--vente', icone: 'publier' },
}
const style = computed(() => STYLES[props.type] ?? { classe: '', icone: null })
</script>

<template>
  <span class="badge" :class="style.classe">
    <Icone v-if="style.icone" :nom="style.icone" :taille="13" :epaisseur="2.2" />
    {{ t(`statuts.${props.type}`) }}
  </span>
</template>
