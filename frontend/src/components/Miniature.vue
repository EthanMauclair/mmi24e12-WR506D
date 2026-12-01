<script setup>
import { computed } from 'vue'
import Icone from '@/components/Icone.vue'

// Fonds pastel des maquettes quand l'article n'a pas de photo
const PASTELS = ['#E9DCE2', '#DDE5E1', '#EADFCF', '#DCE1EC', '#E6E1EE', '#EFE4D8']
const ICONES = { VETEMENT: 'vetement', ACCESSOIRE: 'montre', LIVRE: 'livre', VINYLE: 'disque', AUTRE: 'etiquette' }

const props = defineProps({
  photo: { type: String, default: null },
  famille: { type: String, default: 'VETEMENT' },
  graine: { type: Number, default: 0 },
  // Largeur en px, ou null pour remplir le conteneur (avec ratio)
  taille: { type: Number, default: null },
  ratio: { type: String, default: '1 / 1' },
  arrondi: { type: Number, default: 10 },
  alt: { type: String, default: '' },
})

const style = computed(() => ({
  width: props.taille ? `${props.taille}px` : '100%',
  height: props.taille ? `${props.taille}px` : undefined,
  aspectRatio: props.taille ? undefined : props.ratio,
  borderRadius: `${props.arrondi}px`,
  background: PASTELS[Math.abs(props.graine) % PASTELS.length],
}))
const tailleIcone = computed(() => (props.taille ? Math.max(20, Math.round(props.taille * 0.4)) : 44))
</script>

<template>
  <div class="miniature" :style="style">
    <img v-if="props.photo" :src="props.photo" :alt="props.alt" loading="lazy" />
    <Icone v-else :nom="ICONES[props.famille] ?? 'etiquette'" :taille="tailleIcone" :epaisseur="1.6" />
  </div>
</template>

<style scoped>
.miniature {
  flex: none;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  color: var(--icone-vignette);
}

.miniature img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
