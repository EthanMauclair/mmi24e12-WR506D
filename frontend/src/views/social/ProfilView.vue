<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import BadgeStatut from '@/components/BadgeStatut.vue'
import EtatVide from '@/components/EtatVide.vue'
import FiltreCategories from '@/components/FiltreCategories.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import TuileArticle from '@/components/TuileArticle.vue'
import Etoiles from '@/components/marche/Etoiles.vue'
import BoutonAbonnement from '@/components/social/BoutonAbonnement.vue'
import CarteLook from '@/components/social/CarteLook.vue'
import Signaler from '@/components/social/Signaler.vue'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { formatPrix } from '@/utils/prix'

// Maquettes 12a (mon profil), 12b (autre utilisateur), 12c (compte privé non suivi)
const props = defineProps({ pseudo: { type: String, default: null } })
const { t, n } = useI18n()
const session = useSessionStore()

const pseudoAffiche = computed(() => props.pseudo ?? session.utilisateur?.pseudo)
const profil = ref(null)
const introuvable = ref(false)
const rubrique = ref('collection')
const categorieId = ref(null)
const categories = ref([])
const page = ref(null)
const signalement = ref(false)
const estMoi = computed(() => profil.value?.estMoi)

async function chargerRubrique(numero = 1) {
  page.value = null
  const filtre = categorieId.value && rubrique.value !== 'looks' ? `&categorie=${categorieId.value}` : ''
  page.value = await api(`/profils/${pseudoAffiche.value}/${rubrique.value}?page=${numero}${filtre}`)
}

async function charger() {
  try {
    profil.value = await api(`/profils/${pseudoAffiche.value}`)
  } catch (e) {
    if (e.statut === 404) {
      introuvable.value = true
      return
    }
    throw e
  }
  if (profil.value.voitContenu) {
    categories.value = await api(`/categories?profil=${pseudoAffiche.value}`)
    await chargerRubrique()
  }
}

function changerRubrique(nouvelle) {
  rubrique.value = nouvelle
  categorieId.value = null
  chargerRubrique()
}

watch(categorieId, () => chargerRubrique())
watch(
  () => profil.value?.relation,
  async (relation, ancienne) => {
    // Après un abonnement accepté, le contenu d'un compte privé devient visible
    if (ancienne && relation !== ancienne) {
      await charger()
    }
  },
)

onMounted(charger)
</script>

