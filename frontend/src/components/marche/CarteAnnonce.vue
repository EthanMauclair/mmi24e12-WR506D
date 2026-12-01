<script setup>
import { RouterLink } from 'vue-router'
import BadgeStatut from '@/components/BadgeStatut.vue'
import Miniature from '@/components/Miniature.vue'
import { formatPrix } from '@/utils/prix'

// Annonce en ligne (maquettes 19a, 19b, 20) : miniature, titre, prix, situation, puis les actions
const props = defineProps({
  annonce: { type: Object, required: true },
  detail: { type: String, default: null },
  badge: { type: String, default: null },
})
</script>

<template>
  <div class="carte-annonce carte">
    <RouterLink :to="{ name: 'annonce', params: { id: props.annonce.id } }" class="carte-annonce__haut">
      <Miniature :photo="props.annonce.article.photo" :famille="props.annonce.article.famille" :graine="props.annonce.article.id" :taille="64" />
      <span class="flexible">
        <span class="carte-annonce__titre">{{ props.annonce.article.titre }}</span>
        <span class="carte-annonce__prix">{{ formatPrix(props.annonce.prix) }}</span>
        <span v-if="props.detail" class="texte-petit bloc">{{ props.detail }}</span>
      </span>
      <BadgeStatut :type="props.badge ?? props.annonce.statut" />
    </RouterLink>
    <div v-if="$slots.default" class="carte-annonce__actions"><slot /></div>
  </div>
</template>

<style scoped>
.carte-annonce {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 12px;
}

.carte-annonce__haut {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--texte);
  text-decoration: none;
}

.carte-annonce__titre {
  display: block;
  font: 600 16px/1.3 var(--police);
}

.carte-annonce__prix {
  display: block;
  font: 700 16px/1.4 var(--police);
}

.bloc {
  display: block;
  margin-top: 2px;
}

.carte-annonce__actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

@media (min-width: 1024px) {
  .carte-annonce__actions {
    flex-direction: row;
  }

  .carte-annonce__actions > * {
    flex: 1;
  }
}
</style>
