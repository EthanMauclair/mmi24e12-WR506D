<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'

/**
 * Courbe d'une seule série. Le survol, le toucher ou les flèches du clavier affichent la valeur d'un point ;
 * tous les chiffres sont aussi dans le tableau dépliable.
 */
const props = defineProps({
  titre: { type: String, required: true },
  // [{ libelle, valeur }] du plus ancien au plus récent
  points: { type: Array, required: true },
  format: { type: Function, default: null },
  vide: { type: String, required: true },
  // En-têtes du tableau
  colonnes: { type: Array, required: true },
})
const { t, n } = useI18n()
const idTitre = useId()

const HAUTEUR = 190
const MARGE = { haut: 14, droite: 14, bas: 26 }
const cadre = ref(null)
const largeur = ref(320)
const actif = ref(null)
let observateur = null

const formater = (valeur) => (props.format ?? n)(valeur)
const estVide = computed(() => props.points.every((p) => !p.valeur))

// Graduations rondes : 0, puis 2 à 4 paliers entiers
const graduations = computed(() => {
  const maximum = Math.max(1, ...props.points.map((p) => p.valeur))
  const brut = maximum / 4
  const puissance = 10 ** Math.floor(Math.log10(brut))
  const pas = Math.max(1, [1, 2, 5, 10].map((m) => m * puissance).find((p) => p >= brut))
  const liste = []
  for (let valeur = 0; valeur < maximum + pas; valeur += pas) {
    liste.push(valeur)
    if (valeur >= maximum) {
      break
    }
  }
  return liste
})
const margeGauche = computed(() => 10 + 8 * Math.max(...graduations.value.map((g) => formater(g).length)))
const x = (i) => margeGauche.value + (i * (largeur.value - margeGauche.value - MARGE.droite)) / Math.max(1, props.points.length - 1)
const y = (valeur) => HAUTEUR - MARGE.bas - (valeur * (HAUTEUR - MARGE.haut - MARGE.bas)) / graduations.value.at(-1)