<template>
  <EtatVide v-if="introuvable" icone="profil" :titre="t('profil.introuvable')" :texte="t('profil.introuvableTexte')" />
  <div v-else-if="profil">
    <header class="profil">
      <Avatar :membre="profil" :taille="72" />
      <div class="flexible">
        <h1 class="profil__pseudo">
          @{{ profil.pseudo }}
          <Icone v-if="profil.estPrive" nom="cadenas" :taille="18" :libelle="t('profil.prive')" />
        </h1>
        <div v-if="profil.voitContenu" class="profil__compteurs">
          <component :is="estMoi ? RouterLink : 'span'" :to="estMoi ? { name: 'abonnes' } : undefined" class="compteur">
            <span class="compteur__nombre">{{ profil.nbAbonnes }}</span>
            <span class="texte-secondaire">{{ t('profil.abonnes', profil.nbAbonnes) }}</span>
          </component>
          <span class="compteur">
            <span class="compteur__nombre">{{ profil.nbAbonnements }}</span>
            <span class="texte-secondaire">{{ t('profil.abonnements', profil.nbAbonnements) }}</span>
          </span>
        </div>
      </div>
      <div v-if="estMoi" class="profil__boutons">
        <RouterLink :to="{ name: 'notifications' }" class="bouton-rond" :aria-label="t('profil.notifications', session.utilisateur.notificationsNonLues)">
          <Icone nom="cloche" />
          <span v-if="session.utilisateur.notificationsNonLues" class="point" />
        </RouterLink>
        <RouterLink :to="{ name: 'parametres' }" class="bouton-rond" :aria-label="t('parametres.titre')"><Icone nom="reglages" /></RouterLink>
      </div>
      <button v-else-if="profil.peutSignaler" type="button" class="bouton-icone" :aria-label="t('profil.signaler')" @click="signalement = true">
        <Icone nom="drapeau" />
      </button>
    </header>

    <div class="page">
      <RouterLink v-if="profil.evaluations.nombre" :to="{ name: 'evaluations', params: { pseudo: profil.pseudo } }" class="notes">
        <Etoiles :note="profil.evaluations.moyenne" /><span class="texte-gras">{{ n(profil.evaluations.moyenne) }}</span>
        <span class="texte-secondaire">{{ t('evaluations.nombre', profil.evaluations.nombre) }}</span>
      </RouterLink>
      <p v-if="profil.bio" class="bio">{{ profil.bio }}</p>
      <BoutonAbonnement v-if="!estMoi" v-model:relation="profil.relation" :membre="profil" class="bouton--large abonnement" />

      <nav v-if="estMoi" class="raccourcis" :aria-label="t('profil.raccourcis')">
        <RouterLink :to="{ name: 'mesLooks' }" class="puce"><Icone nom="cintre" :taille="18" />{{ t('profil.mesLooks') }}</RouterLink>
        <RouterLink :to="{ name: 'prets' }" class="puce"><Icone nom="pret" :taille="18" />{{ t('profil.mesPrets') }}</RouterLink>
        <RouterLink :to="{ name: 'tableauDeBord' }" class="puce"><Icone nom="statistiques" :taille="18" />{{ t('profil.tableauDeBord') }}</RouterLink>
        <RouterLink :to="{ name: 'conversations' }" class="puce">
          <Icone nom="commentaire" :taille="18" />{{ t('profil.messages') }}
          <span v-if="session.utilisateur.messagesNonLus" class="badge badge--plein">{{ session.utilisateur.messagesNonLus }}</span>
        </RouterLink>
        <RouterLink v-if="session.utilisateur.estAdmin" :to="{ name: 'admin' }" class="puce"><Icone nom="bouclier" :taille="18" />{{ t('nav.backOffice') }}</RouterLink>
      </nav>

      <!-- Maquette 12c : compte privé non suivi -->
      <section v-if="!profil.voitContenu" class="prive carte">
        <span class="prive__icone"><Icone nom="cadenas" :taille="28" /></span>
        <h2 class="titre-section">{{ t('profil.comptePrive') }}</h2>
        <p class="texte-secondaire">{{ t('profil.priveTexte') }}</p>
      </section>

      <template v-else>
        <div class="onglets" role="tablist" :aria-label="t('profil.contenu')">
          <button v-for="r in ['en-vente', 'collection', 'looks']" :key="r" type="button" role="tab" class="onglet" :aria-selected="rubrique === r" @click="changerRubrique(r)">
            {{ t(`profil.rubriques.${r}`) }}
          </button>
        </div>
        <FiltreCategories v-if="rubrique !== 'looks'" v-model="categorieId" :categories="categories" />

        <div v-if="!page" class="grille-tuiles" aria-busy="true">
          <div v-for="n in 4" :key="n" class="miroitement" style="aspect-ratio: 4 / 5" />
        </div>
        <EtatVide v-else-if="!page.total" :icone="rubrique === 'looks' ? 'cintre' : 'vetement'" :titre="t(`profil.vide.${rubrique}`)" />
        <div v-else-if="rubrique === 'looks'" class="grille-looks">
          <CarteLook v-for="look in page.elements" :key="look.id" :look="look" sans-auteur />
        </div>
        <div v-else-if="rubrique === 'en-vente'" class="grille-tuiles">
          <TuileArticle
            v-for="annonce in page.elements"
            :key="annonce.id"
            :to="{ name: 'annonce', params: { id: annonce.id } }"
            :titre="annonce.article.titre"
            :detail="t(`etats.${annonce.etat}`)"
            :mise="formatPrix(annonce.prix)"
            :photo="annonce.article.photo"
            :famille="annonce.article.famille"
            :graine="annonce.article.id"
          >
            <template v-if="annonce.statut === 'RESERVEE'" #badge><BadgeStatut type="RESERVEE" /></template>
          </TuileArticle>
        </div>
        <div v-else class="grille-tuiles">
          <TuileArticle
            v-for="article in page.elements"
            :key="article.id"
            :to="{ name: 'article', params: { id: article.id } }"
            :titre="article.titre"
            :detail="article.categorie.nom"
            :photo="article.photo"
            :famille="article.famille"
            :graine="article.id"
          />
        </div>
        <Pagination v-if="page" :page="page" @changer="chargerRubrique" />
      </template>
    </div>

    <Signaler v-if="signalement" :ouverte="signalement" type="PROFIL" :cible-id="profil.id" @fermer="signalement = false" />
  </div>
</template>

<style scoped>
.profil {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px 24px 16px;
}

.profil__pseudo {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 4px;
  font: 700 22px/1.2 var(--police);
  overflow-wrap: anywhere;
}

.profil__compteurs {
  display: flex;
  gap: 24px;
}

.compteur {
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-height: 44px;
  color: var(--texte);
  text-decoration: none;
}

.compteur__nombre {
  font: 700 18px/1.2 var(--police);
}

.profil__boutons {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.bio {
  line-height: 1.5;
  white-space: pre-line;
}

.notes {
  align-self: flex-start;
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 2px 8px;
  min-height: 44px;
  color: var(--texte);
}

.raccourcis {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  margin: 0 -24px;
  padding: 2px 24px;
  scrollbar-width: none;
}

.prive {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 32px 20px;
  text-align: center;
}

.prive__icone {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: var(--primaire-pale);
  color: var(--primaire);
  display: flex;
  align-items: center;
  justify-content: center;
}

.grille-looks {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

@media (min-width: 1024px) {
  .profil {
    padding: 0 0 28px;
    gap: 24px;
  }

  .profil :deep(.avatar) {
    width: 112px !important;
    height: 112px !important;
    font-size: 36px !important;
  }

  .profil__pseudo {
    font-size: 34px;
  }

  .profil__boutons {
    flex-direction: row;
  }

  .abonnement {
    width: auto;
    align-self: flex-start;
    min-width: 240px;
  }

  .raccourcis {
    flex-wrap: wrap;
    margin: 0;
    padding: 0;
  }

  .onglets {
    max-width: 560px;
  }

  .grille-looks {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
  }
}
</style>
