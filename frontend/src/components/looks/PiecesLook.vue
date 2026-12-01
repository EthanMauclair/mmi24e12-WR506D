<script setup>
import { RouterLink } from 'vue-router'
import Miniature from '@/components/Miniature.vue'

// Pièces d'un look en grille de deux colonnes (maquettes 23b et 25a), chacune menant à sa fiche
defineProps({ articles: { type: Array, required: true } })
</script>

<template>
  <ul class="pieces">
    <li v-for="article in articles" :key="article.id">
      <RouterLink :to="{ name: 'article', params: { id: article.id } }" class="piece">
        <Miniature :photo="article.photo" :famille="article.famille" :graine="article.id" :arrondi="12" />
        <span class="piece__titre">{{ article.titre }}</span>
        <span class="texte-petit">{{ article.categorie.nom }}</span>
      </RouterLink>
    </li>
  </ul>
</template>

<style scoped>
.pieces {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.piece {
  display: flex;
  flex-direction: column;
  gap: 6px;
  color: var(--texte);
  text-decoration: none;
}

.piece__titre {
  font: 600 15px/1.3 var(--police);
  text-decoration: underline;
  text-decoration-color: var(--primaire);
  text-underline-offset: 2px;
}

@media (min-width: 1024px) {
  .pieces {
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
  }
}
</style>
