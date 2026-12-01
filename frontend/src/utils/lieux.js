/**
 * Corps envoyé à l'API pour une pièce ou un stockage : le nom n'est envoyé que s'il diffère de celui du type
 * (sans nom, l'API affiche celui du type, traduit dans la langue de chacun).
 */
export function corpsLieu(typeId, nom, types) {
  const nomType = types.find((type) => type.id === typeId)?.nom ?? ''
  const nomSaisi = nom.trim()
  return { typeId, nom: nomSaisi && nomSaisi !== nomType ? nomSaisi : null }
}
