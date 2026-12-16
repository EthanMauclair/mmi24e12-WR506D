<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { ilYA } from '@/utils/dates'

// Maquette 26 : demande d'abonnement, invitation, prêt reçu, réservation annulée…
const { t } = useI18n()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()
const page = ref(null)
const traitees = ref(new Set())

// Où mène chaque notification, et quelles réponses elle propose
function lien(n) {
  const d = n.donnees
  switch (n.type) {
    case 'DEMANDE_ABONNEMENT':
      return { name: 'abonnes' }
    case 'ABONNEMENT_ACCEPTE':
    case 'PRET_RECU':
      return n.acteur ? { name: 'profilMembre', params: { pseudo: n.acteur.pseudo } } : null
    case 'INVITATION_LOGEMENT':
      return d.invitationId ? { name: 'invitation', params: { id: d.invitationId } } : { name: 'logement' }
    case 'DEMANDE_LOGEMENT':
      return d.logementId ? { name: 'membresLogement', params: { id: d.logementId } } : null
    case 'RATTACHEMENT_ACCEPTE':
      return { name: 'logement' }
    case 'RATTACHEMENT_REFUSE':
      return { name: 'rattachement' }
    case 'RESERVATION':
    case 'RESERVATION_ANNULEE':
    case 'VENTE_CONCLUE':
      return d.annonceId ? { name: 'annonce', params: { id: d.annonceId } } : null
    case 'EVALUATION_RECUE':
      return { name: 'evaluations', params: { pseudo: session.utilisateur.pseudo } }
    case 'NOUVEAU_MESSAGE':
      return d.conversationId ? { name: 'conversation', params: { id: d.conversationId } } : null
    case 'LOOK_BROUILLON':
      return { name: 'mesLooks' }
    default:
      return null
  }
}

function reponses(n) {
  const d = n.donnees
  if (n.type === 'DEMANDE_ABONNEMENT' && d.abonnementId) {
    return { accepter: [`/moi/demandes/${d.abonnementId}/acceptation`, 'POST'], refuser: [`/moi/demandes/${d.abonnementId}`, 'DELETE'] }
  }
  if (n.type === 'INVITATION_LOGEMENT' && d.invitationId && !d.acceptee) {
    return { accepter: [`/invitations/${d.invitationId}/acceptation`, 'POST'], refuser: [`/invitations/${d.invitationId}`, 'DELETE'] }
  }
  if (n.type === 'DEMANDE_LOGEMENT' && d.invitationId) {
    return { accepter: [`/invitations/${d.invitationId}/acceptation`, 'POST'], refuser: [`/invitations/${d.invitationId}`, 'DELETE'] }
  }
  if (n.type === 'RATTACHEMENT_DEMANDE' && d.rattachementId) {
    return { accepter: [`/rattachements/${d.rattachementId}/acceptation`, 'POST'], refuser: [`/rattachements/${d.rattachementId}`, 'DELETE'] }
  }
  return null
}

async function repondre(notification, [chemin, methode]) {
  await envoyer(async () => {
    await api(chemin, { methode })
    traitees.value = new Set([...traitees.value, notification.id])
    await session.rafraichir()
  })
}

async function charger(numero = 1) {
  page.value = await api(`/notifications?page=${numero}`)
  if (page.value.nonLues) {
    await api('/notifications/lecture', { methode: 'POST' })
    await session.rafraichir()
  }
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('notifications.titre')" :retour="{ name: 'profil' }" />
    <div class="page page--serree colonne">
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!page" class="pile" aria-busy="true">
        <div v-for="n in 4" :key="n" class="miroitement" style="height: 72px" />
      </div>
      <EtatVide v-else-if="!page.total" icone="cloche" :titre="t('notifications.aucune')" />
      <ul v-else class="carte liste-carte">
        <li v-for="notification in page.elements" :key="notification.id" class="notification" :class="{ 'notification--nouvelle': !notification.lue }">
          <Avatar v-if="notification.acteur" :membre="notification.acteur" :taille="44" />
          <span v-else class="notification__icone"><Icone :nom="notification.type === 'CONTENU_SUPPRIME' ? 'bouclier' : 'cintre'" /></span>
          <div class="flexible pile pile--petite">
            <component :is="lien(notification) ? RouterLink : 'p'" :to="lien(notification) ?? undefined" class="notification__texte">
              <i18n-t :keypath="`notifications.types.${notification.type}`" tag="span" scope="global">
                <template #acteur><strong>@{{ notification.acteur?.pseudo }}</strong></template>
                <template #note>{{ notification.donnees.note }}</template>
                <template #titre><strong>« {{ notification.donnees.titre }} »</strong></template>
                <template #logement><strong>« {{ notification.donnees.logement }} »</strong></template>
                <template #article><strong>« {{ notification.donnees.article }} »</strong></template>
              </i18n-t>
            </component>
            <span class="texte-petit">{{ ilYA(notification.createdAt) }}</span>
            <div v-if="reponses(notification) && !traitees.has(notification.id)" class="ligne">
              <button type="button" class="bouton bouton--petit" :disabled="enCours" @click="repondre(notification, reponses(notification).accepter)">{{ t('commun.accepter') }}</button>
              <button type="button" class="bouton bouton--contour bouton--petit" :disabled="enCours" @click="repondre(notification, reponses(notification).refuser)">{{ t('commun.refuser') }}</button>
            </div>
            <p v-else-if="traitees.has(notification.id)" class="texte-petit"><Icone nom="coche" :taille="14" /> {{ t('notifications.traitee') }}</p>
          </div>
        </li>
      </ul>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.notification {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px;
}

.notification--nouvelle {
  background: #fdf8fa;
}

.notification__icone {
  flex: none;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--primaire-pale);
  color: var(--primaire);
  display: flex;
  align-items: center;
  justify-content: center;
}

.notification__texte {
  color: var(--texte);
  text-decoration: none;
  line-height: 1.45;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 760px;
  }
}
</style>
