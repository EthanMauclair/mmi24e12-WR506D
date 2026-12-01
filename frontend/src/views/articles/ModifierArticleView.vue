<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import ChampsArticle from '@/components/articles/ChampsArticle.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useReferentielsStore } from '@/stores/referentiels'
import { reduireEnJpeg } from '@/utils/image'

// Modifier un article : seul son propriétaire (la situation, le propriétaire et les dates ne s'écrivent jamais)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const referentiels = useReferentielsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()
const photos = useEnvoi()

const article = ref(null)
const formulaire = ref(null)
const fichier = ref(null)

function remplir(source) {
  article.value = source
  formulaire.value = {
    categorieId: source.categorie.id,
    titre: source.titre,
    details: { ...source.details },
    note: source.note ?? '',
    estPrive: source.estPrive,
  }
}

async function enregistrer() {
  await envoyer(async () => {
    await api(`/articles/${props.id}`, {
      methode: 'PATCH',
      corps: { ...formulaire.value, titre: formulaire.value.titre.trim(), note: formulaire.value.note.trim() || null },
    })
    router.replace({ name: 'article', params: { id: props.id } })
  })
}

async function ajouterPhoto(evenement) {
  const choisi = evenement.target.files?.[0]
  if (!choisi) {
    return
  }
  await photos.envoyer(async () => {
    const donnees = new FormData()
    donnees.append('photo', await reduireEnJpeg(choisi), 'photo.jpg')
    const misAJour = await api(`/articles/${props.id}/photos`, { methode: 'POST', formulaire: donnees })
    article.value = { ...article.value, photos: misAJour.photos }
  })
  evenement.target.value = ''
}

async function retirerPhoto(photo) {
  await photos.envoyer(async () => {
    await api(`/articles/${props.id}/photos/${photo.id}`, { methode: 'DELETE' })
    article.value = { ...article.value, photos: article.value.photos.filter((p) => p.id !== photo.id) }
  })
}

onMounted(async () => {
  await referentiels.charger({ types: false })
  const source = await api(`/articles/${props.id}`)
  if (!source.droits.peutModifier) {
    router.replace({ name: 'article', params: { id: props.id } })
    return
  }
  remplir(source)
})
</script>

<template>
  <div>
    <EnTete :titre="t('modifierArticle.titre')" :sous-titre="article?.titre" :retour="{ name: 'article', params: { id: props.id } }" />
    <form v-if="formulaire" class="page formulaire colonne" novalidate @submit.prevent="enregistrer">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

      <section class="pile">
        <h2 class="titre-section">{{ t('modifierArticle.photos') }}</h2>
        <div class="photos">
          <div v-for="(photo, index) in article.photos" :key="photo.id" class="photos__element">
            <img :src="photo.chemin" :alt="t('article.photoNumero', { n: index + 1 })" />
            <button type="button" class="photos__retirer" :aria-label="t('modifierArticle.retirerPhoto', { n: index + 1 })" :disabled="photos.enCours.value" @click="retirerPhoto(photo)">
              <Icone nom="croix" :taille="18" />
            </button>
          </div>
          <button v-if="article.photos.length < 6" type="button" class="photos__ajout" :disabled="photos.enCours.value" @click="fichier.click()">
            <Icone nom="plus" />{{ t('modifierArticle.ajouterPhoto') }}
          </button>
        </div>
        <input ref="fichier" type="file" accept="image/*" class="visuellement-cache" tabindex="-1" @change="ajouterPhoto" />
        <p v-if="photos.erreur.value" class="champ__erreur">{{ photos.erreur.value }}</p>
      </section>

      <ChampsArticle v-model:formulaire="formulaire" :categories="referentiels.categories" :erreurs="erreurs" />

      <Champ v-slot="{ attributs }" :libelle="t('champs.note')" :facultatif="t('commun.facultatif')" :erreur="erreurs.note">
        <textarea v-bind="attributs" v-model="formulaire.note" class="saisie" maxlength="1000" />
      </Champ>

      <label class="ligne carte carte--remplie prive">
        <span class="flexible">
          <span class="texte-gras"><Icone nom="cadenas" :taille="18" /> {{ t('article.prive') }}</span>
          <span class="texte-secondaire bloc">{{ t('article.priveAide') }}</span>
        </span>
        <input v-model="formulaire.estPrive" type="checkbox" class="interrupteur" role="switch" />
      </label>
      <p v-if="formulaire.estPrive && !article.estPrive" class="bandeau bandeau--alerte"><Icone nom="info" />{{ t('modifierArticle.priveLooks') }}</p>

      <div class="actions actions--ligne">
        <button type="submit" class="bouton" :disabled="enCours">{{ t('commun.enregistrer') }}</button>
        <button type="button" class="bouton bouton--contour" @click="router.back()">{{ t('commun.annuler') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.photos {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.photos__element {
  position: relative;
  width: 96px;
  height: 96px;
}

.photos__element img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 12px;
}

.photos__retirer {
  position: absolute;
  top: -8px;
  right: -8px;
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 50%;
  background: var(--surface);
  box-shadow: var(--ombre);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.photos__ajout {
  width: 96px;
  height: 96px;
  border: 1.5px dashed var(--bordure-champ);
  border-radius: 12px;
  background: var(--surface);
  color: var(--primaire);
  font: 600 13px/1.2 var(--police);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  cursor: pointer;
}

.prive {
  cursor: pointer;
  gap: 14px;
}

.bloc {
  display: block;
  margin-top: 2px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
