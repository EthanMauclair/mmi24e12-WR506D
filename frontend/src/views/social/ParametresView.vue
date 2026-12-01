<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { LANGUES } from '@/i18n'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'
import { useSessionStore } from '@/stores/session'

// Maquettes 13a (paramètres) et 13b (suppression du compte, confirmée par le nom d'utilisateur)
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const logements = useLogementsStore()
const reglage = useEnvoi()
const suppression = useEnvoi()

const confirmationOuverte = ref(false)
const confirmation = ref('')

async function changer(corps) {
  await reglage.envoyer(async () => {
    session.definir(await api('/moi', { methode: 'PATCH', corps }))
  })
}

async function seDeconnecter() {
  await session.deconnexion()
  logements.oublier()
  router.replace({ name: 'connexion' })
}

async function supprimer() {
  await suppression.envoyer(async () => {
    await api('/moi', { methode: 'DELETE', corps: { confirmation: confirmation.value.trim() } })
    session.oublier()
    logements.oublier()
    router.replace({ name: 'connexion' })
  })
}
</script>

<template>
  <div>
    <EnTete :titre="t('parametres.titre')" :retour="{ name: 'profil' }" />
    <div class="page colonne">
      <p v-if="reglage.erreur.value" class="bandeau bandeau--erreur" role="alert">{{ reglage.erreur.value }}</p>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('parametres.confidentialite') }}</h2>
        <label class="choix-carte">
          <input type="radio" name="visibilite" :checked="!session.utilisateur.estPrive" @change="changer({ estPrive: false })" />
          <span class="flexible">
            <span class="texte-gras bloc">{{ t('parametres.public') }}</span>
            <span class="texte-secondaire">{{ t('parametres.publicTexte') }}</span>
          </span>
        </label>
        <label class="choix-carte">
          <input type="radio" name="visibilite" :checked="session.utilisateur.estPrive" @change="changer({ estPrive: true })" />
          <span class="flexible">
            <span class="texte-gras bloc">{{ t('parametres.prive') }}</span>
            <span class="texte-secondaire">{{ t('parametres.priveTexte') }}</span>
          </span>
        </label>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('parametres.langue') }}</h2>
        <p class="texte-secondaire">{{ t('parametres.langueTexte') }}</p>
        <div class="segments" role="group" :aria-label="t('parametres.langue')">
          <button v-for="langue in LANGUES" :key="langue.code" type="button" class="segment" :lang="langue.code" :aria-pressed="session.utilisateur.langue === langue.code" @click="changer({ langue: langue.code })">
            {{ langue.libelle }}
          </button>
        </div>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('parametres.profil') }}</h2>
        <RouterLink :to="{ name: 'modifierProfil' }" class="lien-ligne carte"><Icone nom="profil" />{{ t('parametres.modifierProfil') }}<Icone nom="chevron" class="gris" /></RouterLink>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('parametres.securite') }}</h2>
        <RouterLink :to="{ name: 'changerMotDePasse' }" class="lien-ligne carte"><Icone nom="cle" />{{ t('parametres.changerMotDePasse') }}<Icone nom="chevron" class="gris" /></RouterLink>
        <button type="button" class="lien-ligne carte" @click="seDeconnecter"><Icone nom="sortie" />{{ t('parametres.deconnexion') }}<Icone nom="chevron" class="gris" /></button>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section danger">{{ t('parametres.zoneSensible') }}</h2>
        <button type="button" class="bouton bouton--danger-contour bouton--large" @click="confirmationOuverte = true"><Icone nom="poubelle" :taille="20" />{{ t('parametres.supprimerCompte') }}</button>
      </section>
    </div>

    <Feuille :ouverte="confirmationOuverte" :titre="t('suppression.titre')" icone="alerte" danger @fermer="confirmationOuverte = false">
      <form class="formulaire" @submit.prevent="supprimer">
        <i18n-t keypath="suppression.texte" tag="p" scope="global">
          <template #definitive><strong>{{ t('suppression.definitive') }}</strong></template>
        </i18n-t>
        <ul class="effaces">
          <li v-for="n in 5" :key="n">{{ t(`suppression.efface${n}`) }}</li>
        </ul>
        <Champ v-slot="{ attributs }" :libelle="t('suppression.confirmation')" :erreur="suppression.erreurs.value.confirmation || suppression.erreur.value">
          <input v-bind="attributs" v-model="confirmation" class="saisie" autocapitalize="none" spellcheck="false" :placeholder="session.utilisateur.pseudo" />
        </Champ>
        <button type="submit" class="bouton bouton--danger bouton--large" :disabled="suppression.enCours.value || confirmation.trim() !== session.utilisateur.pseudo">{{ t('suppression.bouton') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="confirmationOuverte = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>
  </div>
</template>

<style scoped>
.bloc {
  display: block;
}

.gris {
  margin-left: auto;
  color: var(--texte-secondaire);
}

.danger {
  color: var(--danger);
}

.lien-ligne {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 56px;
  padding: 0 14px;
  color: var(--texte);
  font: 600 16px var(--police);
  text-decoration: none;
  text-align: left;
  cursor: pointer;
}

.effaces {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding-left: 20px;
  list-style: disc;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
