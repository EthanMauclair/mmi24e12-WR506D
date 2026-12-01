<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Feuille from '@/components/Feuille.vue'
import Icone from '@/components/Icone.vue'
import StatutCompte from '@/components/admin/StatutCompte.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { ilYA } from '@/utils/dates'

// Un signalement et sa décision : garder, supprimer le contenu, sanctionner l'auteur (inscrit au journal)
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const { enCours, erreur, envoyer } = useEnvoi()
const groupe = ref(null)
const decision = ref(null)

// Lien vers le contenu signalé, pour le voir en contexte
const lienCible = computed(() => {
  const g = groupe.value
  if (!g) {
    return null
  }
  return {
    PROFIL: { name: 'adminCompte', params: { id: g.cibleId } },
    LOOK: { name: 'look', params: { id: g.cibleId } },
    ANNONCE: { name: 'annonce', params: { id: g.cibleId } },
    COMMENTAIRE: null,
  }[g.cibleType]
})

async function charger() {
  groupe.value = await api(`/admin/signalements/${props.id}`)
}

async function decider() {
  await envoyer(async () => {
    await api(`/admin/signalements/${props.id}/decision`, { methode: 'POST', corps: { decision: decision.value } })
    decision.value = null
    await charger()
  })
}

onMounted(charger)
</script>

<template>
  <div v-if="groupe">
    <EnTete :titre="t(`admin.cibles.${groupe.cibleType}`)" :sous-titre="t('admin.signalements.nombre', groupe.nombre)" :retour="{ name: 'adminSignalements' }" />
    <div class="page colonne">
      <section class="carte carte--remplie pile">
        <p class="surtitre">{{ t('admin.signalements.contenu') }}</p>
        <p class="extrait">« {{ groupe.extrait }} »</p>
        <RouterLink v-if="lienCible" :to="lienCible" class="lien">{{ t(groupe.cibleType === 'PROFIL' ? 'admin.signalements.inspecter' : 'admin.signalements.voirContenu') }}</RouterLink>
      </section>

      <section v-if="groupe.membreSignale" class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.signalements.membre') }}</h2>
        <RouterLink :to="{ name: 'adminCompte', params: { id: groupe.membreSignale.id } }" class="membre carte">
          <Avatar :membre="groupe.membreSignale" :taille="44" />
          <span class="flexible texte-gras">@{{ groupe.membreSignale.pseudo }}</span>
          <StatutCompte :statut="groupe.membreSignale.statut" />
          <Icone nom="chevron" />
        </RouterLink>
      </section>

      <section class="pile pile--petite">
        <h2 class="titre-section">{{ t('admin.signalements.motifs') }}</h2>
        <ul class="carte liste-carte">
          <li v-for="s in groupe.signalements" :key="s.id" class="motif">
            <p class="texte-gras">{{ t(`motifs.${s.motif}`) }}</p>
            <p v-if="s.precision">« {{ s.precision }} »</p>
            <p class="texte-petit">{{ s.signaleur ? `@${s.signaleur.pseudo}` : t('admin.signalements.compteSupprime') }} · {{ ilYA(s.createdAt) }}</p>
          </li>
        </ul>
      </section>

      <p v-if="groupe.statut === 'TRAITE'" class="bandeau bandeau--succes"><Icone nom="coche" />{{ t('admin.signalements.decide', { decision: t(`admin.decisions.${groupe.decision}`), admin: groupe.traitePar ?? '—', quand: ilYA(groupe.traiteAt) }) }}</p>
      <section v-else class="pile">
        <h2 class="titre-section">{{ t('admin.signalements.decision') }}</h2>
        <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
        <div class="decisions">
          <button
            v-for="d in groupe.decisionsPossibles"
            :key="d"
            type="button"
            class="bouton"
            :class="d === 'CLASSE_SANS_SUITE' ? 'bouton--contour' : d.includes('BANNI') || d === 'COMPTE_SUPPRIME' ? 'bouton--danger' : 'bouton--danger-contour'"
            @click="decision = d"
          >
            {{ t(`admin.decisions.${d}`) }}
          </button>
        </div>
      </section>
    </div>

    <Feuille :ouverte="Boolean(decision)" :titre="t('admin.signalements.confirmer')" :icone="decision === 'CLASSE_SANS_SUITE' ? 'coche' : 'alerte'" :danger="decision !== 'CLASSE_SANS_SUITE'" @fermer="decision = null">
      <p>{{ decision ? t(`admin.decisionsTexte.${decision}`) : '' }}</p>
      <p class="texte-secondaire">{{ t('admin.signalements.journal') }}</p>
      <button type="button" class="bouton bouton--large" :class="{ 'bouton--danger': decision !== 'CLASSE_SANS_SUITE' }" :disabled="enCours" @click="decider">{{ decision ? t(`admin.decisions.${decision}`) : '' }}</button>
      <button type="button" class="bouton bouton--contour bouton--large" @click="decision = null">{{ t('commun.annuler') }}</button>
    </Feuille>
  </div>
</template>

<style scoped>
.extrait {
  font-size: 17px;
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.membre {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  color: var(--texte);
  text-decoration: none;
}

.motif {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
}

.decisions {
  display: grid;
  gap: 10px;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }

  .decisions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
