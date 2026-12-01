<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import PiecesLook from '@/components/looks/PiecesLook.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { formatDate } from '@/utils/dates'
import { lirePosition } from '@/utils/position'

// Maquettes 23a (météo), 23b (résultat), 23c (météo indisponible), 23d (pas assez d'articles)
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const generation = useEnvoi()
const sauvegarde = useEnvoi()

const meteo = ref(null)
const meteoIndisponible = ref(false)
const ville = ref(session.utilisateur.ville ?? '')
const changementVille = ref(!session.utilisateur.ville)
const proposition = ref(null)
const pasAssez = ref(false)
const titreOuvert = ref(false)
const titre = ref('')

async function chargerMeteo(parametres = '') {
  meteoIndisponible.value = false
  try {
    meteo.value = await api(`/meteo${parametres}`)
    ville.value = meteo.value.ville ?? ville.value
    changementVille.value = false
  } catch (e) {
    if (e.statut === 503) {
      meteoIndisponible.value = true
      changementVille.value = false
    } else {
      throw e
    }
  }
}

async function choisirVille() {
  await generation.envoyer(() => chargerMeteo(`?ville=${encodeURIComponent(ville.value.trim())}`))
}

async function maPosition() {
  await generation.envoyer(async () => {
    const position = await lirePosition()
    if (!position) {
      throw new Error(t('generateur.positionRefusee'))
    }
    await chargerMeteo(`?latitude=${position.lat}&longitude=${position.lon}`)
  })
}

async function generer() {
  pasAssez.value = false
  await generation.envoyer(async () => {
    try {
      proposition.value = await api('/looks/proposition')
      meteoIndisponible.value = proposition.value.meteoIndisponible
      if (proposition.value.meteo) {
        meteo.value = proposition.value.meteo
      }
    } catch (e) {
      if (e.statut === 422) {
        pasAssez.value = true
        proposition.value = null
        return
      }
      throw e
    }
  })
}

function ouvrirSauvegarde() {
  titre.value = t('generateur.titreParDefaut', { date: formatDate(new Date(), { day: 'numeric', month: 'long' }) })
  titreOuvert.value = true
}

async function sauvegarder() {
  await sauvegarde.envoyer(async () => {
    await api('/looks', { methode: 'POST', corps: { titre: titre.value.trim(), articleIds: proposition.value.articles.map((a) => a.id) } })
    router.push({ name: 'mesLooks' })
  })
}

onMounted(async () => {
  if (session.utilisateur.ville) {
    await chargerMeteo()
  }
})
</script>

<template>
  <div>
    <EnTete :titre="t('generateur.titre')" :retour="{ name: 'logement' }" />
    <div class="page colonne">
      <section v-if="!changementVille" class="meteo">
        <Icone :nom="meteoIndisponible ? 'nuageBarre' : meteo?.pluie ? 'nuage' : 'soleil'" :taille="40" />
        <div class="flexible">
          <p class="ligne meteo__ville"><Icone nom="lieu" :taille="18" />{{ ville || t('generateur.villeInconnue') }}</p>
          <template v-if="meteoIndisponible">
            <p class="meteo__temperature">{{ t('generateur.meteoIndisponible') }}</p>
          </template>
          <template v-else-if="meteo">
            <p class="meteo__temperature">{{ Math.round(meteo.temperature) }} °C</p>
            <p class="texte-secondaire">{{ t('generateur.aujourdhui', { libelle: meteo.libelle }) }}</p>
          </template>
        </div>
        <button type="button" class="lien" @click="changementVille = true">{{ t('generateur.changerVille') }}</button>
      </section>

      <form v-else class="formulaire carte carte--remplie" @submit.prevent="choisirVille">
        <h2 class="titre-section">{{ t('generateur.ouEsTu') }}</h2>
        <p v-if="generation.erreur.value" class="bandeau bandeau--erreur" role="alert">{{ generation.erreur.value }}</p>
        <Champ v-slot="{ attributs }" :libelle="t('generateur.ville')">
          <input v-bind="attributs" v-model="ville" class="saisie" autocomplete="address-level2" :placeholder="t('generateur.villeExemple')" />
        </Champ>
        <div class="actions actions--ligne">
          <button type="submit" class="bouton" :disabled="generation.enCours.value || !ville.trim()">{{ t('commun.valider') }}</button>
          <button type="button" class="bouton bouton--contour" :disabled="generation.enCours.value" @click="maPosition"><Icone nom="lieu" :taille="20" />{{ t('generateur.maPosition') }}</button>
        </div>
      </form>

      <p v-if="meteoIndisponible && !changementVille" class="bandeau bandeau--alerte"><Icone nom="nuageBarre" />{{ t('generateur.sansMeteo') }}</p>
      <p v-if="generation.erreur.value && !changementVille" class="bandeau bandeau--erreur" role="alert">{{ generation.erreur.value }}</p>

      <EtatVide v-if="pasAssez" icone="vetement" :titre="t('generateur.pasAssez')" :texte="t('generateur.pasAssezTexte')">
        <RouterLink :to="{ name: 'scan' }" class="bouton"><Icone nom="scan" :taille="20" />{{ t('generateur.scanner') }}</RouterLink>
      </EtatVide>

      <section v-if="proposition" class="pile">
        <h2 class="titre-section">{{ t('generateur.lookDuJour') }}</h2>
        <PiecesLook :articles="proposition.articles" />
      </section>

      <div class="actions">
        <button v-if="proposition" type="button" class="bouton bouton--large" @click="ouvrirSauvegarde"><Icone nom="crayon" :taille="20" />{{ t('generateur.sauvegarder') }}</button>
        <button type="button" class="bouton bouton--large" :class="{ 'bouton--contour': proposition }" :disabled="generation.enCours.value || changementVille" @click="generer">
          <Icone :nom="proposition ? 'actualiser' : 'cintre'" :taille="20" />{{ t(proposition ? 'generateur.autre' : 'generateur.generer') }}
        </button>
        <p v-if="!proposition" class="texte-secondaire texte-centre">{{ t('generateur.aide') }}</p>
      </div>
    </div>

    <Feuille :ouverte="titreOuvert" :titre="t('generateur.sauvegarder')" icone="cintre" @fermer="titreOuvert = false">
      <form class="formulaire" @submit.prevent="sauvegarder">
        <Champ v-slot="{ attributs }" :libelle="t('generateur.nomLook')" :erreur="sauvegarde.erreurs.value.titre || sauvegarde.erreur.value">
          <input v-bind="attributs" v-model="titre" class="saisie" maxlength="100" />
        </Champ>
        <button type="submit" class="bouton bouton--large" :disabled="sauvegarde.enCours.value || !titre.trim()">{{ t('commun.enregistrer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="titreOuvert = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>
  </div>
</template>

<style scoped>
.meteo {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
  border-radius: 16px;
  background: var(--primaire-pale);
  color: var(--primaire);
}

.meteo .flexible {
  color: var(--texte);
}

.meteo__ville {
  gap: 6px;
  font: 600 15px/1.3 var(--police);
}

.meteo__temperature {
  font: 700 28px/1.2 var(--police);
}

.meteo .lien {
  align-self: flex-start;
  min-height: 44px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 880px;
  }
}
</style>
