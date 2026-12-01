import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/services/api'
import { langueCourante } from '@/i18n'

/**
 * Listes fixes (catégories, types de pièces et de stockages), chargées une fois par langue.
 */
export const useReferentielsStore = defineStore('referentiels', () => {
  const categories = ref([])
  const typesPieces = ref([])
  const typesStockages = ref([])
  let langueChargee = null
  let chargement = null

  async function charger({ types = true } = {}) {
    if (langueChargee === langueCourante() && (!types || typesPieces.value.length)) {
      return
    }
    chargement ??= Promise.all([
      api('/categories'),
      types ? api('/types-pieces') : Promise.resolve([]),
      types ? api('/types-stockages') : Promise.resolve([]),
    ])
      .then(([listeCategories, pieces, stockages]) => {
        categories.value = listeCategories
        typesPieces.value = pieces
        typesStockages.value = stockages
        langueChargee = langueCourante()
      })
      .finally(() => {
        chargement = null
      })
    await chargement
  }

  function categorie(id) {
    return categories.value.find((c) => c.id === id) ?? null
  }

  return { categories, typesPieces, typesStockages, charger, categorie }
})
