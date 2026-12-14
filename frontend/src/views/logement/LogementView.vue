<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Feuille from '@/components/Feuille.vue'
import FiltreCategories from '@/components/FiltreCategories.vue'
import Icone from '@/components/Icone.vue'
import Illustration from '@/components/Illustration.vue'
import VignetteArticle from '@/components/VignetteArticle.vue'
import ChoixLieu from '@/components/logement/ChoixLieu.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useLogementsStore } from '@/stores/logements'
import { useReferentielsStore } from '@/stores/referentiels'
import { useSessionStore } from '@/stores/session'
import { corpsLieu } from '@/utils/lieux'

// Maquettes 04 (aucun logement) et 07 (vue principale)
const { t } = useI18n()
const session = useSessionStore()
const logements = useLogementsStore()
const referentiels = useReferentielsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const logement = ref(null)
const chargement = ref(true)
const categories = ref([])
const categorieId = ref(null)
const ouvertes = ref(new Set())
const invitations = ref({ recues: [], demandes: [] })
const choixLogement = ref(false)

const recherche = ref('')
const resultats = ref(null)
let minuterie = null

const ajoutPiece = ref(false)
const ajoutStockage = ref(null)
const lieu = ref({ typeId: null, nom: '' })

const estAdulte = computed(() => logement.value?.estAdulte && !session.utilisateur?.lectureSeule)
const nbInvitations = computed(() => invitations.value.recues.length + invitations.value.demandes.length)

async function chargerLogement() {
  if (!logements.actifId) {
    logement.value = null
    return
  }
  const parametres = categorieId.value ? `?categorie=${categorieId.value}` : ''
  logement.value = await api(`/logements/${logements.actifId}${parametres}`)
  // Pièces ouvertes par défaut : la première (comme la maquette)
  if (!ouvertes.value.size && logement.value.pieces.length) {
    ouvertes.value = new Set([logement.value.pieces[0].id])
  }
}

async function charger() {
  chargement.value = true
  try {
    await logements.charger()
    const [, listeInvitations] = await Promise.all([chargerLogement(), api('/moi/invitations')])
    invitations.value = listeInvitations
    categories.value = logements.actifId ? await api(`/categories?logement=${logements.actifId}`) : []
  } finally {
    chargement.value = false
  }
}

function basculer(pieceId) {
  const nouvelles = new Set(ouvertes.value)
  if (nouvelles.has(pieceId)) nouvelles.delete(pieceId)
  else nouvelles.add(pieceId)
  ouvertes.value = nouvelles
}

async function changerLogement(id) {
  logements.choisir(id)
  choixLogement.value = false
  categorieId.value = null
  ouvertes.value = new Set()
  recherche.value = ''
  await charger()
}

watch(categorieId, () => chargerLogement())

watch(recherche, (texte) => {
  clearTimeout(minuterie)
  if (texte.trim().length < 2) {
    resultats.value = null
    return
  }
  minuterie = setTimeout(async () => {
    resultats.value = await api(`/logements/${logements.actifId}/recherche?q=${encodeURIComponent(texte.trim())}`)
  }, 300)
})

async function ouvrirAjoutPiece() {
  await referentiels.charger()
  lieu.value = { typeId: null, nom: '' }
  ajoutPiece.value = true
}

async function ouvrirAjoutStockage(piece) {
  await referentiels.charger()
  lieu.value = { typeId: null, nom: '' }
  ajoutStockage.value = piece
}

async function ajouterPiece() {
  await envoyer(async () => {
    const piece = await api(`/logements/${logements.actifId}/pieces`, { methode: 'POST', corps: corpsLieu(lieu.value.typeId, lieu.value.nom, referentiels.typesPieces) })
    ajoutPiece.value = false
    ouvertes.value = new Set([...ouvertes.value, piece.id])
    await chargerLogement()
  })
}

async function ajouterStockage() {
  await envoyer(async () => {
    await api(`/pieces/${ajoutStockage.value.id}/stockages`, { methode: 'POST', corps: corpsLieu(lieu.value.typeId, lieu.value.nom, referentiels.typesStockages) })
    ouvertes.value = new Set([...ouvertes.value, ajoutStockage.value.id])
    ajoutStockage.value = null
    await chargerLogement()
  })
}

const sansStockage = (piece) => piece.nbArticles - piece.stockages.reduce((somme, s) => somme + s.nbArticles, 0)
const texteEmplacement = (article) => [article.emplacement?.piece.nom, article.emplacement?.stockage?.nom].filter(Boolean).join(' › ')

onMounted(charger)
</script>

