<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'
import { ilYA } from '@/utils/dates'

// Onglet Signalements (ajouté aux maquettes) : contenus signalés, regroupés, en attente de la décision d'un administrateur
const { t } = useI18n()
const statut = ref('ouverts')
const type = ref(null)
const page = ref(null)
const TYPES = ['PROFIL', 'LOOK', 'ANNONCE', 'COMMENTAIRE']

async function charger(numero = 1) {
  page.value = null
  page.value = await api(`/admin/signalements?statut=${statut.value}&page=${numero}${type.value ? `&type=${type.value}` : ''}`)
}

function filtrer(nouveauStatut, nouveauType) {
  statut.value = nouveauStatut
  type.value = nouveauType
  charger()
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('admin.signalements.titre')" />
    <div class="page page--serree">
      <div class="onglets onglets--gauche" role="tablist">
        <button type="button" role="tab" class="onglet" :aria-selected="statut === 'ouverts'" @click="filtrer('ouverts', type)">{{ t('admin.signalements.ouverts') }}</button>
        <button type="button" role="tab" class="onglet" :aria-selected="statut === 'traites'" @click="filtrer('traites', type)">{{ t('admin.signalements.traites') }}</button>
      </div>
      <div class="puces" role="group" :aria-label="t('admin.signalements.filtre')">
        <button type="button" class="puce" :aria-pressed="type === null" @click="filtrer(statut, null)">{{ t('filtre.tous') }}</button>
        <button v-for="cible in TYPES" :key="cible" type="button" class="puce" :aria-pressed="type === cible" @click="filtrer(statut, cible)">{{ t(`admin.cibles.${cible}`) }}</button>
      </div>

      <div v-if="!page" class="pile" aria-busy="true"><div v-for="n in 3" :key="n" class="miroitement" style="height: 96px" /></div>
      <EtatVide v-else-if="!page.total" icone="drapeau" :titre="t(statut === 'ouverts' ? 'admin.signalements.aucunOuvert' : 'admin.signalements.aucunTraite')" />
      <ul v-else class="liste">
        <li v-for="groupe in page.elements" :key="groupe.id">
          <RouterLink :to="{ name: 'adminSignalement', params: { id: groupe.id } }" class="groupe carte">
            <span class="groupe__icone"><Icone :nom="{ PROFIL: 'profil', LOOK: 'cintre', ANNONCE: 'etiquette', COMMENTAIRE: 'commentaire' }[groupe.cibleType]" /></span>
            <span class="flexible">
              <span class="ligne ligne--espacee">
                <span class="texte-gras">{{ t(`admin.cibles.${groupe.cibleType}`) }}<template v-if="groupe.membreSignale"> · @{{ groupe.membreSignale.pseudo }}</template></span>
                <span class="badge" :class="{ 'badge--reserve': groupe.statut === 'OUVERT' }">{{ t('admin.signalements.nombre', groupe.nombre) }}</span>
              </span>
              <span class="extrait">« {{ groupe.extrait }} »</span>
              <span class="texte-petit">
                {{ [...new Set(groupe.signalements.map((s) => t(`motifs.${s.motif}`)))].join(', ') }} · {{ ilYA(groupe.createdAt) }}
                <template v-if="groupe.decision"> · {{ t(`admin.decisions.${groupe.decision}`) }}</template>
              </span>
            </span>
            <Icone nom="chevron" />
          </RouterLink>
        </li>
      </ul>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.liste {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.groupe {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  color: var(--texte);
  text-decoration: none;
}

.groupe__icone {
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

.extrait {
  display: block;
  margin: 4px 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.texte-petit {
  display: block;
}
</style>
