import { onMounted, ref, watch } from 'vue'
import { api } from '@/services/api'

export const DUREES = [7, 30, 90]

/**
 * Tableau de bord sur 7, 30 ou 90 jours. Pendant un changement de période, les chiffres précédents
 * restent affichés ; seule la dernière période demandée est retenue.
 *
 * @param {string} chemin route de l'API, sans paramètre
 */
export function useStatistiques(chemin) {
  const jours = ref(30)
  const tableau = ref(null)
  const enCours = ref(false)
  const erreur = ref('')

  async function charger() {
    const demande = jours.value
    enCours.value = true
    erreur.value = ''
    try {
      const reponse = await api(`${chemin}?jours=${demande}`)
      if (demande === jours.value) {
        tableau.value = reponse
      }
    } catch (e) {
      if (demande === jours.value) {
        erreur.value = e.message
      }
    } finally {
      if (demande === jours.value) {
        enCours.value = false
      }
    }
  }

  watch(jours, charger)
  onMounted(charger)

  return { jours, tableau, enCours, erreur }
}
