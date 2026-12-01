import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/services/api'

const CLE = 'penderie.logement'

/**
 * Mes logements et celui affiché sur l'onglet Logement (mémorisé dans le navigateur).
 */
export const useLogementsStore = defineStore('logements', () => {
  const liste = ref([])
  const charge = ref(false)
  const actifId = ref(lire())

  function lire() {
    try {
      return Number(localStorage.getItem(CLE)) || null
    } catch {
      return null
    }
  }

  async function charger() {
    liste.value = await api('/logements')
    charge.value = true
    if (!liste.value.some((l) => l.id === actifId.value)) {
      choisir(liste.value[0]?.id ?? null)
    }
    return liste.value
  }

  function choisir(id) {
    actifId.value = id
    try {
      if (id) {
        localStorage.setItem(CLE, String(id))
      } else {
        localStorage.removeItem(CLE)
      }
    } catch {
      // Stockage indisponible : le choix vaut pour cette visite
    }
  }

  const actif = computed(() => liste.value.find((l) => l.id === actifId.value) ?? null)

  function oublier() {
    liste.value = []
    charge.value = false
  }

  return { liste, charge, actifId, actif, charger, choisir, oublier }
})
