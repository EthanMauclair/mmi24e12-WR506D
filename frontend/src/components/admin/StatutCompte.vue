<script setup>
import { useI18n } from 'vue-i18n'

// Actif (vert), Bloqué (orange), Banni (rouge)
defineProps({ statut: { type: String, required: true } })
const { t } = useI18n()
</script>

<template>
  <span class="badge" :class="`statut--${statut.toLowerCase()}`">{{ t(`admin.statuts.${statut}`) }}</span>
</template>

<style scoped>
.statut--actif {
  background: #d8ebdd;
  color: var(--succes);
}

.statut--bloque {
  background: var(--alerte-fond);
  color: var(--alerte);
}

.statut--banni {
  background: var(--danger-fond);
  color: #7a1a12;
}
</style>
