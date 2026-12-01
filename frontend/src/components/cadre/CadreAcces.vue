<script setup>
import { useI18n } from 'vue-i18n'
import Icone from '@/components/Icone.vue'
import Illustration from '@/components/Illustration.vue'
import SelecteurLangue from '@/components/SelecteurLangue.vue'

/**
 * Écrans d'accès (maquettes 01, 02, D01, D02) : sur téléphone, la marque puis le formulaire ;
 * sur ordinateur, un panneau bordeaux à gauche (accroche et illustration) et le formulaire à droite.
 */
defineProps({
  titre: { type: String, required: true },
  sousTitre: { type: String, default: null },
})
const { t } = useI18n()
</script>

<template>
  <div class="acces">
    <aside class="acces__panneau">
      <span class="acces__marque"><Icone nom="cintre" :taille="32" />Penderie</span>
      <div>
        <p class="acces__accroche">{{ t('acces.accroche') }}</p>
        <p class="acces__texte">{{ t('acces.texte') }}</p>
      </div>
      <div class="acces__illustration"><Illustration /></div>
    </aside>
    <main class="acces__principal">
      <div class="acces__colonne">
        <div class="acces__haut">
          <span class="acces__marque acces__marque--mobile"><Icone nom="cintre" :taille="28" />Penderie</span>
          <SelecteurLangue />
        </div>
        <div>
          <h1 class="acces__titre">{{ titre }}</h1>
          <p v-if="sousTitre" class="acces__sous-titre">{{ sousTitre }}</p>
        </div>
        <slot />
      </div>
    </main>
  </div>
</template>

<style scoped>
.acces {
  min-height: 100dvh;
  display: flex;
  flex-wrap: wrap;
}

.acces__panneau {
  display: none;
}

.acces__principal {
  flex: 1 1 520px;
  display: flex;
  justify-content: center;
  padding: 28px 24px 32px;
}

.acces__colonne {
  width: 100%;
  max-width: 440px;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.acces__haut {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.acces__marque {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--primaire);
  font: 700 24px/1 var(--police);
}

.acces__titre {
  font: 700 28px/1.2 var(--police);
  letter-spacing: -0.01em;
}

.acces__sous-titre {
  margin-top: 8px;
  color: var(--texte-secondaire);
}

@media (min-width: 1024px) {
  .acces__panneau {
    flex: 1 1 520px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 32px;
    padding: 64px;
    background: var(--primaire);
    color: #fff;
  }

  .acces__panneau .acces__marque {
    color: #fff;
    font-size: 28px;
  }

  .acces__accroche {
    margin-bottom: 16px;
    font: 700 40px/1.2 var(--police);
    letter-spacing: -0.01em;
  }

  .acces__texte {
    max-width: 460px;
    font-size: 19px;
    line-height: 1.55;
    color: var(--primaire-pale);
  }

  .acces__illustration {
    max-width: 460px;
    padding: 20px;
    border-radius: 20px;
    background: var(--primaire-pale);
  }

  .acces__principal {
    align-items: center;
    padding: 48px;
  }

  .acces__marque--mobile {
    visibility: hidden;
  }
}
</style>
