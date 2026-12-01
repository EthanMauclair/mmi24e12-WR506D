<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Champ from '@/components/Champ.vue'
import Icone from '@/components/Icone.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'

// Membres du logement, demandes à rejoindre, invitation par nom d'utilisateur ou par lien (maquette 28a)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const session = useSessionStore()
const invitation = useEnvoi()
const action = useEnvoi()

const logement = ref(null)
const demandes = ref([])
const lien = ref(null)
const pseudo = ref('')
const envoyee = ref('')
const copie = ref(false)

const estAdulte = computed(() => logement.value?.estAdulte && !session.utilisateur?.lectureSeule)
const seulAdulte = computed(() => logement.value?.membres.filter((m) => m.role === 'ADULTE').length === 1 && logement.value?.estAdulte)

async function charger() {
  logement.value = await api(`/logements/${props.id}`)
  const invitations = await api('/moi/invitations')
  demandes.value = invitations.demandes.filter((d) => d.logement.id === logement.value.id)
  if (estAdulte.value) {
    lien.value = await api(`/logements/${props.id}/lien-invitation`)
  }
}

async function inviter() {
  await invitation.envoyer(async () => {
    const reponse = await api(`/logements/${props.id}/invitations`, { methode: 'POST', corps: { pseudo: pseudo.value.trim() } })
    envoyee.value = reponse.membre.pseudo
    pseudo.value = ''
  })
}

async function copierLien() {
  try {
    await navigator.clipboard.writeText(lien.value.lien)
    copie.value = true
    setTimeout(() => (copie.value = false), 2500)
  } catch {
    copie.value = false
  }
}

async function repondre(demande, accepter) {
  await action.envoyer(async () => {
    await api(accepter ? `/invitations/${demande.id}/acceptation` : `/invitations/${demande.id}`, { methode: accepter ? 'POST' : 'DELETE' })
    await charger()
  })
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('membres.titre')" :sous-titre="logement?.nom" :retour="{ name: 'logement' }" />
    <div v-if="logement" class="page">
      <p v-if="action.erreur.value" class="bandeau bandeau--erreur" role="alert">{{ action.erreur.value }}</p>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('membres.liste', logement.membres.length) }}</h2>
        <ul class="carte liste-carte">
          <li v-for="membre in logement.membres" :key="membre.id" class="membre">
            <Avatar :membre="membre" :taille="44" />
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: membre.pseudo } }" class="membre__pseudo">@{{ membre.pseudo }}</RouterLink>
            <span v-if="membre.estMoi" class="badge">{{ t('membres.toi') }}</span>
            <span class="badge" :class="{ 'badge--prete': membre.role === 'MINEUR' }">{{ t(`membres.role.${membre.role}`) }}</span>
          </li>
        </ul>
      </section>

      <section v-if="demandes.length" class="pile pile--petite">
        <h2 class="titre-section">{{ t('membres.demandes') }}</h2>
        <ul class="carte liste-carte">
          <li v-for="demande in demandes" :key="demande.id" class="membre membre--demande">
            <Avatar :membre="demande.membre" :taille="44" />
            <span class="membre__pseudo flexible">@{{ demande.membre.pseudo }}</span>
            <template v-if="estAdulte">
              <button type="button" class="bouton bouton--petit" :disabled="action.enCours.value" @click="repondre(demande, true)">{{ t('commun.accepter') }}</button>
              <button type="button" class="bouton bouton--contour bouton--petit" :disabled="action.enCours.value" @click="repondre(demande, false)">{{ t('commun.refuser') }}</button>
            </template>
          </li>
        </ul>
      </section>

      <section v-if="estAdulte" class="pile">
        <h2 class="titre-section">{{ t('membres.inviter') }}</h2>
        <div class="carte carte--remplie pile">
          <h3 class="sous-titre"><Icone nom="profil" :taille="20" />{{ t('membres.parNom') }}</h3>
          <form class="formulaire" @submit.prevent="inviter">
            <p v-if="envoyee" class="bandeau bandeau--succes" role="status"><Icone nom="coche" />{{ t('membres.invitationEnvoyee', { pseudo: envoyee }) }}</p>
            <Champ v-slot="{ attributs }" :libelle="t('champs.pseudo')" :erreur="invitation.erreurs.value.pseudo || invitation.erreur.value">
              <input v-bind="attributs" v-model="pseudo" class="saisie" autocapitalize="none" spellcheck="false" :placeholder="t('membres.pseudoExemple')" />
            </Champ>
            <button type="submit" class="bouton bouton--large" :disabled="invitation.enCours.value || !pseudo.trim()"><Icone nom="enveloppe" :taille="20" />{{ t('membres.envoyer') }}</button>
          </form>
          <p class="ou" aria-hidden="true"><span />{{ t('commun.ou') }}<span /></p>
          <h3 class="sous-titre"><Icone nom="lien" :taille="20" />{{ t('membres.parLien') }}</h3>
          <Champ v-if="lien" v-slot="{ attributs }" :libelle="t('membres.lien')" :aide="t('membres.lienAide')">
            <input v-bind="attributs" class="saisie" :value="lien.lien" readonly @focus="$event.target.select()" />
          </Champ>
          <button type="button" class="bouton bouton--contour bouton--large" @click="copierLien">
            <Icone :nom="copie ? 'coche' : 'copier'" :taille="20" />{{ t(copie ? 'membres.lienCopie' : 'membres.copier') }}
          </button>
        </div>
      </section>

      <RouterLink :to="{ name: 'quitterLogement', params: { id: logement.id } }" class="bouton bouton--danger-contour bouton--large">
        <Icone nom="sortie" :taille="20" />{{ t(seulAdulte ? 'quitter.supprimer' : 'quitter.quitter') }}
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
.membre {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 64px;
  padding: 8px 14px;
  flex-wrap: wrap;
}

.membre__pseudo {
  flex: 1;
  min-width: 0;
  font-weight: 600;
  color: var(--texte);
  text-decoration: none;
}

.sous-titre {
  display: flex;
  align-items: center;
  gap: 8px;
  font: 700 16px/1.3 var(--police);
}

.ou {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--texte-secondaire);
  font-size: 14px;
}

.ou span {
  flex: 1;
  height: 1px;
  background: var(--separateur);
}

@media (min-width: 1024px) {
  .page {
    max-width: 720px;
  }
}
</style>
