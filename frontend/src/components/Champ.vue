<script setup>
import { useId } from 'vue'

/**
 * Champ de formulaire des maquettes : libellé au-dessus, aide et erreur en dessous, reliés au champ
 * (aria-describedby, aria-invalid). Le champ lui-même est passé dans le slot, qui reçoit ses attributs.
 */
const props = defineProps({
  libelle: { type: String, required: true },
  aide: { type: String, default: null },
  erreur: { type: String, default: null },
  facultatif: { type: String, default: null },
})

const id = useId()
const attributs = () => ({
  id,
  'aria-invalid': props.erreur ? 'true' : undefined,
  'aria-describedby': [props.aide ? `${id}-aide` : null, props.erreur ? `${id}-erreur` : null].filter(Boolean).join(' ') || undefined,
})
</script>

<template>
  <div class="champ">
    <label :for="id" class="champ__libelle">
      {{ props.libelle }}<span v-if="props.facultatif" class="champ__facultatif"> {{ props.facultatif }}</span>
    </label>
    <slot :attributs="attributs()" />
    <p v-if="props.aide" :id="`${id}-aide`" class="champ__aide">{{ props.aide }}</p>
    <p v-if="props.erreur" :id="`${id}-erreur`" class="champ__erreur">{{ props.erreur }}</p>
  </div>
</template>

<style scoped>
.champ__facultatif {
  font-weight: 400;
  color: var(--texte-secondaire);
}
</style>
