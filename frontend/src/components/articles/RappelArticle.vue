<script setup>
import Miniature from '@/components/Miniature.vue'

// Rappel de l'article concerné en tête d'un formulaire (prêter, mettre en vente)
defineProps({ article: { type: Object, required: true } })
</script>

<template>
  <div class="rappel carte">
    <Miniature :photo="article.photos?.[0]?.chemin ?? article.photo" :famille="article.categorie?.famille ?? article.famille" :graine="article.id" :taille="64" />
    <div class="flexible">
      <p class="rappel__titre">{{ article.titre }}</p>
      <p class="texte-secondaire">{{ article.categorie?.nom }}</p>
    </div>
  </div>
</template>

<style scoped>
.rappel {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px;
}

.rappel__titre {
  font-weight: 600;
  line-height: 1.3;
}
</style>
