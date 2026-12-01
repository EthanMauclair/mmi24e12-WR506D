<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import Champ from '@/components/Champ.vue'

/**
 * Champs d'un article (maquettes 10b à 10d) : catégorie, nom, puis les détails demandés par la famille
 * de la catégorie (marque, couleur, matière, taille / modèle / auteur / artiste).
 * Les champs remplis par l'IA sont signalés par une bordure (prop `suggeres`).
 */
const props = defineProps({
  categories: { type: Array, required: true },
  erreurs: { type: Object, default: () => ({}) },
  suggeres: { type: Array, default: () => [] },
  chargement: { type: Boolean, default: false },
})
const formulaire = defineModel('formulaire', { type: Object, required: true })
const { t } = useI18n()

const FAMILLES = ['VETEMENT', 'ACCESSOIRE', 'LIVRE', 'VINYLE', 'AUTRE']
const groupes = computed(() =>
  FAMILLES.map((famille) => ({ famille, categories: props.categories.filter((c) => c.famille === famille) })).filter((g) => g.categories.length),
)
const champs = computed(() => props.categories.find((c) => c.id === formulaire.value.categorieId)?.champs ?? [])
const famille = computed(() => props.categories.find((c) => c.id === formulaire.value.categorieId)?.famille)
</script>

<template>
  <div class="formulaire">
    <Champ v-slot="{ attributs }" :libelle="t('champs.categorie')" :erreur="props.erreurs.categorieId">
      <div v-if="props.chargement" class="miroitement saisie-fantome" />
      <select v-else v-bind="attributs" v-model="formulaire.categorieId" class="saisie" :class="{ 'saisie--suggeree': props.suggeres.includes('categorieId') }">
        <option :value="null" disabled>{{ t('article.choisirCategorie') }}</option>
        <optgroup v-for="groupe in groupes" :key="groupe.famille" :label="t(`familles.${groupe.famille}`)">
          <option v-for="categorie in groupe.categories" :key="categorie.id" :value="categorie.id">{{ categorie.nom }}</option>
        </optgroup>
      </select>
    </Champ>
    <Champ v-slot="{ attributs }" :libelle="t(famille === 'LIVRE' || famille === 'VINYLE' ? 'champs.titre' : 'champs.nom')" :erreur="props.erreurs.titre">
      <div v-if="props.chargement" class="miroitement saisie-fantome" />
      <input v-else v-bind="attributs" v-model="formulaire.titre" class="saisie" :class="{ 'saisie--suggeree': props.suggeres.includes('titre') }" maxlength="150" :placeholder="t('article.nomExemple')" />
    </Champ>
    <Champ v-for="champ in champs" :key="champ" v-slot="{ attributs }" :libelle="t(`champs.${champ}`)" :erreur="props.erreurs[`details.${champ}`]">
      <div v-if="props.chargement" class="miroitement saisie-fantome" />
      <input
        v-else
        v-bind="attributs"
        v-model="formulaire.details[champ]"
        class="saisie"
        :class="{ 'saisie--suggeree': props.suggeres.includes(champ) }"
        :placeholder="t(`article.exemples.${champ}`)"
      />
    </Champ>
  </div>
</template>

<style scoped>
.saisie-fantome {
  height: 52px;
}

.saisie--suggeree {
  border-color: #a9d2b6;
  background: #f6fbf7;
}
</style>
