<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import BadgeStatut from '@/components/BadgeStatut.vue'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'

// Ligne d'article (maquette 08) : miniature, nom, catégorie et badges, chevron
const props = defineProps({
  article: { type: Object, required: true },
  to: { type: [Object, String], default: null },
  // Texte à la place de la catégorie (ex. emplacement, prix)
  detail: { type: String, default: null },
  sansBadges: { type: Boolean, default: false },
})

const cible = computed(() => props.to ?? { name: 'article', params: { id: props.article.id } })
</script>

<template>
  <RouterLink :to="cible" class="vignette">
    <Miniature :photo="props.article.photo" :famille="props.article.famille" :graine="props.article.id" :taille="64" :alt="''" />
    <span class="vignette__textes">
      <span class="vignette__titre">{{ props.article.titre }}</span>
      <span class="vignette__detail">
        {{ props.detail ?? props.article.categorie?.nom }}
        <template v-if="!props.sansBadges">
          <BadgeStatut v-if="props.article.estPrive" type="PRIVE" />
          <BadgeStatut v-if="props.article.statut === 'EN_VENTE'" type="EN_VENTE" />
          <BadgeStatut v-if="props.article.statut === 'PRETE'" type="PRETE" />
        </template>
        <slot name="badges" />
      </span>
    </span>
    <slot name="fin">
      <Icone nom="chevron" class="vignette__chevron" />
    </slot>
  </RouterLink>
</template>

<style scoped>
.vignette {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 84px;
  padding: 10px;
  background: var(--surface);
  border: 1px solid var(--separateur);
  border-radius: 14px;
  color: var(--texte);
  text-decoration: none;
}

.vignette:hover {
  border-color: var(--bordure-champ);
}

.vignette__textes {
  flex: 1;
  min-width: 0;
}

.vignette__titre {
  display: block;
  font: 600 16px/1.3 var(--police);
  overflow-wrap: anywhere;
}

.vignette__detail {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 4px;
  font-size: 14px;
  line-height: 1.3;
  color: var(--texte-secondaire);
}

.vignette__chevron {
  color: var(--texte-secondaire);
}
</style>
