<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'

// Maquettes 03a (demande) et 03b (en attente, lecture seule)
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const rattachement = computed(() => session.utilisateur?.rattachement)
const modification = ref(false)
const pseudo = ref('')
const confirmerAnnulation = ref(false)
const enAttente = computed(() => rattachement.value?.statut === 'EN_ATTENTE' && !modification.value)

async function demander() {
  await envoyer(async () => {
    const moi = await api('/moi/rattachement', { methode: rattachement.value ? 'PUT' : 'POST', corps: { pseudo: pseudo.value.trim() } })
    session.definir(moi)
    modification.value = false
    pseudo.value = ''
  })
}

async function annuler() {
  await envoyer(async () => {
    await api('/moi/rattachement', { methode: 'DELETE' })
    confirmerAnnulation.value = false
    await session.rafraichir()
  })
}
</script>

<template>
  <div v-if="rattachement?.statut === 'ACCEPTEE'">
    <EnTete :titre="t('rattachement.accepteTitre')" />
    <div class="page">
      <p class="bandeau bandeau--succes"><Icone nom="coche" />{{ t('rattachement.accepte', { pseudo: rattachement.adulte.pseudo }) }}</p>
      <RouterLink :to="{ name: 'logement' }" class="bouton bouton--large">{{ t('rattachement.voirLogement') }}</RouterLink>
    </div>
  </div>

  <div v-else-if="enAttente">
    <EnTete :titre="t('rattachement.attenteTitre')" />
    <div class="page">
      <section class="carte-attente">
        <span class="carte-attente__icone"><Icone nom="horloge" /></span>
        <h2 class="carte-attente__titre">{{ t('rattachement.attenteSousTitre') }}</h2>
        <i18n-t keypath="rattachement.attenteTexte" tag="p" class="texte-secondaire" scope="global">
          <template #pseudo><strong class="texte-fort">@{{ rattachement.adulte.pseudo }}</strong></template>
        </i18n-t>
      </section>
      <p class="bandeau bandeau--alerte" role="note"><Icone nom="oeilBarre" />{{ t('rattachement.lectureSeule') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <button type="button" class="bouton bouton--contour bouton--large" @click="modification = true">{{ t('rattachement.changer') }}</button>
      <button type="button" class="lien centre" @click="confirmerAnnulation = true">{{ t('rattachement.annuler') }}</button>
    </div>
    <Feuille :ouverte="confirmerAnnulation" :titre="t('rattachement.annulerTitre')" icone="alerte" danger @fermer="confirmerAnnulation = false">
      <p>{{ t('rattachement.annulerTexte') }}</p>
      <button type="button" class="bouton bouton--danger bouton--large" :disabled="enCours" @click="annuler">{{ t('rattachement.annuler') }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="confirmerAnnulation = false">{{ t('commun.garder') }}</button>
    </Feuille>
  </div>

  <div v-else>
    <EnTete :titre="t('rattachement.titre')" :retour="modification ? true : null" />
    <div class="page">
      <section class="pile">
        <h2 class="titre-page">{{ t('rattachement.sousTitre') }}</h2>
        <p class="texte-secondaire texte-lisible">{{ t('rattachement.texte') }}</p>
      </section>
      <form class="formulaire" novalidate @submit.prevent="demander">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <Champ v-slot="{ attributs }" :libelle="t('rattachement.pseudoAdulte')" :aide="t('rattachement.aide')" :erreur="erreurs.pseudo">
          <input v-bind="attributs" v-model="pseudo" class="saisie" autocapitalize="none" spellcheck="false" :placeholder="t('rattachement.pseudoExemple')" />
        </Champ>
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !pseudo.trim()">{{ t('rattachement.envoyer') }}</button>
      </form>
      <button v-if="modification" type="button" class="lien centre" @click="modification = false">{{ t('commun.annuler') }}</button>
    </div>
  </div>
</template>

<style scoped>
.carte-attente {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 12px;
  padding: 20px;
  background: var(--surface);
  border: 1.5px solid var(--bordure-champ);
  border-radius: 16px;
}

.carte-attente__icone {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: var(--primaire-pale);
  color: var(--primaire);
  display: flex;
  align-items: center;
  justify-content: center;
}

.carte-attente__titre {
  font: 700 22px/1.25 var(--police);
}

.carte-attente .texte-secondaire {
  font-size: 15px;
  line-height: 1.5;
}

.texte-fort {
  color: var(--texte);
}

.centre {
  align-self: center;
  min-height: 44px;
}

.texte-lisible {
  font-size: 15px;
  line-height: 1.5;
  max-width: 560px;
}

@media (min-width: 1024px) {
  .page {
    max-width: 640px;
  }
}
</style>
