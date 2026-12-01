<script setup>
import { computed } from 'vue'

// Photo de profil, sinon les initiales sur fond rose pâle (maquettes)
const props = defineProps({
  membre: { type: Object, required: true },
  taille: { type: Number, default: 40 },
})

const initiales = computed(() => {
  const morceaux = (props.membre.pseudo ?? '?').split(/[._-]/).filter(Boolean)
  return ((morceaux[0]?.[0] ?? '') + (morceaux[1]?.[0] ?? morceaux[0]?.[1] ?? '')).toUpperCase()
})
</script>

<template>
  <span class="avatar" :style="{ width: `${props.taille}px`, height: `${props.taille}px`, fontSize: `${Math.round(props.taille / 3)}px` }" aria-hidden="true">
    <img v-if="props.membre.avatar" :src="props.membre.avatar" alt="" />
    <template v-else>{{ initiales }}</template>
  </span>
</template>

<style scoped>
.avatar {
  flex: none;
  border-radius: 50%;
  background: var(--primaire-pale);
  color: var(--primaire);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  overflow: hidden;
}

.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
