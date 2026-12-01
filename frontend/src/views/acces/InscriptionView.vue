<script setup>
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import CadreAcces from '@/components/cadre/CadreAcces.vue'
import { useEnvoi } from '@/composables/envoi'
import { useSessionStore } from '@/stores/session'
import { aujourdhui } from '@/utils/dates'

// Maquettes 01 et D01 : le compte est public par défaut ; un mineur demande ensuite son rattachement
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const formulaire = reactive({ prenom: '', email: '', dateNaissance: '', pseudo: '', motDePasse: '', conditionsAcceptees: false })

async function creer() {
  await envoyer(async () => {
    await session.inscription({ ...formulaire, email: formulaire.email.trim(), pseudo: formulaire.pseudo.trim().toLowerCase() })
    router.push({ name: session.utilisateur.estMineur ? 'rattachement' : 'logement' })
  })
}
</script>

<template>
  <CadreAcces :titre="t('inscription.titre')" :sous-titre="t('acces.texte')">
    <form class="formulaire" novalidate @submit.prevent="creer">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('champs.prenom')" :erreur="erreurs.prenom">
        <input v-bind="attributs" v-model="formulaire.prenom" class="saisie" autocomplete="given-name" :placeholder="t('inscription.prenomExemple')" />
      </Champ>
      <Champ v-slot="{ attributs }" :libelle="t('champs.email')" :erreur="erreurs.email">
        <input v-bind="attributs" v-model="formulaire.email" class="saisie" type="email" autocomplete="email" :placeholder="t('champs.emailExemple')" />
      </Champ>
      <Champ v-slot="{ attributs }" :libelle="t('champs.dateNaissance')" :aide="t('inscription.aideMineur')" :erreur="erreurs.dateNaissance">
        <input v-bind="attributs" v-model="formulaire.dateNaissance" class="saisie" type="date" :max="aujourdhui()" autocomplete="bday" />
      </Champ>
      <Champ v-slot="{ attributs }" :libelle="t('champs.pseudo')" :aide="t('inscription.aidePseudo')" :erreur="erreurs.pseudo">
        <input v-bind="attributs" v-model="formulaire.pseudo" class="saisie" autocomplete="username" autocapitalize="none" spellcheck="false" :placeholder="t('inscription.pseudoExemple')" />
      </Champ>
      <Champ v-slot="{ attributs }" :libelle="t('champs.motDePasse')" :aide="t('inscription.aideMotDePasse')" :erreur="erreurs.motDePasse">
        <input v-bind="attributs" v-model="formulaire.motDePasse" class="saisie" type="password" autocomplete="new-password" />
      </Champ>
      <div>
        <label class="case">
          <input v-model="formulaire.conditionsAcceptees" type="checkbox" :aria-invalid="erreurs.conditionsAcceptees ? 'true' : undefined" />
          <span>
            {{ t('inscription.accepte') }}
            <RouterLink :to="{ name: 'conditions' }" class="lien" target="_blank">{{ t('inscription.conditions') }}</RouterLink>
          </span>
        </label>
        <p v-if="erreurs.conditionsAcceptees" class="champ__erreur">{{ erreurs.conditionsAcceptees }}</p>
      </div>
      <button type="submit" class="bouton bouton--large" :disabled="enCours">{{ t(enCours ? 'inscription.enCours' : 'inscription.bouton') }}</button>
    </form>
    <p class="texte-secondaire texte-centre">
      {{ t('inscription.dejaUnCompte') }}
      <RouterLink :to="{ name: 'connexion' }" class="lien">{{ t('connexion.bouton') }}</RouterLink>
    </p>
  </CadreAcces>
</template>
