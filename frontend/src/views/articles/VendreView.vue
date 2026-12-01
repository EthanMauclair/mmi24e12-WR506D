<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import RappelArticle from '@/components/articles/RappelArticle.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { jourCourt } from '@/utils/dates'

// Maquettes 18a (mise en vente) et 18b (impossible : l'article est prêté)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const ETATS = ['NEUF', 'TRES_BON_ETAT', 'BON_ETAT', 'USE']
const article = ref(null)
const prix = ref('')
const etat = ref('TRES_BON_ETAT')
const prete = computed(() => article.value?.statut === 'PRETE')

async function vendre() {
  await envoyer(async () => {
    const annonce = await api(`/articles/${props.id}/annonce`, { methode: 'POST', corps: { prix: Number(String(prix.value).replace(',', '.')), etat: etat.value } })
    router.replace({ name: 'annonce', params: { id: annonce.id } })
  })
}

onMounted(async () => {
  article.value = await api(`/articles/${props.id}`)
})
</script>

<template>
  <div>
    <EnTete :titre="t('vendre.titre')" :retour="{ name: 'article', params: { id: props.id } }" />
    <form v-if="article" class="page formulaire colonne" novalidate @submit.prevent="vendre">
      <RappelArticle :article="article" />
      <p v-if="prete" class="bandeau bandeau--alerte" role="note">
        <Icone nom="alerte" />{{ t('vendre.prete', { nom: article.pret?.emprunteurNom, date: article.pret ? jourCourt(article.pret.datePret) : '' }) }}
      </p>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

      <Champ v-slot="{ attributs }" :libelle="t('vendre.prix')" :aide="prete ? t('vendre.indisponible') : t('vendre.prixAide')" :erreur="erreurs.prix">
        <div class="prix">
          <input v-bind="attributs" v-model="prix" class="saisie" inputmode="decimal" :disabled="prete" placeholder="0" />
          <span class="prix__euro" aria-hidden="true">€</span>
        </div>
      </Champ>

      <Champ v-slot="{ attributs }" :libelle="t('vendre.etat')" :aide="t('vendre.etatAide')" :erreur="erreurs.etat">
        <select v-bind="attributs" v-model="etat" class="saisie" :disabled="prete">
          <option v-for="e in ETATS" :key="e" :value="e">{{ t(`etats.${e}`) }}</option>
        </select>
      </Champ>

      <p class="bandeau bandeau--info"><Icone nom="info" />{{ t('vendre.info') }}</p>

      <div class="actions actions--ligne">
        <button type="submit" class="bouton" :disabled="enCours || prete || !prix"><Icone nom="etiquette" :taille="20" />{{ t('article.vendre') }}</button>
        <RouterLink v-if="prete" :to="{ name: 'prets' }" class="bouton bouton--contour">{{ t('vendre.voirPrets') }}</RouterLink>
        <button v-else type="button" class="bouton bouton--contour" @click="router.back()">{{ t('commun.annuler') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.prix {
  position: relative;
}

.prix .saisie {
  padding-right: 40px;
}

.prix__euro {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  font-weight: 600;
  color: var(--texte-secondaire);
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 720px;
  }
}
</style>
