import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/services/api'
import { changerLangue } from '@/i18n'

/**
 * Compte connecté (GET /api/moi). La session elle-même est un cookie géré par Symfony.
 */
export const useSessionStore = defineStore('session', () => {
  const utilisateur = ref(null)
  const verifiee = ref(false)

  function definir(moi) {
    utilisateur.value = moi
    verifiee.value = true
    // L'interface suit la langue enregistrée sur le compte
    if (moi?.langue) {
      changerLangue(moi.langue)
    }
  }

  async function verifier() {
    if (verifiee.value) {
      return
    }
    try {
      definir(await api('/moi'))
    } catch (erreur) {
      if (erreur.statut !== 401) {
        throw erreur
      }
      definir(null)
    }
  }

  /** Recharge le compte (compteurs de notifications, rattachement, logements…) */
  async function rafraichir() {
    try {
      definir(await api('/moi'))
    } catch {
      // Sans conséquence : les compteurs seront mis à jour plus tard
    }
  }

  async function connexion(email, motDePasse) {
    definir(await api('/connexion', { methode: 'POST', corps: { email, motDePasse } }))
  }

  async function inscription(donnees) {
    definir(await api('/inscription', { methode: 'POST', corps: donnees }))
  }

  async function deconnexion() {
    try {
      await api('/deconnexion', { methode: 'POST' })
    } finally {
      oublier()
    }
  }

  function oublier() {
    utilisateur.value = null
    verifiee.value = true
  }

  return { utilisateur, verifiee, definir, verifier, rafraichir, connexion, inscription, deconnexion, oublier }
})
