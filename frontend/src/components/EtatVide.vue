<script setup>
import Icone from '@/components/Icone.vue'

defineProps({
  icone: { type: String, default: 'info' },
  titre: { type: String, required: true },
  texte: { type: String, default: null },
})
</script>

<template>
  <section class="vide">
    <span class="vide__icone"><Icone :nom="icone" :taille="32" /></span>
    <h2 class="titre-section">{{ titre }}</h2>
    <p v-if="texte" class="texte-secondaire">{{ texte }}</p>
    <div v-if="$slots.default" class="vide__actions"><slot /></div>
  </section>
</template>

<style scoped>
.vide {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 32px 16px;
  text-align: center;
}

.vide__icone {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: var(--primaire-pale);
  color: var(--primaire);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 6px;
}

.vide .texte-secondaire {
  max-width: 420px;
  font-size: 15px;
}

.vide__actions {
  width: 100%;
  max-width: 360px;
  margin-top: 10px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
</style>
