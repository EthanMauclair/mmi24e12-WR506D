<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import CarteLook from '@/components/social/CarteLook.vue'
import VignetteArticle from '@/components/VignetteArticle.vue'
import { api } from '@/services/api'
import { ilYA } from '@/utils/dates'

// Maquettes 14a (looks publiés), 14b (nouveaux articles), 14c (aucun abonnement)
const { t } = useI18n()
const router = useRouter()
const rubrique = ref('looks')
const page = ref(null)
const recherche = ref('')

async function charger(numero = 1) {
  page.value = null
  page.value = await api(`/fil?rubrique=${rubrique.value}&page=${numero}`)
}

function changer(nouvelle) {
  rubrique.value = nouvelle
  charger()
}

function rechercher() {
  router.push({ name: 'recherche', query: recherche.value.trim() ? { q: recherche.value.trim() } : {} })
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('fil.titre')" />
    <div class="page page--serree">
      <form class="saisie-recherche" role="search" @submit.prevent="rechercher">
        <Icone nom="recherche" :taille="22" />
        <label for="recherche-profil" class="visuellement-cache">{{ t('fil.rechercher') }}</label>
        <input id="recherche-profil" v-model="recherche" class="saisie recherche-ronde" type="search" :placeholder="t('fil.rechercher')" />
      </form>
      <div class="segments" role="tablist">
        <button type="button" role="tab" class="segment" :aria-selected="rubrique === 'looks'" :aria-pressed="rubrique === 'looks'" @click="changer('looks')">{{ t('fil.looks') }}</button>
        <button type="button" role="tab" class="segment" :aria-selected="rubrique === 'articles'" :aria-pressed="rubrique === 'articles'" @click="changer('articles')">{{ t('fil.articles') }}</button>
      </div>

      <div v-if="!page" class="pile" aria-busy="true">
        <div v-for="n in 3" :key="n" class="miroitement" style="height: 180px" />
      </div>
      <EtatVide v-else-if="!page.suitQuelquUn" icone="membres" :titre="t('fil.videTitre')" :texte="t('fil.videTexte')">
        <RouterLink :to="{ name: 'recherche' }" class="bouton"><Icone nom="recherche" :taille="20" />{{ t('fil.rechercherProfils') }}</RouterLink>
      </EtatVide>
      <template v-else>
        <p class="texte-petit">{{ t('fil.ordre') }}</p>
        <EtatVide v-if="!page.total" icone="fil" :titre="t(rubrique === 'looks' ? 'fil.aucunLook' : 'fil.aucunArticle')" />
        <div v-else-if="rubrique === 'looks'" class="grille-fil">
          <CarteLook v-for="look in page.elements" :key="look.id" :look="look" />
        </div>
        <div v-else class="grille-fil">
          <VignetteArticle
            v-for="article in page.elements"
            :key="article.id"
            :article="article"
            :detail="`${article.categorie.nom} · @${article.proprietaire.pseudo} · ${ilYA(article.createdAt)}`"
            sans-badges
          />
        </div>
        <Pagination :page="page" @changer="charger" />
      </template>
    </div>
  </div>
</template>

<style scoped>
.recherche-ronde {
  border-radius: 26px;
}

.grille-fil {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

@media (min-width: 1024px) {
  .grille-fil {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 20px;
  }

  .segments {
    max-width: 480px;
  }

  .saisie-recherche {
    max-width: 560px;
  }
}
</style>
