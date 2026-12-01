import { ref } from 'vue'

/**
 * État d'un formulaire ou d'une action : envoi en cours, message d'erreur général, erreurs par champ
 * (violations renvoyées par l'API en 422).
 */
export function useEnvoi() {
  const enCours = ref(false)
  const erreur = ref('')
  const erreurs = ref({})

  async function envoyer(action) {
    if (enCours.value) {
      return undefined
    }
    enCours.value = true
    erreur.value = ''
    erreurs.value = {}
    try {
      return await action()
    } catch (e) {
      erreurs.value = e.violations ?? {}
      // Le message général n'est affiché que si aucun champ ne porte l'erreur
      erreur.value = Object.keys(erreurs.value).length ? '' : e.message
      return undefined
    } finally {
      enCours.value = false
    }
  }

  return { enCours, erreur, erreurs, envoyer }
}

/**
 * Chargement d'une page : données, erreur, statut HTTP (404 pour un contenu introuvable).
 */
export function useChargement(chargeur) {
  const donnees = ref(null)
  const chargement = ref(true)
  const erreur = ref('')
  const statut = ref(null)

  async function charger(...parametres) {
    chargement.value = true
    erreur.value = ''
    statut.value = null
    try {
      donnees.value = await chargeur(...parametres)
    } catch (e) {
      erreur.value = e.message
      statut.value = e.statut
    } finally {
      chargement.value = false
    }
    return donnees.value
  }

  return { donnees, chargement, erreur, statut, charger }
}
