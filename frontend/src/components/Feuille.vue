<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Icone from '@/components/Icone.vue'

/**
 * Fenêtre de confirmation (maquettes 30c à 30e, 13b, 28c) : feuille en bas de l'écran sur téléphone,
 * fenêtre centrée sur ordinateur. Échap ou le voile ferment ; le focus revient sur le bouton d'origine.
 */
const props = defineProps({
  ouverte: { type: Boolean, required: true },
  titre: { type: String, required: true },
  icone: { type: String, default: null },
  danger: { type: Boolean, default: false },
})
const emit = defineEmits(['fermer'])

const boite = ref(null)
let origine = null

function surTouche(evenement) {
  if (evenement.key === 'Escape') {
    emit('fermer')
  }
}

watch(
  () => props.ouverte,
  async (ouverte) => {
    if (ouverte) {
      origine = document.activeElement
      document.addEventListener('keydown', surTouche)
      await nextTick()
      boite.value?.querySelector('input, textarea, select, button')?.focus()
    } else {
      document.removeEventListener('keydown', surTouche)
      origine?.focus?.()
    }
  },
)

onBeforeUnmount(() => document.removeEventListener('keydown', surTouche))
</script>

<template>
  <Teleport to="body">
    <div v-if="props.ouverte" class="voile" @click.self="emit('fermer')">
      <div ref="boite" class="feuille" role="dialog" aria-modal="true" aria-labelledby="titre-feuille">
        <div class="feuille__titre">
          <span v-if="props.icone" :class="props.danger ? 'feuille__icone--danger' : 'feuille__icone'"><Icone :nom="props.icone" :taille="28" /></span>
          <h2 id="titre-feuille">{{ props.titre }}</h2>
        </div>
        <slot />
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.voile {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: flex-end;
  background: var(--voile);
}

.feuille {
  width: 100%;
  max-height: 90dvh;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 24px 24px calc(24px + env(safe-area-inset-bottom));
  border-radius: 20px 20px 0 0;
  background: var(--surface);
  box-shadow: var(--ombre-feuille);
}

.feuille__titre {
  display: flex;
  align-items: center;
  gap: 12px;
}

.feuille__titre h2 {
  font: 700 22px/1.25 var(--police);
}

.feuille__icone {
  color: var(--primaire);
}

.feuille__icone--danger {
  color: var(--danger);
}

@media (min-width: 600px) {
  .voile {
    align-items: center;
    justify-content: center;
    padding: 24px;
  }

  .feuille {
    max-width: 520px;
    border-radius: 20px;
    padding: 28px;
  }
}
</style>
