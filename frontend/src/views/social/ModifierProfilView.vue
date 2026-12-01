<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { reduireEnJpeg } from '@/utils/image'

// Photo de profil et bio (gardées en plus des maquettes)
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const photo = useEnvoi()
const bio = ref(session.utilisateur.bio ?? '')
const fichier = ref(null)

async function changerPhoto(evenement) {
  const choisi = evenement.target.files?.[0]
  if (!choisi) {
    return
  }
  await photo.envoyer(async () => {
    const donnees = new FormData()
    donnees.append('photo', await reduireEnJpeg(choisi), 'avatar.jpg')
    session.definir(await api('/moi/avatar', { methode: 'POST', formulaire: donnees }))
  })
  evenement.target.value = ''
}

async function retirerPhoto() {
  await photo.envoyer(async () => {
    await api('/moi/avatar', { methode: 'DELETE' })
    await session.rafraichir()
  })
}

async function enregistrer() {
  await envoyer(async () => {
    session.definir(await api('/moi', { methode: 'PATCH', corps: { bio: bio.value } }))
    router.replace({ name: 'profil' })
  })
}
</script>

<template>
  <div>
    <EnTete :titre="t('modifierProfil.titre')" :retour="{ name: 'parametres' }" />
    <form class="page formulaire colonne" @submit.prevent="enregistrer">
      <section class="photo">
        <Avatar :membre="session.utilisateur" :taille="96" />
        <div class="pile pile--petite">
          <button type="button" class="bouton bouton--contour bouton--petit" :disabled="photo.enCours.value" @click="fichier.click()">
            <Icone nom="image" :taille="18" />{{ t('modifierProfil.changerPhoto') }}
          </button>
          <button v-if="session.utilisateur.avatar" type="button" class="lien" :disabled="photo.enCours.value" @click="retirerPhoto">{{ t('modifierProfil.retirerPhoto') }}</button>
        </div>
        <input ref="fichier" type="file" accept="image/*" class="visuellement-cache" tabindex="-1" @change="changerPhoto" />
      </section>
      <p v-if="photo.erreur.value" class="champ__erreur">{{ photo.erreur.value }}</p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <Champ v-slot="{ attributs }" :libelle="t('champs.bio')" :aide="t('modifierProfil.bioAide')" :erreur="erreurs.bio">
        <textarea v-bind="attributs" v-model="bio" class="saisie" maxlength="500" />
      </Champ>
      <div class="actions actions--ligne">
        <button type="submit" class="bouton" :disabled="enCours">{{ t('commun.enregistrer') }}</button>
        <button type="button" class="bouton bouton--contour" @click="router.back()">{{ t('commun.annuler') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.photo {
  display: flex;
  align-items: center;
  gap: 20px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
