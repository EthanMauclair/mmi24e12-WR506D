<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import Etoiles from '@/components/marche/Etoiles.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { ilYA } from '@/utils/dates'

// Évaluations laissées à un vendeur par ses acheteurs
const props = defineProps({ pseudo: { type: String, required: true } })
const { t, n } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const page = ref(null)
const introuvable = ref(false)
const aSupprimer = ref(null)

async function charger(numero = 1) {
  try {
    page.value = await api(`/profils/${props.pseudo}/evaluations?page=${numero}`)
  } catch (e) {
    if (e.statut !== 404) {
      throw e
    }
    introuvable.value = true
  }
}

async function supprimer() {
  await envoyer(async () => {
    await api(`/evaluations/${aSupprimer.value.id}`, { methode: 'DELETE' })
    aSupprimer.value = null
    await charger()
  })
}

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="profil" :titre="t('profil.introuvable')" :texte="t('profil.introuvableTexte')" />
  <div v-else>
    <EnTete :titre="t('evaluations.titre', { pseudo: props.pseudo })" :retour="{ name: 'profilMembre', params: { pseudo: props.pseudo } }" />
    <div class="page page--serree colonne">
      <div v-if="!page" class="pile" aria-busy="true"><div v-for="i in 3" :key="i" class="miroitement" style="height: 96px" /></div>
      <EtatVide v-else-if="!page.total" icone="etoile" :titre="t('evaluations.aucune')" :texte="t('evaluations.aucuneTexte')" />
      <template v-else>
        <p class="resume">
          <span class="resume__note">{{ n(page.moyenne) }}</span>
          <span>
            <Etoiles :note="page.moyenne" :taille="20" />
            <span class="texte-petit bloc">{{ t('evaluations.nombre', page.nombre) }}</span>
          </span>
        </p>
        <ul class="carte liste-carte">
          <li v-for="evaluation in page.elements" :key="evaluation.id" class="evaluation">
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: evaluation.auteur.pseudo } }" :aria-label="`@${evaluation.auteur.pseudo}`"><Avatar :membre="evaluation.auteur" :taille="44" /></RouterLink>
            <div class="flexible pile pile--petite">
              <p class="ligne ligne--espacee ligne--retour">
                <span class="texte-gras">@{{ evaluation.auteur.pseudo }}</span>
                <Etoiles :note="evaluation.note" />
              </p>
              <p v-if="evaluation.commentaire" class="evaluation__texte">{{ evaluation.commentaire }}</p>
              <p class="texte-petit">{{ [evaluation.article, ilYA(evaluation.createdAt)].filter(Boolean).join(' · ') }}</p>
              <button v-if="evaluation.peutSupprimer" type="button" class="lien evaluation__supprimer" @click="aSupprimer = evaluation">{{ t('commun.supprimer') }}</button>
            </div>
          </li>
        </ul>
      </template>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>

    <Feuille :ouverte="!!aSupprimer" :titre="t('evaluations.supprimerTitre')" icone="poubelle" danger @fermer="aSupprimer = null">
      <p class="texte-secondaire">{{ t('evaluations.supprimerTexte') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div class="actions">
        <button type="button" class="bouton bouton--danger bouton--large" :disabled="enCours" @click="supprimer">{{ t('commun.supprimer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="aSupprimer = null">{{ t('commun.annuler') }}</button>
      </div>
    </Feuille>
  </div>
</template>

<style scoped>
.resume {
  display: flex;
  align-items: center;
  gap: 14px;
}

.resume__note {
  font: 700 40px/1 var(--police);
}

.bloc {
  display: block;
  margin-top: 2px;
}

.evaluation {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px;
}

.evaluation__texte {
  line-height: 1.45;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.evaluation__supprimer {
  align-self: flex-start;
  min-height: 44px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
