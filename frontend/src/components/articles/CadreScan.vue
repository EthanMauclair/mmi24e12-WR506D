<script setup>
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Icone from '@/components/Icone.vue'

/**
 * Mise en page commune des écrans de scan (maquettes 09a, 09b, D09a, D09b) :
 * sur téléphone, l'image de la caméra sur fond sombre et les commandes en dessous ;
 * sur ordinateur, la caméra à gauche et les commandes dans une colonne claire à droite.
 */
defineProps({
  consigne: { type: String, required: true },
  titre: { type: String, required: true },
})
const { t } = useI18n()
</script>

<template>
  <div class="scan">
    <h1 class="scan__titre">{{ titre }}</h1>
    <div class="scan__zone">
      <div class="scan__haut">
        <RouterLink :to="{ name: 'logement' }" class="scan__fermer" :aria-label="t('scan.fermer')"><Icone nom="croix" /></RouterLink>
        <p class="scan__consigne">{{ consigne }}</p>
      </div>
      <div class="scan__image">
        <slot name="image" />
      </div>
    </div>
    <div class="scan__colonne">
      <h2 class="scan__sous-titre">{{ t('scan.titreCourt') }}</h2>
      <p class="texte-secondaire scan__texte">{{ consigne }}</p>
      <div class="scan__commandes">
        <slot name="commandes" />
      </div>
    </div>
  </div>
</template>

<style scoped>
.scan {
  display: flex;
  flex-direction: column;
  min-height: calc(100dvh - var(--hauteur-barre) - env(safe-area-inset-bottom));
  background: #1e181b;
  color: #fff;
}

.scan__titre,
.scan__sous-titre,
.scan__texte {
  display: none;
}

.scan__zone {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.scan__haut {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
}

.scan__fermer {
  flex: none;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.16);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
}

.scan__consigne {
  flex: 1;
  font: 600 15px/1.4 var(--police);
}

.scan__image {
  position: relative;
  flex: 1;
  min-height: 280px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.scan__commandes {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18px;
  padding: 12px 24px 24px;
}

@media (min-width: 600px) {
  .scan {
    min-height: auto;
    margin: 24px;
    border-radius: 24px;
    overflow: hidden;
  }
}

@media (min-width: 1024px) {
  .scan {
    margin: 0;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 360px;
    grid-template-rows: auto 1fr;
    gap: 28px 32px;
    background: transparent;
    color: var(--texte);
    overflow: visible;
  }

  .scan__titre {
    display: block;
    grid-column: 1 / -1;
    font: 700 34px/1.2 var(--police);
    letter-spacing: -0.01em;
  }

  .scan__zone {
    min-height: 620px;
    border-radius: 24px;
    background: #1e181b;
    color: #fff;
    overflow: hidden;
  }

  .scan__haut {
    display: none;
  }

  .scan__colonne {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }

  .scan__sous-titre {
    display: block;
    font: 700 24px/1.25 var(--police);
  }

  .scan__texte {
    display: block;
    font-size: 17px;
    line-height: 1.5;
  }

  .scan__commandes {
    padding: 0;
    gap: 20px;
  }
}
</style>
