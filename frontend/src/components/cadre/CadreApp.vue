<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute } from 'vue-router'
import Icone from '@/components/Icone.vue'
import { useSessionStore } from '@/stores/session'

const { t } = useI18n()
const route = useRoute()
const session = useSessionStore()

// Les cinq entrées de la navigation principale (maquettes : Logement, Fil, Scan, Marché, Profil)
const entrees = computed(() => [
  { onglet: 'logement', nom: 'logement', icone: 'logement', libelle: t('nav.logement') },
  { onglet: 'fil', nom: 'fil', icone: 'fil', libelle: t('nav.fil') },
  { onglet: 'scan', nom: 'scan', icone: 'scan', libelle: t('nav.scan'), principal: true },
  { onglet: 'marche', nom: 'marche', icone: 'marche', libelle: t('nav.marche') },
  { onglet: 'profil', nom: 'profil', icone: 'profil', libelle: t('nav.profil') },
])

const ongletActif = computed(() => route.meta.onglet)
const nonLues = computed(() => session.utilisateur?.notificationsNonLues ?? 0)
// Un mineur en lecture seule ne peut pas scanner
const scanDesactive = computed(() => Boolean(session.utilisateur?.lectureSeule))
</script>

<template>
  <div class="cadre">
    <a href="#contenu" class="evitement">{{ t('nav.allerAuContenu') }}</a>

    <nav class="menu" :aria-label="t('nav.principale')">
      <RouterLink :to="{ name: 'logement' }" class="menu__marque">
        <Icone nom="cintre" :taille="28" />
        Penderie
      </RouterLink>
      <template v-for="entree in entrees" :key="entree.nom">
        <span v-if="entree.principal && scanDesactive" class="menu__scan menu__scan--desactive" aria-disabled="true">
          <Icone :nom="entree.icone" :taille="26" :epaisseur="2" />{{ entree.libelle }}
        </span>
        <RouterLink
          v-else
          :to="{ name: entree.nom }"
          :class="entree.principal ? 'menu__scan' : 'menu__lien'"
          :aria-current="ongletActif === entree.onglet ? 'page' : undefined"
        >
          <Icone :nom="entree.icone" :taille="entree.principal ? 26 : 24" :epaisseur="entree.principal ? 2 : 1.9" />
          {{ entree.libelle }}
          <span v-if="entree.onglet === 'profil' && nonLues > 0" class="menu__pastille">{{ nonLues }}</span>
        </RouterLink>
      </template>
      <span class="menu__espace" />
      <RouterLink v-if="session.utilisateur?.estAdmin" :to="{ name: 'admin' }" class="menu__lien">
        <Icone nom="bouclier" />{{ t('nav.backOffice') }}
      </RouterLink>
    </nav>

    <main id="contenu" class="cadre__contenu" tabindex="-1">
      <div class="cadre__colonne">
        <slot />
      </div>
    </main>

    <nav class="barre" :aria-label="t('nav.principale')">
      <template v-for="entree in entrees" :key="entree.nom">
        <span v-if="entree.principal && scanDesactive" class="barre__scan barre__scan--desactive" aria-disabled="true">
          <span class="barre__rond"><Icone :nom="entree.icone" :taille="30" :epaisseur="2" /></span>{{ entree.libelle }}
        </span>
        <RouterLink
          v-else-if="entree.principal"
          :to="{ name: entree.nom }"
          class="barre__scan"
          :aria-current="ongletActif === entree.onglet ? 'page' : undefined"
        >
          <span class="barre__rond"><Icone :nom="entree.icone" :taille="30" :epaisseur="2" /></span>{{ entree.libelle }}
        </RouterLink>
        <RouterLink v-else :to="{ name: entree.nom }" class="barre__lien" :aria-current="ongletActif === entree.onglet ? 'page' : undefined">
          <Icone :nom="entree.icone" :epaisseur="1.9" />
          {{ entree.libelle }}
          <span v-if="entree.onglet === 'profil' && nonLues > 0" class="barre__point" :aria-label="t('nav.notificationsNonLues', nonLues)" />
        </RouterLink>
      </template>
    </nav>
  </div>
