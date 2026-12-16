<script setup>
import { computed } from 'vue'

// Barres horizontales : un nombre par ligne, toutes à la même échelle
const props = defineProps({
  titre: { type: String, required: true },
  // [{ cle, libelle, nombre }]
  lignes: { type: Array, required: true },
})
const maximum = computed(() => Math.max(1, ...props.lignes.map((l) => l.nombre)))
</script>

<template>
  <section class="carte carte--remplie">
    <h3 class="repartition__titre">{{ props.titre }}</h3>
    <ul class="barres">
      <li v-for="ligne in props.lignes" :key="ligne.cle" class="barre">
        <span class="barre__nom">{{ ligne.libelle }}</span>
        <span class="barre__piste" aria-hidden="true"><span v-if="ligne.nombre" class="barre__valeur" :style="{ width: `${(ligne.nombre / maximum) * 100}%` }" /></span>
        <span class="barre__nombre">{{ ligne.nombre }}</span>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.repartition__titre {
  margin-bottom: 12px;
  font: 600 15px/1.3 var(--police);
}

.barres {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.barre {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
}

.barre__nom {
  width: 112px;
  flex: none;
  line-height: 1.3;
}

.barre__piste {
  flex: 1;
  height: 14px;
}

.barre__valeur {
  display: block;
  height: 14px;
  border-radius: 0 4px 4px 0;
  background: var(--primaire);
}

.barre__nombre {
  width: 28px;
  text-align: right;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
</style>
