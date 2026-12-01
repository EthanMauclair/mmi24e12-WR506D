<script setup>
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import RappelArticle from '@/components/articles/RappelArticle.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { aujourdhui, jourCourt } from '@/utils/dates'

// Maquettes 21a (à un utilisateur) et 21b (à un nom saisi) : la date du prêt est automatique
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const article = ref(null)
const mode = ref('membre')
const recherche = ref('')
const resultats = ref([])
const emprunteur = ref(null)
const nom = ref('')
const note = ref('')
const retourPrevu = ref('')
let minuterie = null

watch(recherche, (texte) => {
  clearTimeout(minuterie)
  emprunteur.value = null
  if (texte.trim().length < 2) {
    resultats.value = []
    return
  }
  minuterie = setTimeout(async () => {
    const page = await api(`/profils?q=${encodeURIComponent(texte.trim())}`)
    resultats.value = page.elements.filter((m) => m.pseudo !== session.utilisateur.pseudo).slice(0, 5)
  }, 300)
})

async function preter() {
  await envoyer(async () => {
    await api(`/articles/${props.id}/pret`, {
      methode: 'POST',
      corps: {
        emprunteurPseudo: mode.value === 'membre' ? emprunteur.value : null,
        emprunteurNom: mode.value === 'nom' ? nom.value.trim() : null,
        note: note.value.trim() || null,
        dateRetourPrevue: retourPrevu.value || null,
      },
    })
    router.replace({ name: 'prets' })
  })
}

onMounted(async () => {
  article.value = await api(`/articles/${props.id}`)
})
</script>

<template>
  <div>
    <EnTete :titre="t('preter.titre')" :retour="{ name: 'article', params: { id: props.id } }" />
    <form v-if="article" class="page formulaire colonne" novalidate @submit.prevent="preter">
      <RappelArticle :article="article" />
      <p v-if="!article.droits.peutPreter" class="bandeau bandeau--alerte"><Icone nom="alerte" />{{ t('preter.impossible') }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

      <fieldset class="groupe">
        <legend class="titre-section">{{ t('preter.question') }}</legend>
        <div class="segments">
          <button type="button" class="segment" :aria-pressed="mode === 'membre'" @click="mode = 'membre'">{{ t('preter.unMembre') }}</button>
          <button type="button" class="segment" :aria-pressed="mode === 'nom'" @click="mode = 'nom'">{{ t('preter.unNom') }}</button>
        </div>
      </fieldset>

      <template v-if="mode === 'membre'">
        <Champ v-slot="{ attributs }" :libelle="t('preter.rechercher')" :erreur="erreurs.emprunteurPseudo">
          <div class="saisie-recherche">
            <Icone nom="recherche" :taille="22" />
            <input v-bind="attributs" v-model="recherche" class="saisie" type="search" autocapitalize="none" :placeholder="t('preter.rechercheExemple')" />
          </div>
        </Champ>
        <div v-if="resultats.length" class="pile pile--petite" role="radiogroup" :aria-label="t('preter.resultats')">
          <label v-for="membre in resultats" :key="membre.id" class="choix-carte">
            <input v-model="emprunteur" type="radio" name="emprunteur" :value="membre.pseudo" />
            <Avatar :membre="membre" :taille="36" />
            <span class="texte-gras">@{{ membre.pseudo }}</span>
          </label>
        </div>
      </template>
      <Champ v-else v-slot="{ attributs }" :libelle="t('preter.nom')" :aide="t('preter.nomAide')" :erreur="erreurs.emprunteurNom">
        <input v-bind="attributs" v-model="nom" class="saisie" maxlength="100" :placeholder="t('preter.nomExemple')" />
      </Champ>

      <Champ v-slot="{ attributs }" :libelle="t('champs.note')" :facultatif="t('commun.facultatif')" :erreur="erreurs.note">
        <textarea v-bind="attributs" v-model="note" class="saisie" maxlength="500" :placeholder="t('preter.noteExemple')" />
      </Champ>

      <Champ v-slot="{ attributs }" :libelle="t('preter.datePret')" :aide="t('preter.datePretAide')">
        <input v-bind="attributs" class="saisie" :value="jourCourt(aujourdhui())" disabled />
      </Champ>

      <Champ v-slot="{ attributs }" :libelle="t('preter.retourPrevu')" :facultatif="t('commun.facultatif')" :aide="t('preter.retourAide')" :erreur="erreurs.dateRetourPrevue">
        <input v-bind="attributs" v-model="retourPrevu" class="saisie" type="date" :min="aujourdhui()" />
      </Champ>

      <div class="actions actions--ligne">
        <button type="submit" class="bouton" :disabled="enCours || !article.droits.peutPreter || (mode === 'membre' ? !emprunteur : !nom.trim())">
          <Icone nom="pret" :taille="20" />{{ t('preter.bouton') }}
        </button>
        <button type="button" class="bouton bouton--contour" @click="router.back()">{{ t('commun.annuler') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.groupe {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 0;
  border: 0;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
