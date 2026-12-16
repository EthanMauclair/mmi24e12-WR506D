<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Icone from '@/components/Icone.vue'

/**
 * Un chiffre du tableau de bord, son évolution face à la période précédente et un détail facultatif.
 */
const props = defineProps({
  libelle: { type: String, required: true },
  icone: { type: String, default: null },
  // Valeur déjà mise en forme
  valeur: { type: String, required: true },
  // { valeur, precedent } ; rien n'est affiché si l'une des deux manque
  mesure: { type: Object, default: null },
  format: { type: Function, default: null },
  detail: { type: String, default: null },
  // true quand une hausse n'est ni bonne ni mauvaise (signalements, sanctions…)
  neutre: { type: Boolean, default: false },
})
const { t, n } = useI18n()

const ecart = computed(() => {
  const m = props.mesure
  return m && m.valeur !== null && m.precedent !== null ? Math.round((m.valeur - m.precedent) * 100) / 100 : null
})
const evolution = computed(() => {
  if (ecart.value === null) {
    return null
  }
  if (ecart.value === 0) {
    return { texte: t('statistiques.stable'), icone: null, classe: '' }
  }
  const nombre = (props.format ?? n)(Math.abs(ecart.value))
  const hausse = ecart.value > 0
  return {
    texte: `${hausse ? '+' : '−'}${nombre}`,
    icone: hausse ? 'hausse' : 'baisse',
    classe: props.neutre ? '' : hausse ? 'evolution--hausse' : 'evolution--baisse',
  }
})
</script>

<template>
  <div class="tuile">
    <p class="tuile__libelle"><Icone v-if="props.icone" :nom="props.icone" :taille="18" />{{ props.libelle }}</p>
    <p class="tuile__valeur indicateur__valeur">{{ props.valeur }}</p>
    <p v-if="evolution" class="evolution" :class="evolution.classe">
      <Icone v-if="evolution.icone" :nom="evolution.icone" :taille="14" :epaisseur="2.4" />{{ evolution.texte }}
      <span class="visuellement-cache">{{ t('statistiques.depuisPrecedente') }}</span>
    </p>
    <p v-if="props.detail" class="texte-petit">{{ props.detail }}</p>
    <slot />
  </div>
</template>

<style scoped>
.indicateur__valeur {
  font-size: 30px;
  overflow-wrap: anywhere;
}

.evolution {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font: 600 13px/1.3 var(--police);
  color: var(--texte-secondaire);
}

.evolution--hausse {
  color: var(--succes);
}

.evolution--baisse {
  color: var(--danger);
}

@media (min-width: 1024px) {
  .indicateur__valeur {
    font-size: 36px;
  }
}
</style>
