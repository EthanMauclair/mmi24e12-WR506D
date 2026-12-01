<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import TuileArticle from '@/components/TuileArticle.vue'
import ActionsCompte from '@/components/admin/ActionsCompte.vue'
import StatutCompte from '@/components/admin/StatutCompte.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import CarteAnnonce from '@/components/marche/CarteAnnonce.vue'
import CarteLook from '@/components/social/CarteLook.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { formatDate, ilYA } from '@/utils/dates'

/**
 * Inspection d'un compte (signalement d'un profil) : contenus publics, commentaires, annonces, historique,
 * et ses conversations du marché, en lecture seule. Chaque lecture de conversation est inscrite au journal.
 */
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const { enCours, erreur, envoyer } = useEnvoi()

const compte = ref(null)
const conversations = ref(null)
const ouverte = ref(null)

async function charger() {
  compte.value = await api(`/admin/comptes/${props.id}`)
}

async function agir(chemin) {
  await envoyer(async () => {
    await api(chemin, { methode: 'DELETE' })
    await charger()
  })
}

async function lireConversations() {
  await envoyer(async () => {
    conversations.value = await api(`/admin/comptes/${props.id}/conversations`)
  })
}

async function lireConversation(id) {
  await envoyer(async () => {
    ouverte.value = await api(`/admin/conversations/${id}`)
  })
}

const date = (iso) => (iso ? formatDate(new Date(iso), { day: 'numeric', month: 'long', year: 'numeric' }) : '—')

onMounted(charger)
</script>

