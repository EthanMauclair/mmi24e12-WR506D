<script setup>
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import { ilYA } from '@/utils/dates'

// Carte d'un look dans le fil ou sur un profil (maquette 14a) : auteur, quatre pièces, titre
const props = defineProps({
  look: { type: Object, required: true },
  sansAuteur: { type: Boolean, default: false },
})
const { t } = useI18n()
</script>

<template>
  <RouterLink :to="{ name: 'look', params: { id: props.look.id } }" class="carte-look">
    <div v-if="!props.sansAuteur" class="ligne">
      <Avatar :membre="props.look.createur" :taille="40" />
      <span class="flexible">
        <span class="carte-look__auteur">@{{ props.look.createur.pseudo }}</span>
        <span class="texte-petit">{{ ilYA(props.look.publieAt ?? props.look.createdAt) }}</span>
      </span>
    </div>
    <div class="carte-look__pieces">
      <Miniature v-for="article in props.look.articles.slice(0, 4)" :key="article.id" :photo="article.photo" :famille="article.famille" :graine="article.id" />
    </div>
    <div class="ligne ligne--espacee">
      <span class="carte-look__titre">{{ props.look.titre }}</span>
      <span class="carte-look__compteurs texte-secondaire">
        <span :aria-label="t('look.jaime', props.look.nbLikes)"><Icone nom="coeur" :taille="16" />{{ props.look.nbLikes }}</span>
        <span :aria-label="t('look.commentaires', props.look.nbCommentaires)"><Icone nom="commentaire" :taille="16" />{{ props.look.nbCommentaires }}</span>
      </span>
    </div>
  </RouterLink>
</template>

<style scoped>
.carte-look {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  background: var(--surface);
  border: 1px solid var(--separateur);
  border-radius: 16px;
  color: var(--texte);
  text-decoration: none;
}

.carte-look:hover {
  border-color: var(--bordure-champ);
}

.carte-look__auteur {
  display: block;
  font: 600 15px/1.3 var(--police);
}

.carte-look .texte-petit {
  display: block;
}

.carte-look__pieces {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 6px;
}

.carte-look__titre {
  font: 600 16px/1.3 var(--police);
}

.carte-look__compteurs {
  display: flex;
  gap: 12px;
}

.carte-look__compteurs span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
</style>
