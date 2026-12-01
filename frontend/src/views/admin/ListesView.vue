<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'

// Maquettes 31a (catégories), 31b (types de pièces), 31c (types de stockages), 31d (suppression refusée), 31e (ajout)
const props = defineProps({ liste: { type: String, default: 'categories' } })
const { t } = useI18n()
const router = useRouter()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const suppression = useEnvoi()

const FAMILLES = ['VETEMENT', 'ACCESSOIRE', 'LIVRE', 'VINYLE', 'AUTRE']
const ZONES = ['HAUT', 'BAS', 'UNE_PIECE', 'COUCHE_EXTERIEURE', 'CHAUSSURES', 'ACCESSOIRE']
const CLIMATS = ['TOUS', 'CHAUD', 'FROID', 'PLUIE']
const CHEMINS = { categories: 'categories', pieces: 'types-pieces', stockages: 'types-stockages' }

const elements = ref([])
const edition = ref(null)
const formulaire = ref({})
const liste = computed(() => (CHEMINS[props.liste] ? props.liste : 'categories'))
const portable = computed(() => ['VETEMENT', 'ACCESSOIRE'].includes(formulaire.value.famille))
const champsFamille = computed(() => ({ VETEMENT: ['marque', 'couleur', 'matiere', 'taille'], ACCESSOIRE: ['marque', 'modele', 'couleur', 'matiere'], LIVRE: ['auteur'], VINYLE: ['artiste'], AUTRE: [] })[formulaire.value.famille] ?? [])

async function charger() {
  elements.value = await api(`/admin/${CHEMINS[liste.value]}`)
}

function utilisation(element) {
  if (liste.value === 'categories') {
    return t('commun.articles', element.nbArticles)
  }
  return liste.value === 'pieces' ? t('admin.listes.logements', element.nbLogements) : t('commun.stockages', element.nbStockages)
}

function ouvrir(element = null) {
  erreurs.value = {}
  erreur.value = ''
  formulaire.value = element
    ? { id: element.id, nom: element.nomFrancais, famille: element.famille, zoneTenue: element.zoneTenue, climat: element.climat }
    : { id: null, nom: '', famille: 'VETEMENT', zoneTenue: 'HAUT', climat: 'TOUS' }
  edition.value = element ? 'modifier' : 'ajouter'
}

async function enregistrer() {
  await envoyer(async () => {
    const { id, ...corps } = formulaire.value
    const donnees = liste.value === 'categories' ? { ...corps, zoneTenue: portable.value ? corps.zoneTenue : null } : { nom: corps.nom }
    await api(`/admin/${CHEMINS[liste.value]}${id ? `/${id}` : ''}`, { methode: id ? 'PATCH' : 'POST', corps: donnees })
    edition.value = null
    await charger()
  })
}

async function supprimer(element) {
  await suppression.envoyer(async () => {
    await api(`/admin/${CHEMINS[liste.value]}/${element.id}`, { methode: 'DELETE' })
    await charger()
  })
}

watch(liste, () => {
  suppression.erreur.value = ''
  charger()
})
onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('admin.listes.titre')" />
    <div class="page page--serree">
      <div class="segments" role="tablist">
        <button v-for="cle in ['categories', 'pieces', 'stockages']" :key="cle" type="button" role="tab" class="segment" :aria-selected="liste === cle" :aria-pressed="liste === cle" @click="router.replace({ name: 'adminListes', params: { liste: cle } })">
          {{ t(`admin.listes.onglets.${cle}`) }}
        </button>
      </div>
      <p v-if="suppression.erreur.value" class="bandeau bandeau--erreur" role="alert"><Icone nom="alerte" />{{ suppression.erreur.value }}</p>
      <button type="button" class="bouton bouton--contour bouton--large ajout" @click="ouvrir()"><Icone nom="plus" :taille="20" />{{ t(`admin.listes.ajouter.${liste}`) }}</button>

      <ul class="elements">
        <li v-for="element in elements" :key="element.id" class="element carte">
          <div>
            <p class="element__nom">{{ element.nom }}<span class="texte-petit">{{ utilisation(element) }}</span></p>
            <p v-if="liste === 'categories'" class="texte-secondaire">
              {{ t('admin.listes.famille') }} <strong class="texte-fort">{{ t(`familles.${element.famille}`) }}</strong>
              <template v-if="element.champs.length"> · {{ t('admin.listes.details') }} {{ element.champs.map((c) => t(`champs.${c}`).toLowerCase()).join(', ') }}</template>
              <template v-if="element.zoneTenue"> · {{ t(`zones.${element.zoneTenue}`) }} · {{ t(`climats.${element.climat}`) }}</template>
            </p>
          </div>
          <div class="grille-2">
            <button type="button" class="bouton bouton--contour bouton--petit" @click="ouvrir(element)"><Icone nom="crayon" :taille="18" />{{ t('commun.modifier') }}</button>
            <button type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="suppression.enCours.value" @click="supprimer(element)"><Icone nom="poubelle" :taille="18" />{{ t('commun.supprimer') }}</button>
          </div>
        </li>
      </ul>
    </div>

    <Feuille :ouverte="Boolean(edition)" :titre="edition ? t(`admin.listes.${edition}.${liste}`) : ''" :icone="edition === 'modifier' ? 'crayon' : 'plus'" @fermer="edition = null">
      <form class="formulaire" @submit.prevent="enregistrer">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <Champ v-slot="{ attributs }" :libelle="t('admin.listes.nom')" :aide="t('admin.listes.nomAide')" :erreur="erreurs.nom">
          <input v-bind="attributs" v-model="formulaire.nom" class="saisie" maxlength="80" />
        </Champ>
        <template v-if="liste === 'categories'">
          <Champ v-slot="{ attributs }" :libelle="t('admin.listes.familleDetails')" :aide="t('admin.listes.familleAide')" :erreur="erreurs.famille">
            <select v-bind="attributs" v-model="formulaire.famille" class="saisie">
              <option v-for="f in FAMILLES" :key="f" :value="f">{{ t(`familles.${f}`) }}</option>
            </select>
          </Champ>
          <div v-if="champsFamille.length" class="carte carte--remplie">
            <p class="champ__libelle">{{ t('admin.listes.champsDemandes') }}</p>
            <p class="texte-secondaire">{{ champsFamille.map((c) => t(`champs.${c}`)).join(' · ') }}</p>
          </div>
          <template v-if="portable">
            <Champ v-slot="{ attributs }" :libelle="t('admin.listes.zone')" :aide="t('admin.listes.zoneAide')" :erreur="erreurs.zoneTenue">
              <select v-bind="attributs" v-model="formulaire.zoneTenue" class="saisie">
                <option v-for="z in ZONES" :key="z" :value="z">{{ t(`zones.${z}`) }}</option>
              </select>
            </Champ>
            <Champ v-slot="{ attributs }" :libelle="t('admin.listes.climat')" :aide="t('admin.listes.climatAide')">
              <select v-bind="attributs" v-model="formulaire.climat" class="saisie">
                <option v-for="c in CLIMATS" :key="c" :value="c">{{ t(`climats.${c}`) }}</option>
              </select>
            </Champ>
          </template>
        </template>
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !formulaire.nom?.trim()">{{ t('commun.enregistrer') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="edition = null">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>
  </div>
</template>

<style scoped>
.elements {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.element {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px 14px;
}

.element__nom {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font: 700 17px/1.3 var(--police);
}

.texte-fort {
  color: var(--texte);
}

@media (min-width: 1024px) {
  .segments,
  .ajout {
    max-width: 560px;
  }

  .elements {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 16px;
  }
}
</style>
