<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Icone from '@/components/Icone.vue'
import CadreScan from '@/components/articles/CadreScan.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useCamera } from '@/composables/camera'
import { api } from '@/services/api'
import { lireCodeBarres } from '@/services/codeBarres'
import { retenirFiche } from '@/utils/ficheCodeBarres'

// Maquettes 09b (lecture) et 09c (code introuvable) : livres (ISBN) et vinyles (EAN)
const { t } = useI18n()
const router = useRouter()
const { video, active, erreur: erreurCamera, demarrer, arreter } = useCamera()

const recherche = ref(false)
const introuvable = ref(null)
const erreur = ref('')
const saisie = ref('')
let minuterie = null

async function chercher(code) {
  if (recherche.value) {
    return
  }
  recherche.value = true
  erreur.value = ''
  try {
    const fiche = await api(`/codes-barres/${encodeURIComponent(code)}`)
    retenirFiche(fiche)
    router.push({ name: 'nouvelArticle', query: { code: fiche.code } })
  } catch (e) {
    if (e.statut === 404) {
      introuvable.value = code
      arreter()
    } else {
      erreur.value = e.message
    }
  } finally {
    recherche.value = false
  }
}

// Lecture d'une image toutes les 400 ms tant que la caméra tourne
function lireEnBoucle() {
  minuterie = setInterval(async () => {
    if (!active.value || recherche.value || introuvable.value) {
      return
    }
    try {
      const code = await lireCodeBarres(video.value)
      if (code) {
        chercher(code)
      }
    } catch {
      // Image illisible : on réessaie à la prochaine
    }
  }, 400)
}

async function reessayer() {
  introuvable.value = null
  await demarrer()
}

onMounted(async () => {
  await demarrer()
  lireEnBoucle()
})
onBeforeUnmount(() => clearInterval(minuterie))
</script>

<template>
  <!-- Maquette 09c -->
  <div v-if="introuvable">
    <EnTete :titre="t('codeBarres.introuvableTitre')" :retour="{ name: 'scan' }" />
    <div class="page introuvable">
      <span class="introuvable__icone"><Icone nom="alerte" :taille="36" /></span>
      <h2 class="titre-page">{{ t('codeBarres.introuvable') }}</h2>
      <p class="texte-secondaire">{{ t('codeBarres.introuvableTexte') }}</p>
      <p class="carte carte--remplie code"><Icone nom="codeBarres" :taille="20" />{{ t('codeBarres.codeLu', { code: introuvable }) }}</p>
      <div class="actions actions--ligne">
        <button type="button" class="bouton" @click="reessayer"><Icone nom="actualiser" :taille="20" />{{ t('codeBarres.reessayer') }}</button>
        <RouterLink :to="{ name: 'nouvelArticle', query: { mode: 'code' } }" class="bouton bouton--contour"><Icone nom="crayon" :taille="20" />{{ t('codeBarres.remplirMain') }}</RouterLink>
      </div>
    </div>
  </div>

  <CadreScan v-else :titre="t('codeBarres.titre')" :consigne="t('codeBarres.consigne')">
    <template #image>
      <video ref="video" class="video" :class="{ 'video--active': active }" playsinline muted />
      <svg v-if="active" class="cadre-visee" viewBox="0 0 310 150" aria-hidden="true">
        <path d="M4 40V16a12 12 0 0112-12h28M266 4h28a12 12 0 0112 12v24M306 110v24a12 12 0 01-12 12h-28M44 146H16a12 12 0 01-12-12v-24" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" />
        <line x1="20" y1="75" x2="290" y2="75" stroke="#E0466E" stroke-width="2" />
      </svg>
      <p v-if="erreurCamera" class="sans-camera"><Icone nom="appareil" :taille="40" />{{ t(erreurCamera === 'REFUSEE' ? 'scan.cameraRefusee' : 'scan.cameraIndisponible') }}</p>
      <p v-if="recherche" class="recherche" role="status">{{ t('codeBarres.recherche') }}</p>
    </template>
    <template #commandes>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <form class="manuel" @submit.prevent="saisie.trim() && chercher(saisie.trim())">
        <label class="manuel__libelle" for="code-saisi">{{ t('codeBarres.saisir') }}</label>
        <div class="ligne">
          <input id="code-saisi" v-model="saisie" class="saisie" inputmode="numeric" autocomplete="off" :placeholder="t('codeBarres.exemple')" />
          <button type="submit" class="bouton" :disabled="recherche || !saisie.trim()">{{ t('codeBarres.chercher') }}</button>
        </div>
      </form>
      <RouterLink :to="{ name: 'scan' }" class="bouton bouton--clair bouton--large"><Icone nom="appareil" :taille="20" />{{ t('codeBarres.photographier') }}</RouterLink>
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
  width: min(80%, 310px);
  height: auto;
}

.sans-camera,
.recherche {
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

.recherche {
  position: absolute;
  bottom: 16px;
  padding: 10px 16px;
  border-radius: 12px;
  background: rgba(30, 24, 27, 0.8);
}

.manuel {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.manuel__libelle {
  font: 600 14px/1.3 var(--police);
}

.manuel .saisie {
  flex: 1;
  min-width: 0;
}

.bouton--clair {
  background: transparent;
  border-color: #fff;
  color: #fff;
}

.introuvable {
  align-items: flex-start;
}

.introuvable__icone {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: var(--alerte-fond);
  color: var(--alerte);
  display: flex;
  align-items: center;
  justify-content: center;
}

.code {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 600;
}

@media (min-width: 1024px) {
  .bouton--clair {
    background: var(--surface);
    border-color: var(--primaire);
    color: var(--primaire);
  }

  .introuvable {
    max-width: 640px;
  }
}
</style>
