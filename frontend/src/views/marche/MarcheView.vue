<script setup>
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BadgeStatut from '@/components/BadgeStatut.vue'
import EtatVide from '@/components/EtatVide.vue'
import FiltreCategories from '@/components/FiltreCategories.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import TuileArticle from '@/components/TuileArticle.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { formatPrix } from '@/utils/prix'

// Maquette 16 : annonces de tous les membres, 20 par page, recherche et filtre par catégorie
const { t } = useI18n()
const session = useSessionStore()
const page = ref(null)
const categories = ref([])
const categorieId = ref(null)
const recherche = ref('')
let minuterie = null

async function charger(numero = 1) {
  const parametres = new URLSearchParams({ page: numero })
  if (categorieId.value) {
    parametres.set('categorie', categorieId.value)
  }
  if (recherche.value.trim()) {
    parametres.set('q', recherche.value.trim())
  }
  page.value = await api(`/annonces?${parametres}`)
}

watch(categorieId, () => charger())
watch(recherche, () => {
  clearTimeout(minuterie)
  minuterie = setTimeout(() => charger(), 300)
})

onMounted(async () => {
  ;[categories.value] = await Promise.all([api('/categories?marche=1'), charger()])
})
</script>

<template>
  <div>
    <EnTete :titre="t('marche.titre')">
      <template v-if="session.utilisateur" #actions>
        <RouterLink :to="{ name: 'conversations' }" class="bouton-rond" :aria-label="t('profil.messages')">
          <Icone nom="commentaire" />
          <span v-if="session.utilisateur.messagesNonLus" class="pastille">{{ session.utilisateur.messagesNonLus }}</span>
        </RouterLink>
      </template>
    </EnTete>
    <div class="page page--serree">
      <div class="saisie-recherche">
        <Icone nom="recherche" :taille="22" />
        <label for="recherche-annonce" class="visuellement-cache">{{ t('marche.rechercher') }}</label>
        <input id="recherche-annonce" v-model="recherche" class="saisie recherche-ronde" type="search" :placeholder="t('marche.rechercher')" />
      </div>
      <div v-if="session.utilisateur" class="grille-2 raccourcis">
        <RouterLink :to="{ name: 'ventes' }" class="bouton bouton--contour"><Icone nom="etiquette" :taille="20" />{{ t('marche.mesVentes') }}</RouterLink>
        <RouterLink :to="{ name: 'achats' }" class="bouton bouton--contour"><Icone nom="marche" :taille="20" />{{ t('marche.mesAchats') }}</RouterLink>
        <RouterLink :to="{ name: 'favoris' }" class="bouton bouton--contour raccourcis__large"><Icone nom="coeur" :taille="20" />{{ t('favoris.titre') }}</RouterLink>
      </div>
      <FiltreCategories v-model="categorieId" :categories="categories" />

      <div v-if="!page" class="grille-tuiles" aria-busy="true">
        <div v-for="n in 6" :key="n" class="miroitement" style="aspect-ratio: 4 / 5" />
      </div>
      <EtatVide v-else-if="!page.total" icone="marche" :titre="t('marche.aucune')" />
      <template v-else>
        <p class="texte-petit">{{ t('marche.parPage') }}</p>
        <div class="grille-tuiles">
          <TuileArticle
            v-for="annonce in page.elements"
            :key="annonce.id"
            :to="{ name: 'annonce', params: { id: annonce.id } }"
            :titre="annonce.article.titre"
            :mise="formatPrix(annonce.prix)"
            :detail="`${t(`etats.${annonce.etat}`)} · @${annonce.vendeur.pseudo}`"
            :photo="annonce.article.photo"
            :famille="annonce.article.famille"
            :graine="annonce.article.id"
          >
            <template v-if="annonce.statut === 'RESERVEE'" #badge><BadgeStatut type="RESERVEE" /></template>
          </TuileArticle>
        </div>
      </template>
      <Pagination v-if="page" :page="page" resume="pagination.annonces" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.recherche-ronde {
  border-radius: 26px;
}

.raccourcis .bouton {
  min-height: 48px;
}

.raccourcis__large {
  grid-column: 1 / -1;
}

@media (min-width: 1024px) {
  .saisie-recherche {
    max-width: 560px;
  }

  .raccourcis {
    max-width: 720px;
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .raccourcis__large {
    grid-column: auto;
  }
}
</style>