<template>
  <div v-if="compte">
    <EnTete :titre="`@${compte.pseudo}`" :sous-titre="t('admin.inspection.sousTitre')" :retour="{ name: 'adminComptes' }">
      <template #actions><StatutCompte :statut="compte.statut" /></template>
    </EnTete>
    <div class="page">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <ActionsCompte :compte="compte" class="actions-haut" @change="charger" @supprime="router.replace({ name: 'adminComptes' })" />

      <section class="carte carte--remplie pile">
        <div class="ligne">
          <Avatar :membre="compte" :taille="64" />
          <div class="flexible">
            <p class="texte-gras">@{{ compte.pseudo }}</p>
            <p class="texte-secondaire">{{ t('admin.comptes.inscritLe', { date: date(compte.createdAt) }) }}</p>
          </div>
          <button v-if="compte.avatar" type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="enCours" @click="agir(`/admin/comptes/${compte.id}/avatar`)">{{ t('admin.inspection.retirerPhoto') }}</button>
        </div>
        <div v-if="compte.bio" class="bio">
          <p>{{ compte.bio }}</p>
          <button type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="enCours" @click="agir(`/admin/comptes/${compte.id}/bio`)">{{ t('admin.inspection.retirerBio') }}</button>
        </div>
        <dl class="details">
          <div><dt>{{ t('admin.inspection.derniereConnexion') }}</dt><dd>{{ date(compte.derniereConnexionAt) }}</dd></div>
          <div><dt>{{ t('admin.inspection.compte') }}</dt><dd>{{ t(compte.estPrive ? 'parametres.prive' : 'parametres.public') }}{{ compte.estMineur ? ` · ${t('membres.role.MINEUR')}` : '' }}</dd></div>
          <div><dt>{{ t('profil.abonnes', compte.nbAbonnes) }}</dt><dd>{{ compte.nbAbonnes }}</dd></div>
          <div><dt>{{ t('profil.abonnements', compte.nbAbonnements) }}</dt><dd>{{ compte.nbAbonnements }}</dd></div>
          <div><dt>{{ t('admin.inspection.reservationsAnnulees') }}</dt><dd>{{ compte.reservationsAnnulees }}</dd></div>
        </dl>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.signalements') }}</h2>
        <p v-if="!compte.signalements.length" class="texte-secondaire">{{ t('admin.inspection.aucunSignalement') }}</p>
        <ul v-else class="carte liste-carte">
          <li v-for="s in compte.signalements" :key="s.id" class="element">
            <span class="flexible">
              <span class="texte-gras bloc">{{ t(`admin.cibles.${s.cibleType}`) }} · {{ t(`motifs.${s.motif}`) }}</span>
              <span class="texte-secondaire">« {{ s.extrait }} » · {{ ilYA(s.createdAt) }}</span>
            </span>
            <span class="badge" :class="{ 'badge--reserve': s.statut === 'OUVERT' }">{{ s.decision ? t(`admin.decisions.${s.decision}`) : t('admin.signalements.ouvert') }}</span>
          </li>
        </ul>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.sanctions') }}</h2>
        <p v-if="!compte.sanctions.length" class="texte-secondaire">{{ t('admin.inspection.aucuneSanction') }}</p>
        <ul v-else class="carte liste-carte">
          <li v-for="(s, index) in compte.sanctions" :key="index" class="element">
            <span class="flexible">{{ t(`admin.actions.${s.action}`) }} · @{{ s.administrateur }}</span>
            <span class="texte-petit">{{ date(s.createdAt) }}</span>
          </li>
        </ul>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.conversations', { n: compte.nbConversations }) }}</h2>
        <p class="bandeau bandeau--alerte"><Icone nom="journal" />{{ t('admin.inspection.conversationsAvertissement') }}</p>
        <button v-if="!conversations && compte.nbConversations" type="button" class="bouton bouton--contour" :disabled="enCours" @click="lireConversations">{{ t('admin.inspection.lireConversations') }}</button>
        <ul v-if="conversations" class="carte liste-carte">
          <li v-for="c in conversations.elements" :key="c.id" class="conversation">
            <button type="button" class="element element--bouton" :aria-expanded="ouverte?.id === c.id" @click="lireConversation(c.id)">
              <span class="flexible">
                <span class="texte-gras bloc">@{{ c.acheteur.pseudo }} ↔ @{{ c.vendeur.pseudo }}</span>
                <span class="texte-secondaire">{{ c.annonce.article.titre }}</span>
              </span>
              <Icone :nom="ouverte?.id === c.id ? 'chevronBas' : 'chevron'" />
            </button>
            <ol v-if="ouverte?.id === c.id" class="messages">
              <li v-for="m in ouverte.messages" :key="m.id">
                <span class="texte-gras">@{{ m.expediteur.pseudo }}</span> <span class="texte-petit">· {{ ilYA(m.envoyeAt) }}</span>
                <p>{{ m.contenu }}</p>
              </li>
            </ol>
          </li>
        </ul>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.commentaires') }}</h2>
        <p v-if="!compte.commentaires.length" class="texte-secondaire">{{ t('admin.inspection.aucunCommentaire') }}</p>
        <ul v-else class="carte liste-carte">
          <li v-for="c in compte.commentaires" :key="c.id" class="element">
            <span class="flexible">
              <span class="bloc">{{ c.contenu }}</span>
              <RouterLink :to="c.cible.type === 'LOOK' ? { name: 'look', params: { id: c.cible.id } } : { name: 'article', params: { id: c.cible.id } }" class="texte-petit">
                {{ c.cible.titre }} · {{ ilYA(c.createdAt) }}
              </RouterLink>
            </span>
            <button type="button" class="bouton-icone danger" :aria-label="t('commentaires.supprimer')" :disabled="enCours" @click="agir(`/commentaires/${c.id}`)"><Icone nom="poubelle" :taille="20" /></button>
          </li>
        </ul>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.annonces') }}</h2>
        <p v-if="!compte.annonces.length" class="texte-secondaire">{{ t('admin.inspection.aucuneAnnonce') }}</p>
        <div v-else class="pile pile--petite">
          <CarteAnnonce v-for="annonce in compte.annonces" :key="annonce.id" :annonce="annonce">
            <button v-if="['EN_VENTE', 'RESERVEE'].includes(annonce.statut)" type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="enCours" @click="agir(`/annonces/${annonce.id}`)">{{ t('admin.inspection.retirerAnnonce') }}</button>
          </CarteAnnonce>
        </div>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.looks') }}</h2>
        <EtatVide v-if="!compte.looks.length" icone="cintre" :titre="t('profil.vide.looks')" />
        <div v-else class="grille-looks">
          <CarteLook v-for="look in compte.looks" :key="look.id" :look="look" sans-auteur />
        </div>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.inspection.collection') }}</h2>
        <EtatVide v-if="!compte.collection.length" icone="vetement" :titre="t('profil.vide.collection')" />
        <div v-else class="grille-tuiles">
          <TuileArticle v-for="a in compte.collection" :key="a.id" :to="{ name: 'article', params: { id: a.id } }" :titre="a.titre" :detail="a.categorie.nom" :photo="a.photo" :famille="a.famille" :graine="a.id" />
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.bloc {
  display: block;
}

.bio {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  padding: 12px;
  border-radius: 12px;
  background: var(--fond);
  white-space: pre-line;
}

.element {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  min-height: 56px;
  padding: 10px 14px;
}

.element--bouton {
  border: 0;
  background: none;
  color: var(--texte);
  text-align: left;
  cursor: pointer;
  font: inherit;
}

.messages {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 0 14px 14px;
}

.danger {
  color: var(--danger);
}

.grille-looks {
  display: grid;
  gap: 12px;
}

@media (min-width: 1024px) {
  .actions-haut {
    max-width: 560px;
  }

  .grille-looks {
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  }
}
</style>
