// Fiche trouvée par code-barres, transmise de l'écran de scan à la fiche du nouvel article
let fiche = null

export function retenirFiche(nouvelle) {
  fiche = nouvelle
}

export function reprendreFiche() {
  const retenue = fiche
  fiche = null
  return retenue
}
