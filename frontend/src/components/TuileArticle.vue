<script setup>
import { RouterLink } from 'vue-router'
import Miniature from '@/components/Miniature.vue'

// Tuile de grille (profil, marché, fil) : grande miniature, puis le titre et une ligne de détail
const props = defineProps({
  to: { type: [Object, String], required: true },
  titre: { type: String, required: true },
  detail: { type: String, default: null },
  photo: { type: String, default: null },
  famille: { type: String, default: 'VETEMENT' },
  graine: { type: Number, default: 0 },
  mise: { type: String, default: null },
})
</script>

<template>
  <RouterLink :to="props.to" class="tuile-article">
    <div class="tuile-article__image">
      <Miniature :photo="props.photo" :famille="props.famille" :graine="props.graine" ratio="4 / 5" :arrondi="12" />
      <span v-if="$slots.badge" class="tuile-article__badge"><slot name="badge" /></span>
    </div>
    <span v-if="props.mise" class="tuile-article__mise">{{ props.mise }}</span>
    <span class="tuile-article__titre">{{ props.titre }}</span>
    <span v-if="props.detail" class="tuile-article__detail">{{ props.detail }}</span>
    <slot />
  </RouterLink>
</template>

<style scoped>
.tuile-article {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  color: var(--texte);
  text-decoration: none;
}

.tuile-article__image {
  position: relative;
  margin-bottom: 4px;
}

.tuile-article__badge {
  position: absolute;
  top: 8px;
  left: 8px;
}

.tuile-article__mise {
  font: 700 18px/1.2 var(--police);
}

.tuile-article__titre {
  font: 600 15px/1.3 var(--police);
  overflow-wrap: anywhere;
}

.tuile-article__detail {
  font-size: 13px;
  line-height: 1.35;
  color: var(--texte-secondaire);
}
</style>
