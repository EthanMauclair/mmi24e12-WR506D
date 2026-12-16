<script setup>
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Icone from '@/components/Icone.vue'

/**
 * En-tête d'écran, comme les maquettes :
 * - téléphone : flèche de retour et titre de 18 px, ou surtitre et grand titre sur les écrans principaux ;
 * - ordinateur : lien « Retour », titre de 34 px et actions à droite.
 */
const props = defineProps({
  titre: { type: String, required: true },
  surtitre: { type: String, default: null },
  sousTitre: { type: String, default: null },
  // Route de retour ; true (ou l'attribut seul : <EnTete retour />) pour revenir à la page précédente.
  // Boolean doit rester avant String, sinon Vue lit l'attribut seul comme une chaîne vide.
  retour: { type: [Boolean, Object, String], default: null },
})

const { t } = useI18n()
const router = useRouter()

function revenir() {
  if (window.history.state?.back) {
    router.back()
  } else {
    router.push({ name: 'logement' })
  }
}
</script>

<template>
  <header class="entete" :class="{ 'entete--retour': props.retour }">
    <div class="entete__ligne">
      <template v-if="props.retour">
        <RouterLink v-if="props.retour !== true" :to="props.retour" class="bouton-icone entete__fleche" :aria-label="t('commun.retour')">
          <Icone nom="retour" />
        </RouterLink>
        <button v-else type="button" class="bouton-icone entete__fleche" :aria-label="t('commun.retour')" @click="revenir">
          <Icone nom="retour" />
        </button>
      </template>
      <div class="entete__textes">
        <template v-if="props.retour">
          <RouterLink v-if="props.retour !== true" :to="props.retour" class="entete__retour">
            <Icone nom="retour" :taille="20" />{{ t('commun.retour') }}
          </RouterLink>
          <button v-else type="button" class="entete__retour" @click="revenir"><Icone nom="retour" :taille="20" />{{ t('commun.retour') }}</button>
        </template>
        <p v-if="props.surtitre" class="surtitre">{{ props.surtitre }}</p>
        <h1 class="entete__titre">
          <slot name="titre">{{ props.titre }}</slot>
        </h1>
      </div>
      <div v-if="$slots.actions" class="entete__actions">
        <slot name="actions" />
      </div>
    </div>
    <p v-if="props.sousTitre" class="entete__sous-titre">{{ props.sousTitre }}</p>
  </header>
</template>

<style scoped>
.entete {
  padding: 20px 24px 8px;
}

.entete__ligne {
  display: flex;
  align-items: center;
  gap: 8px;
}

.entete__textes {
  flex: 1;
  min-width: 0;
}

.entete__titre {
  font: 700 24px/1.2 var(--police);
  letter-spacing: -0.01em;
  overflow-wrap: anywhere;
}

.entete__actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.entete__retour {
  display: none;
}

.entete__sous-titre {
  margin-top: 4px;
  font-size: 14px;
  line-height: 1.4;
  color: var(--texte-secondaire);
}

/* Écran secondaire sur téléphone : flèche et titre de 18 px */
.entete--retour {
  padding: 8px 8px 4px;
}

.entete--retour .entete__ligne {
  min-height: 52px;
  gap: 4px;
}

.entete--retour .entete__titre {
  font-size: 18px;
  line-height: 1.3;
  letter-spacing: 0;
}

.entete--retour .entete__actions {
  padding-right: 8px;
}

.entete--retour .entete__sous-titre {
  padding: 0 16px 8px;
}

@media (min-width: 1024px) {
  .entete,
  .entete--retour {
    padding: 0 0 28px;
  }

  .entete__ligne,
  .entete--retour .entete__ligne {
    align-items: flex-end;
    gap: 20px;
    flex-wrap: wrap;
  }

  .entete__fleche {
    display: none;
  }

  .entete__retour {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 44px;
    margin-bottom: 4px;
    padding: 0;
    border: 0;
    background: none;
    color: var(--primaire);
    font: 600 15px/1.2 var(--police);
    text-decoration: none;
    cursor: pointer;
  }

  .entete__titre,
  .entete--retour .entete__titre {
    font-size: 34px;
    line-height: 1.2;
    letter-spacing: -0.01em;
  }

  .entete--retour .entete__actions {
    padding-right: 0;
  }

  .entete__actions {
    gap: 12px;
    flex-wrap: wrap;
  }

  .entete__sous-titre,
  .entete--retour .entete__sous-titre {
    padding: 0;
    margin-top: 8px;
    font-size: 15px;
  }
}
</style>
