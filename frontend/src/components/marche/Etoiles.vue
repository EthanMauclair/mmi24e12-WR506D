<script setup>
import { useI18n } from 'vue-i18n'
import Icone from '@/components/Icone.vue'

// Note sur 5 : les étoiles se remplissent en proportion (4,5 remplit la moitié de la cinquième)
const props = defineProps({
  note: { type: Number, required: true },
  taille: { type: Number, default: 16 },
})
const { t, n } = useI18n()
</script>

<template>
  <span class="etoiles" role="img" :aria-label="t('evaluations.sur5', { note: n(props.note) })">
    <span class="etoiles__rang"><Icone v-for="i in 5" :key="i" nom="etoile" :taille="props.taille" /></span>
    <span class="etoiles__rang etoiles__rang--pleines" :style="{ width: `${(props.note / 5) * 100}%` }"><Icone v-for="i in 5" :key="i" nom="etoile" :taille="props.taille" /></span>
  </span>
</template>

<style scoped>
.etoiles {
  position: relative;
  display: inline-flex;
  align-self: flex-start;
  color: var(--primaire);
}

.etoiles__rang {
  display: inline-flex;
}

.etoiles__rang--pleines {
  position: absolute;
  inset: 0 auto 0 0;
  overflow: hidden;
}

.etoiles__rang--pleines > svg {
  fill: currentColor;
}
</style>
