import { onBeforeUnmount, ref } from 'vue'

/**
 * Caméra arrière du téléphone (ou webcam) dans un élément <video>.
 * Elle n'est disponible que sur une page sécurisée (HTTPS ou localhost) : sinon, `erreur` l'indique
 * et l'écran propose d'importer une photo depuis la galerie.
 */
export function useCamera() {
  const video = ref(null)
  const active = ref(false)
  const erreur = ref(null)
  let flux = null

  async function demarrer() {
    erreur.value = null
    if (!navigator.mediaDevices?.getUserMedia) {
      erreur.value = 'INDISPONIBLE'
      return
    }
    try {
      flux = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
        audio: false,
      })
      video.value.srcObject = flux
      await video.value.play()
      active.value = true
    } catch (e) {
      erreur.value = e?.name === 'NotAllowedError' ? 'REFUSEE' : 'INDISPONIBLE'
    }
  }

  function arreter() {
    flux?.getTracks().forEach((piste) => piste.stop())
    flux = null
    active.value = false
  }

  onBeforeUnmount(arreter)

  return { video, active, erreur, demarrer, arreter }
}
