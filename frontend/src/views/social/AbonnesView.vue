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

// Maquettes 27a (abonnés, amis) et 27b (demandes en attente d'un compte privé)
const { t } = useI18n()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()
const onglet = ref('abonnes')
const abonnes = ref(null)
const demandes = ref(null)

async function charger(page = 1) {
  ;[abonnes.value, demandes.value] = await Promise.all([api(`/moi/abonnes?page=${onglet.value === 'abonnes' ? page : 1}`), api(`/moi/demandes?page=${onglet.value === 'demandes' ? page : 1}`)])
}

async function agir(chemin, methode) {
  await envoyer(async () => {
    await api(chemin, { methode })
    await charger()
    await session.rafraichir()
  })
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('abonnes.titre')" :retour="{ name: 'profil' }" />
    <div class="page page--serree colonne">
      <div class="onglets" role="tablist">
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'abonnes'" @click="onglet = 'abonnes'">{{ t('abonnes.abonnes', { n: abonnes?.total ?? 0 }) }}</button>
        <button type="button" role="tab" class="onglet" :aria-selected="onglet === 'demandes'" @click="onglet = 'demandes'">{{ t('abonnes.demandes', { n: demandes?.total ?? 0 }) }}</button>
      </div>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>

      <template v-if="onglet === 'abonnes' && abonnes">
        <EtatVide v-if="!abonnes.total" icone="membres" :titre="t('abonnes.aucun')" />
        <ul v-else class="carte liste-carte">
          <li v-for="abonne in abonnes.elements" :key="abonne.id" class="abonne">
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: abonne.pseudo } }" class="abonne__lien">
              <Avatar :membre="abonne" :taille="44" />
              <span class="texte-gras">@{{ abonne.pseudo }}</span>
              <span v-if="abonne.estAmi" class="badge badge--categorie"><Icone nom="etoile" :taille="13" />{{ t('abonnes.ami') }}</span>
            </RouterLink>
            <div class="abonne__actions">
              <button v-if="abonne.estAmi" type="button" class="bouton bouton--contour bouton--petit" :disabled="enCours" @click="agir(`/moi/abonnes/${abonne.pseudo}/ami`, 'DELETE')">{{ t('abonnes.retirerAmi') }}</button>
              <button v-else type="button" class="bouton bouton--petit" :disabled="enCours" @click="agir(`/moi/abonnes/${abonne.pseudo}/ami`, 'PUT')">{{ t('abonnes.promouvoir') }}</button>
              <button type="button" class="bouton bouton--danger-contour bouton--petit" :disabled="enCours" @click="agir(`/moi/abonnes/${abonne.pseudo}`, 'DELETE')">{{ t('abonnes.supprimer') }}</button>
            </div>
          </li>
        </ul>
        <p class="texte-petit">{{ t('abonnes.amisAide') }}</p>
        <Pagination :page="abonnes" @changer="charger" />
      </template>

      <template v-if="onglet === 'demandes' && demandes">
        <p v-if="session.utilisateur.estPrive" class="bandeau bandeau--info"><Icone nom="cadenas" />{{ t('abonnes.demandesAide') }}</p>
        <EtatVide v-if="!demandes.total" icone="membres" :titre="t('abonnes.aucuneDemande')" />
        <ul v-else class="carte liste-carte">
          <li v-for="demande in demandes.elements" :key="demande.id" class="abonne">
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: demande.membre.pseudo } }" class="abonne__lien">
              <Avatar :membre="demande.membre" :taille="44" />
              <span class="texte-gras">@{{ demande.membre.pseudo }}</span>
            </RouterLink>
            <div class="abonne__actions">
              <button type="button" class="bouton bouton--petit" :disabled="enCours" @click="agir(`/moi/demandes/${demande.id}/acceptation`, 'POST')">{{ t('commun.accepter') }}</button>
              <button type="button" class="bouton bouton--contour bouton--petit" :disabled="enCours" @click="agir(`/moi/demandes/${demande.id}`, 'DELETE')">{{ t('commun.refuser') }}</button>
            </div>
          </li>
        </ul>
        <Pagination :page="demandes" @changer="charger" />
      </template>
    </div>
  </div>
</template>

<style scoped>
.abonne {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px 12px;
  padding: 12px 14px;
}

.abonne__lien {
  flex: 1 1 200px;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--texte);
  text-decoration: none;
}

.abonne__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
