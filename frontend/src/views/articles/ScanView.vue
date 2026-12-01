<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Icone from '@/components/Icone.vue'
import CadreScan from '@/components/articles/CadreScan.vue'
import { useCamera } from '@/composables/camera'
import { api } from '@/services/api'
import { reduireEnJpeg } from '@/utils/image'

// Maquettes 09a et D09a : la photo part tout de suite ; l'IA l'analyse en arrière-plan pendant que la fiche s'ouvre
const { t } = useI18n()
const router = useRouter()
const { video, active, erreur: erreurCamera, demarrer } = useCamera()
const envoi = ref(false)
const erreur = ref('')
const galerie = ref(null)

async function envoyer(source) {
  envoi.value = true
  erreur.value = ''
  try {
    const formulaire = new FormData()
    formulaire.append('photo', await reduireEnJpeg(source), 'scan.jpg')
    const tache = await api('/scans', { methode: 'POST', formulaire })
    router.push({ name: 'nouvelArticle', query: { scan: tache.id } })
  } catch (e) {
    erreur.value = e.message
    envoi.value = false
  }
}

function photographier() {
  if (active.value && !envoi.value) {
    envoyer(video.value)
  }
}

function depuisGalerie(evenement) {
  const fichier = evenement.target.files?.[0]
  if (fichier) {
    envoyer(fichier)
  }
}

onMounted(demarrer)
</script>

<template>
  <CadreScan :titre="t('scan.titre')" :consigne="t('scan.consignePhoto')">
    <template #image>
      <video ref="video" class="video" :class="{ 'video--active': active }" playsinline muted />
      <svg v-if="active" class="cadre-visee" viewBox="0 0 270 330" aria-hidden="true">
        <path d="M4 50V16a12 12 0 0112-12h34M220 4h34a12 12 0 0112 12v34M266 280v34a12 12 0 01-12 12h-34M50 326H16a12 12 0 01-12-12v-34" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" />
      </svg>
      <div v-if="erreurCamera" class="sans-camera">
        <Icone nom="appareil" :taille="40" />
        <p>{{ t(erreurCamera === 'REFUSEE' ? 'scan.cameraRefusee' : 'scan.cameraIndisponible') }}</p>
      </div>
      <div v-if="envoi" class="envoi" role="status">
        <svg class="tourne" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
          <circle cx="12" cy="12" r="9" stroke-opacity=".25" /><path d="M21 12a9 9 0 00-9-9" />
        </svg>
        {{ t('scan.envoi') }}
      </div>
    </template>
    <template #commandes>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div class="pile pile--petite centre">
        <button type="button" class="obturateur" :disabled="!active || envoi" :aria-label="t('scan.prendrePhoto')" @click="photographier"><span /></button>
        <span class="obturateur__libelle">{{ t('scan.prendrePhoto') }}</span>
      </div>
      <button type="button" class="bouton bouton--clair bouton--large" :disabled="envoi" @click="galerie.click()">
        <Icone nom="image" :taille="20" />{{ t('scan.galerie') }}
      </button>
      <input ref="galerie" type="file" accept="image/*" class="visuellement-cache" tabindex="-1" @change="depuisGalerie" />
      <div class="large">
        <RouterLink :to="{ name: 'codeBarres' }" class="bouton bouton--clair bouton--large"><Icone nom="codeBarres" :taille="20" />{{ t('scan.codeBarres') }}</RouterLink>
        <p class="aide">{{ t('scan.codeBarresAide') }}</p>
      </div>
      <RouterLink :to="{ name: 'nouvelArticle' }" class="lien lien-clair">{{ t('scan.saisieManuelle') }}</RouterLink>
    </template>
  </CadreScan>
</template>

<style scoped>
.video {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0;
}

.video--active {
  opacity: 1;
}

.cadre-visee {
  position: relative;
  width: min(70%, 270px);
  height: auto;
}

.sans-camera,
.envoi {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  max-width: 300px;
  padding: 24px;
  text-align: center;
  font-weight: 600;
}

.envoi {
  position: absolute;
  inset: 0;
  max-width: none;
  justify-content: center;
  background: rgba(30, 24, 27, 0.7);
}

.centre {
  align-items: center;
}

.large {
  width: 100%;
}

.obturateur {
  width: 84px;
  height: 84px;
  padding: 6px;
  border: 4px solid #fff;
  border-radius: 50%;
  background: transparent;
  cursor: pointer;
}

.obturateur span {
  display: block;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: #fff;
}

.obturateur:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.obturateur__libelle {
  font-weight: 600;
  font-size: 15px;
}

.bouton--clair {
  background: transparent;
  border-color: #fff;
  color: #fff;
}

.aide {
  margin-top: 8px;
  text-align: center;
  font-size: 13px;
  color: var(--separateur);
}

.lien-clair {
  color: #fff;
  min-height: 44px;
  display: inline-flex;
  align-items: center;
}

@media (min-width: 1024px) {
  .obturateur {
    width: 96px;
    height: 96px;
    border: 5px solid var(--primaire);
    padding: 7px;
  }

  .obturateur span {
    background: var(--primaire);
  }

  .bouton--clair {
    background: var(--surface);
    border-color: var(--primaire);
    color: var(--primaire);
  }

  .aide {
    color: var(--texte-secondaire);
    font-size: 14px;
  }

  .lien-clair {
    color: var(--primaire);
    align-self: center;
  }
}
</style>
