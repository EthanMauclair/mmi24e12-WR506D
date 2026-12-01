<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute } from 'vue-router'
import Icone from '@/components/Icone.vue'

const { t } = useI18n()
const route = useRoute()

// Navigation du back office (maquettes 30 à 32) : Accueil, Comptes, Listes, Signalements, Journal
const entrees = computed(() => [
  { onglet: 'accueil', nom: 'admin', icone: 'statistiques', court: t('admin.nav.accueil'), long: t('admin.nav.tableauDeBord') },
  { onglet: 'comptes', nom: 'adminComptes', icone: 'membres', court: t('admin.nav.comptes'), long: t('admin.nav.comptes') },
  { onglet: 'listes', nom: 'adminListes', icone: 'listes', court: t('admin.nav.listes'), long: t('admin.nav.listesFixes') },
  { onglet: 'signalements', nom: 'adminSignalements', icone: 'drapeau', court: t('admin.nav.signalements'), long: t('admin.nav.signalements') },
  { onglet: 'journal', nom: 'adminJournal', icone: 'journal', court: t('admin.nav.journal'), long: t('admin.nav.journalActions') },
])
</script>

<template>
  <div class="cadre">
    <nav class="menu" :aria-label="t('admin.nav.libelle')">
      <span class="menu__marque"><Icone nom="cintre" :taille="28" />Penderie</span>
      <span class="etiquette-admin menu__etiquette"><Icone nom="bouclier" :taille="14" :epaisseur="2.2" />{{ t('admin.administrateur') }}</span>
      <RouterLink
        v-for="entree in entrees"
        :key="entree.nom"
        :to="{ name: entree.nom }"
        class="menu__lien"
        :aria-current="route.meta.onglet === entree.onglet ? 'page' : undefined"
      >
        <Icone :nom="entree.icone" />{{ entree.long }}
      </RouterLink>
      <span class="menu__espace" />
      <RouterLink :to="{ name: 'logement' }" class="menu__lien menu__retour"><Icone nom="retour" />{{ t('admin.retourApplication') }}</RouterLink>
    </nav>

    <main class="cadre__contenu">
      <div class="cadre__colonne">
        <div class="entete-mobile">
          <RouterLink :to="{ name: 'logement' }" class="bouton-icone" :aria-label="t('admin.retourApplication')"><Icone nom="retour" /></RouterLink>
          <span class="etiquette-admin"><Icone nom="bouclier" :taille="14" :epaisseur="2.2" />{{ t('admin.administrateur') }}</span>
        </div>
        <slot />
      </div>
    </main>

    <nav class="barre" :aria-label="t('admin.nav.libelle')">
      <RouterLink
        v-for="entree in entrees"
        :key="entree.nom"
        :to="{ name: entree.nom }"
        class="barre__lien"
        :aria-current="route.meta.onglet === entree.onglet ? 'page' : undefined"
      >
        <Icone :nom="entree.icone" />{{ entree.court }}
      </RouterLink>
    </nav>
  </div>
</template>

<style scoped>
.cadre {
  min-height: 100dvh;
}

.menu {
  display: none;
}

.cadre__contenu {
  padding-bottom: calc(76px + 16px + env(safe-area-inset-bottom));
}

.cadre__colonne {
  max-width: var(--largeur-colonne);
  margin: 0 auto;
}

.entete-mobile {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px 0;
}

.barre {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 20;
  height: calc(76px + env(safe-area-inset-bottom));
  padding: 6px 6px calc(6px + env(safe-area-inset-bottom));
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 4px;
  background: var(--surface);
  border-top: 1px solid var(--separateur);
}

.barre__lien {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  border-radius: 12px;
  color: var(--texte-secondaire);
  font: 600 12px/1.2 var(--police);
  text-decoration: none;
  text-align: center;
}

.barre__lien[aria-current='page'] {
  background: var(--primaire-pale);
  color: var(--primaire);
  font-weight: 700;
}

@media (min-width: 1024px) {
  .barre,
  .entete-mobile {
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
  }

  .menu__marque {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 8px 8px;
    color: var(--primaire);
    font: 700 24px/1 var(--police);
  }

  .menu__etiquette {
    margin: 0 8px 20px;
  }

  .menu__lien {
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

  .menu__retour {
    color: var(--primaire);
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