</template>

<style scoped>
.cadre {
  min-height: 100dvh;
}

.evitement {
  position: absolute;
  left: -9999px;
}

.evitement:focus {
  left: 16px;
  top: 16px;
  z-index: 100;
  padding: 12px 16px;
  border-radius: 12px;
  background: var(--surface);
}

.menu {
  display: none;
}

.cadre__contenu {
  padding-bottom: calc(var(--hauteur-barre) + 16px + env(safe-area-inset-bottom));
}

.cadre__contenu:focus {
  outline: none;
}

.cadre__colonne {
  max-width: var(--largeur-colonne);
  margin: 0 auto;
}

/* Barre du bas : cinq entrées, le scan au centre en relief */
.barre {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 20;
  height: calc(var(--hauteur-barre) + env(safe-area-inset-bottom));
  padding: 0 6px calc(10px + env(safe-area-inset-bottom));
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  align-items: end;
  background: var(--surface);
  border-top: 1px solid var(--separateur);
}

.barre__lien {
  position: relative;
  min-height: 58px;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  color: var(--texte-secondaire);
  font: 600 12px/1.2 var(--police);
  text-decoration: none;
}

.barre__lien[aria-current='page'] {
  background: var(--primaire-pale);
  color: var(--primaire);
  font-weight: 700;
}

.barre__point {
  position: absolute;
  top: 6px;
  right: calc(50% - 18px);
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: var(--primaire);
  border: 2px solid var(--surface);
}

.barre__scan {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  margin-bottom: 2px;
  color: var(--primaire);
  font: 700 12px/1.2 var(--police);
  text-decoration: none;
}

.barre__rond {
  width: 64px;
  height: 64px;
  margin-top: -24px;
  border-radius: 50%;
  background: var(--primaire);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 0 0 4px var(--surface);
}

.barre__scan--desactive {
  color: #9a8f94;
}

.barre__scan--desactive .barre__rond {
  background: #c9bfc3;
}

/* Ordinateur : menu latéral de 264 px */
@media (min-width: 1024px) {
  .barre {
    display: none;
  }

  .cadre {
    display: flex;
  }

  .menu {
    position: sticky;
    top: 0;
    height: 100dvh;
    flex: 0 0 var(--largeur-menu);
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 28px 20px;
    background: var(--surface);
    border-right: 1px solid var(--separateur);
    overflow-y: auto;
  }

  .menu__marque {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 8px 24px;
    color: var(--primaire);
    font: 700 24px/1 var(--police);
    text-decoration: none;
  }

  .menu__lien {
    position: relative;
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 52px;
    padding: 0 16px;
    border-radius: 12px;
    color: var(--texte-secondaire);
    font: 600 16px/1.2 var(--police);
    text-decoration: none;
  }

  .menu__lien:hover {
    background: var(--fond);
  }

  .menu__lien[aria-current='page'] {
    background: var(--primaire-pale);
    color: var(--primaire);
    font-weight: 700;
  }

  .menu__pastille {
    margin-left: auto;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    border-radius: 11px;
    background: var(--primaire);
    color: #fff;
    font: 700 12px/22px var(--police);
    text-align: center;
  }

  .menu__scan {
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 64px;
    margin: 8px 0;
    padding: 0 18px;
    border-radius: 14px;
    background: var(--primaire);
    color: #fff;
    font: 700 17px/1.2 var(--police);
    text-decoration: none;
  }

  .menu__scan:hover {
    background: var(--primaire-survol);
  }

  .menu__scan--desactive {
    background: #c9bfc3;
  }

  .menu__espace {
    flex: 1;
  }

  .cadre__contenu {
    flex: 999 1 560px;
    min-width: 0;
    padding: 40px 48px 56px;
  }

  .cadre__colonne {
    max-width: var(--largeur-contenu);
    margin: 0;
  }
}
</style>