<template>
  <div v-if="chargement && !logement" class="page" aria-busy="true">
    <div class="miroitement" style="height: 60px; margin-top: 20px" />
    <div class="miroitement" style="height: 84px" />
    <div class="miroitement" style="height: 64px" />
  </div>

  <!-- Maquette 04 : aucun logement -->
  <div v-else-if="!logement" class="page vide">
    <h1 class="titre-page vide__titre">{{ t('logement.titre') }}</h1>
    <RouterLink v-for="invitation in invitations.recues" :key="invitation.id" :to="{ name: 'invitation', params: { id: invitation.id } }" class="bandeau">
      <Icone nom="enveloppe" />{{ t('logement.invitationRecue', { pseudo: invitation.auteur?.pseudo, logement: invitation.logement.nom }) }}
    </RouterLink>
    <!-- Mobile : illustration au-dessus ; ordinateur : texte à gauche, illustration à droite (maquette D04) -->
    <div class="vide__contenu">
      <div class="vide__illustration"><Illustration /></div>
      <div v-if="session.utilisateur.estMineur" class="vide__corps">
        <h2 class="vide__bienvenue">{{ t('logement.mineurTitre') }}</h2>
        <p class="texte-secondaire vide__texte">{{ t('logement.mineurTexte') }}</p>
      </div>
      <div v-else class="vide__corps">
        <div>
          <h2 class="vide__bienvenue">{{ t('logement.bienvenue') }}</h2>
          <p class="texte-secondaire vide__texte">{{ t('logement.bienvenueTexte') }}</p>
        </div>
        <ol class="etapes">
          <li v-for="numero in 3" :key="numero">
            <span class="etapes__numero">{{ numero }}</span>
            <span>
              <span class="etapes__titre">{{ t(`logement.etape${numero}`) }}</span>
              <span class="texte-secondaire">{{ t(`logement.etape${numero}Texte`) }}</span>
            </span>
          </li>
        </ol>
        <RouterLink :to="{ name: 'logementCreer' }" class="bouton bouton--large vide__bouton">{{ t('logement.creerPremier') }}</RouterLink>
      </div>
    </div>
  </div>

  <!-- Maquette 07 : vue principale -->
  <div v-else class="logement">
    <header class="logement__entete">
      <div class="logement__nom">
        <p class="surtitre">{{ t('logement.titre') }}</p>
        <button type="button" class="logement__choix" :aria-label="t('logement.changer', { nom: logement.nom })" @click="choixLogement = true">
          <span class="logement__libelle">{{ logement.nom }}</span>
          <Icone nom="chevronBas" />
        </button>
      </div>
      <div class="ligne">
        <RouterLink :to="{ name: 'membresLogement', params: { id: logement.id } }" class="bouton-rond" :aria-label="t('logement.membres', { n: logement.nbMembres })">
          <Icone nom="membres" />
          <span class="pastille">{{ logement.nbMembres }}</span>
        </RouterLink>
        <button v-if="estAdulte" type="button" class="bouton bouton--contour seulement-ordinateur" @click="ouvrirAjoutPiece">
          <Icone nom="plus" :taille="20" />{{ t('logement.ajouterPiece') }}
        </button>
      </div>
    </header>

    <div class="page">
      <RouterLink v-if="nbInvitations" :to="{ name: 'membresLogement', params: { id: logement.id } }" class="bandeau">
        <Icone nom="enveloppe" />{{ t('logement.invitationsEnAttente', nbInvitations) }}
      </RouterLink>

      <RouterLink :to="{ name: 'generateur' }" class="carte-action">
        <span class="carte-action__icone"><Icone nom="cintre" :taille="28" /></span>
        <span class="flexible">
          <span class="carte-action__titre">{{ t('logement.generer') }}</span>
          <span class="carte-action__texte">{{ t('logement.genererTexte') }}</span>
        </span>
        <Icone nom="chevron" />
      </RouterLink>

      <div class="saisie-recherche">
        <Icone nom="recherche" :taille="22" />
        <label for="recherche-article" class="visuellement-cache">{{ t('logement.rechercher') }}</label>
        <input id="recherche-article" v-model="recherche" class="saisie" type="search" :placeholder="t('logement.rechercher')" />
      </div>

      <template v-if="resultats !== null">
        <h2 class="titre-section">{{ t('logement.resultats', resultats.length) }}</h2>
        <div class="pile pile--petite">
          <VignetteArticle v-for="article in resultats" :key="article.id" :article="article" :detail="texteEmplacement(article)" />
        </div>
      </template>

      <template v-else>
        <div>
          <p class="texte-secondaire seulement-ordinateur filtre-libelle">{{ t('filtre.libelle') }}</p>
          <FiltreCategories v-model="categorieId" :categories="categories" />
        </div>

        <div class="ligne ligne--espacee">
          <h2 class="titre-section">{{ t('logement.pieces') }}</h2>
          <button v-if="estAdulte" type="button" class="bouton bouton--contour bouton--petit seulement-mobile" @click="ouvrirAjoutPiece">
            <Icone nom="plus" :taille="20" />{{ t('logement.ajouterPiece') }}
          </button>
        </div>

        <EtatVide v-if="!logement.pieces.length" icone="piece" :titre="t('logement.aucunePiece')" :texte="t(estAdulte ? 'logement.aucunePieceTexte' : 'logement.aucunePieceMineur')">
          <RouterLink v-if="estAdulte" :to="{ name: 'premiersPas', params: { id: logement.id } }" class="bouton">{{ t('logement.ajoutGuide') }}</RouterLink>
        </EtatVide>

        <div class="pieces">
          <section v-for="piece in logement.pieces" :key="piece.id" class="piece carte">
            <button type="button" class="piece__entete" :aria-expanded="ouvertes.has(piece.id)" @click="basculer(piece.id)">
              <span class="piece__icone"><Icone nom="piece" /></span>
              <span class="flexible">
                <span class="piece__nom">{{ piece.nom }}</span>
                <span class="texte-secondaire">{{ t('logement.resumePiece', { articles: t('commun.articles', piece.nbArticles), stockages: t('commun.stockages', piece.stockages.length) }) }}</span>
              </span>
              <Icone :nom="ouvertes.has(piece.id) ? 'chevronBas' : 'chevron'" :taille="22" />
            </button>
            <div v-if="ouvertes.has(piece.id)" class="piece__contenu">
              <RouterLink v-for="stockage in piece.stockages" :key="stockage.id" :to="{ name: 'stockage', params: { id: stockage.id } }" class="stockage">
                <span class="piece__icone"><Icone nom="stockage" :taille="22" /></span>
                <span class="stockage__nom">{{ stockage.nom }}</span>
                <span class="texte-secondaire">{{ t('commun.articles', stockage.nbArticles) }}</span>
                <Icone nom="chevron" :taille="20" class="gris" />
              </RouterLink>
              <RouterLink v-if="sansStockage(piece) > 0 || !piece.stockages.length" :to="{ name: 'piece', params: { id: piece.id } }" class="stockage">
                <span class="piece__icone"><Icone nom="piece" :taille="22" /></span>
                <span class="stockage__nom">{{ t('logement.toutLaPiece') }}</span>
                <span class="texte-secondaire">{{ t('commun.articles', piece.nbArticles) }}</span>
                <Icone nom="chevron" :taille="20" class="gris" />
              </RouterLink>
              <div v-if="estAdulte" class="piece__ajout">
                <button type="button" class="bouton bouton--contour bouton--large" @click="ouvrirAjoutStockage(piece)">
                  <Icone nom="plus" :taille="20" />{{ t('logement.ajouterStockage') }}
                </button>
              </div>
            </div>
          </section>
        </div>
      </template>
    </div>

    <Feuille :ouverte="choixLogement" :titre="t('logement.mesLogements')" icone="logement" @fermer="choixLogement = false">
      <div class="pile pile--petite">
        <button v-for="l in logements.liste" :key="l.id" type="button" class="choix-logement" :aria-current="l.id === logement.id ? 'true' : undefined" @click="changerLogement(l.id)">
          <Icone nom="logement" />
          <span class="flexible">{{ l.nom }}</span>
          <Icone v-if="l.id === logement.id" nom="coche" />
        </button>
      </div>
      <RouterLink v-if="!session.utilisateur.estMineur" :to="{ name: 'logementCreer' }" class="bouton bouton--contour bouton--large"><Icone nom="plus" :taille="20" />{{ t('logement.creer') }}</RouterLink>
    </Feuille>

    <Feuille :ouverte="ajoutPiece" :titre="t('logement.ajouterPiece')" icone="piece" @fermer="ajoutPiece = false">
      <form class="formulaire" @submit.prevent="ajouterPiece">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <ChoixLieu v-model:type-id="lieu.typeId" v-model:nom="lieu.nom" :types="referentiels.typesPieces" :libelle-nom="t('lieux.nomPiece')" :aide-nom="t('lieux.aideNomPiece')" :erreurs="erreurs" />
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !lieu.typeId">{{ t('commun.ajouter') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="ajoutPiece = false">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>

    <Feuille :ouverte="Boolean(ajoutStockage)" :titre="t('logement.ajouterStockageDans', { piece: ajoutStockage?.nom })" icone="stockage" @fermer="ajoutStockage = null">
      <form class="formulaire" @submit.prevent="ajouterStockage">
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <ChoixLieu v-model:type-id="lieu.typeId" v-model:nom="lieu.nom" :types="referentiels.typesStockages" :libelle-nom="t('lieux.nomStockage')" :aide-nom="t('lieux.aideNomStockage')" :erreurs="erreurs" />
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !lieu.typeId">{{ t('commun.ajouter') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="ajoutStockage = null">{{ t('commun.annuler') }}</button>
      </form>
    </Feuille>
  </div>