const ligne = computed(() => props.points.map((p, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)} ${y(p.valeur).toFixed(1)}`).join(' '))
const aire = computed(() => `${ligne.value} L${x(props.points.length - 1).toFixed(1)} ${y(0)} L${x(0).toFixed(1)} ${y(0)} Z`)
const reperes = computed(() => {
  const dernier = props.points.length - 1
  return [
    { i: 0, ancre: 'start' },
    { i: Math.round(dernier / 2), ancre: 'middle' },
    { i: dernier, ancre: 'end' },
  ]
})
const bulle = computed(() => {
  if (actif.value === null || !props.points[actif.value]) {
    return null
  }
  const point = props.points[actif.value]
  return { ...point, x: x(actif.value), y: y(point.valeur), gauche: Math.min(Math.max(x(actif.value), 70), largeur.value - 70) }
})

function pointer(evenement) {
  const position = evenement.clientX - cadre.value.getBoundingClientRect().left
  const pas = (largeur.value - margeGauche.value - MARGE.droite) / Math.max(1, props.points.length - 1)
  actif.value = Math.min(props.points.length - 1, Math.max(0, Math.round((position - margeGauche.value) / pas)))
}

function clavier(evenement) {
  const dernier = props.points.length - 1
  const courant = actif.value ?? dernier
  const cible = { ArrowLeft: courant - 1, ArrowRight: courant + 1, Home: 0, End: dernier }[evenement.key]
  if (cible === undefined) {
    return
  }
  evenement.preventDefault()
  actif.value = Math.min(dernier, Math.max(0, cible))
}

onMounted(() => {
  observateur = new ResizeObserver(([entree]) => {
    largeur.value = Math.max(200, entree.contentRect.width)
  })
  observateur.observe(cadre.value)
})
onBeforeUnmount(() => observateur?.disconnect())
</script>

<template>
  <section class="carte carte--remplie courbe" :aria-labelledby="idTitre">
    <h3 :id="idTitre" class="courbe__titre">{{ props.titre }}</h3>
    <div
      ref="cadre"
      class="courbe__cadre"
      :tabindex="estVide ? undefined : 0"
      role="group"
      :aria-label="t('statistiques.courbeAide', { titre: props.titre })"
      @pointermove="pointer"
      @pointerdown="pointer"
      @pointerleave="actif = null"
      @focus="actif = props.points.length - 1"
      @blur="actif = null"
      @keydown="clavier"
    >
      <p v-if="estVide" class="courbe__vide texte-secondaire">{{ props.vide }}</p>
      <svg v-else :width="largeur" :height="HAUTEUR" aria-hidden="true">
        <g v-for="g in graduations" :key="g">
          <line :x1="margeGauche" :x2="largeur - MARGE.droite" :y1="y(g)" :y2="y(g)" class="courbe__grille" />
          <text :x="margeGauche - 8" :y="y(g) + 4" text-anchor="end" class="courbe__texte">{{ formater(g) }}</text>
        </g>
        <text v-for="r in reperes" :key="r.i" :x="x(r.i)" :y="HAUTEUR - 6" :text-anchor="r.ancre" class="courbe__texte">{{ props.points[r.i].libelle }}</text>
        <path :d="aire" class="courbe__aire" />
        <path :d="ligne" class="courbe__ligne" />
        <line v-if="bulle" :x1="bulle.x" :x2="bulle.x" :y1="MARGE.haut" :y2="HAUTEUR - MARGE.bas" class="courbe__curseur" />
        <circle :cx="bulle ? bulle.x : x(props.points.length - 1)" :cy="bulle ? bulle.y : y(props.points.at(-1).valeur)" r="5" class="courbe__point" />
      </svg>
      <p v-if="bulle && !estVide" class="courbe__bulle" :style="{ left: `${bulle.gauche}px` }" aria-live="polite">
        <strong>{{ formater(bulle.valeur) }}</strong> <span>{{ bulle.libelle }}</span>
      </p>
    </div>
    <details v-if="!estVide" class="courbe__details">
      <summary>{{ t('statistiques.voirChiffres') }}</summary>
      <table>
        <thead>
          <tr>
            <th scope="col">{{ props.colonnes[0] }}</th>
            <th scope="col">{{ props.colonnes[1] }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(point, i) in props.points" :key="i">
            <td>{{ point.libelle }}</td>
            <td>{{ formater(point.valeur) }}</td>
          </tr>
        </tbody>
      </table>
    </details>
  </section>
</template>

<style scoped>
.courbe {
  min-width: 0;
}

.courbe__titre {
  margin-bottom: 8px;
  font: 600 15px/1.3 var(--police);
}

.courbe__cadre {
  position: relative;
  min-height: 120px;
  touch-action: pan-y;
  border-radius: 8px;
}

.courbe__cadre svg {
  display: block;
  max-width: 100%;
}

.courbe__vide {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 120px;
  text-align: center;
}

.courbe__grille {
  stroke: var(--separateur);
  stroke-width: 1;
}

.courbe__texte {
  fill: var(--texte-secondaire);
  font: 500 12px/1 var(--police);
  font-variant-numeric: tabular-nums;
}

.courbe__ligne {
  fill: none;
  stroke: var(--primaire);
  stroke-width: 2;
  stroke-linejoin: round;
  stroke-linecap: round;
}

.courbe__aire {
  fill: var(--primaire);
  opacity: 0.1;
}

.courbe__curseur {
  stroke: var(--bordure-champ);
  stroke-width: 1;
}

.courbe__point {
  fill: var(--primaire);
  stroke: var(--surface);
  stroke-width: 2;
}

.courbe__bulle {
  position: absolute;
  top: -6px;
  transform: translateX(-50%);
  padding: 5px 10px;
  border-radius: 8px;
  background: var(--texte);
  color: #fff;
  font-size: 13px;
  line-height: 1.3;
  white-space: nowrap;
  pointer-events: none;
}

.courbe__details {
  margin-top: 6px;
  font-size: 14px;
}

.courbe__details summary {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  color: var(--primaire);
  font-weight: 600;
  cursor: pointer;
}

.courbe__details table {
  width: 100%;
  border-collapse: collapse;
}

.courbe__details th,
.courbe__details td {
  padding: 8px 4px;
  border-top: 1px solid var(--separateur);
  text-align: left;
}

.courbe__details th:last-child,
.courbe__details td:last-child {
  text-align: right;
  font-variant-numeric: tabular-nums;
}
</style>