</template>

<style scoped>
.flexible {
  flex: 1;
  min-width: 0;
}

.gris {
  color: var(--texte-secondaire);
}

.vide {
  padding-top: 24px;
  gap: 16px;
}

.vide__contenu,
.vide__corps {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.vide__illustration {
  padding: 12px 16px;
  border-radius: 16px;
  background: var(--primaire-pale);
}

.vide__bienvenue {
  margin-bottom: 6px;
  font: 700 22px/1.25 var(--police);
}

.vide__texte {
  font-size: 16px;
  line-height: 1.5;
}

.etapes {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.etapes li {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 60px;
}

.etapes__numero {
  flex: none;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--primaire);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
}

.etapes__titre {
  display: block;
  font-weight: 600;
  line-height: 1.3;
}

.etapes .texte-secondaire {
  display: block;
}

.logement__entete {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px 16px 16px 24px;
}

.logement__nom {
  flex: 1;
  min-width: 0;
}

.logement__choix {
  display: flex;
  align-items: center;
  gap: 6px;
  max-width: 100%;
  min-height: 44px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--texte);
  font: 700 24px/1.2 var(--police);
  cursor: pointer;
}

.logement__libelle {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.filtre-libelle {
  margin-bottom: 10px;
  font-weight: 600;
}

.pieces {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.piece {
  overflow: hidden;
}

.piece__entete {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  min-height: 64px;
  padding: 8px 14px;
  border: 0;
  background: var(--surface);
  color: var(--texte);
  text-align: left;
  cursor: pointer;
}

.piece__icone {
  color: var(--primaire);
  display: flex;
}

.piece__nom {
  display: block;
  font: 700 17px/1.3 var(--police);
}

.piece__entete .texte-secondaire {
  display: block;
}

.piece__contenu {
  border-top: 1px solid var(--separateur);
  background: var(--fond);
}

.stockage {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 56px;
  padding: 0 14px 0 18px;
  border-bottom: 1px solid var(--separateur);
  color: var(--texte);
  text-decoration: none;
}

.stockage:hover {
  background: var(--surface);
}

.stockage__nom {
  flex: 1;
  font-weight: 600;
}

.piece__ajout {
  padding: 12px 14px;
}

.choix-logement {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 56px;
  padding: 0 14px;
  border: 1.5px solid var(--separateur);
  border-radius: 12px;
  background: var(--surface);
  color: var(--texte);
  font: 600 16px var(--police);
  text-align: left;
  cursor: pointer;
}

.choix-logement[aria-current='true'] {
  border-color: var(--primaire);
  background: var(--primaire-pale);
  color: var(--primaire);
}

@media (min-width: 1024px) {
  .vide {
    max-width: 1120px;
  }

  .vide__titre {
    font-size: 34px;
  }

  .vide__corps {
    gap: 20px;
  }

  .vide__illustration {
    padding: 40px;
    border-radius: 24px;
  }

  .vide__bienvenue {
    font-size: 28px;
  }

  .vide__texte {
    max-width: 520px;
    font-size: 18px;
    line-height: 1.55;
  }

  .vide__bouton {
    width: 320px;
    max-width: 100%;
  }

  .logement__entete {
    padding: 0 0 28px;
    align-items: flex-end;
  }

  .logement__choix {
    font-size: 34px;
  }

  .pieces {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr));
    gap: 20px;
    align-items: start;
  }
}

/* Assez de place pour deux colonnes : texte à gauche, illustration à droite (maquette D04) */
@media (min-width: 1280px) {
  .vide__contenu {
    flex-direction: row;
    align-items: center;
    gap: 40px;
  }

  .vide__corps,
  .vide__illustration {
    flex: 1 1 0;
    min-width: 0;
  }

  .vide__illustration {
    order: 1;
  }
}
</style>
