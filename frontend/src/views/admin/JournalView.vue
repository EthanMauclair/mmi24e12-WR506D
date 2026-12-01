<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import EtatVide from '@/components/EtatVide.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'
import { formatDate } from '@/utils/dates'

// Maquette 32 : journal des actions (on n'y modifie ni n'y supprime jamais rien)
const { t } = useI18n()
const domaine = ref(null)
const page = ref(null)
const DOMAINES = ['comptes', 'listes', 'signalements']
const COULEURS = { BANNI: 'danger', SUPPRIME: 'danger', BLOQUE: 'alerte', REFUSE: 'alerte', CONSULTE: 'info' }

async function charger(numero = 1) {
  page.value = await api(`/admin/journal?page=${numero}${domaine.value ? `&domaine=${domaine.value}` : ''}`)
}

function filtrer(nouveau) {
  domaine.value = nouveau
  charger()
}

const date = (iso) => formatDate(new Date(iso), { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('admin.journal.titre')" />
    <div class="page page--serree">
      <div class="puces" role="group" :aria-label="t('admin.journal.filtre')">
        <button type="button" class="puce" :aria-pressed="domaine === null" @click="filtrer(null)">{{ t('filtre.tout') }}</button>
        <button v-for="d in DOMAINES" :key="d" type="button" class="puce" :aria-pressed="domaine === d" @click="filtrer(d)">{{ t(`admin.journal.domaines.${d}`) }}</button>
      </div>
      <EtatVide v-if="page && !page.total" icone="journal" :titre="t('admin.journal.vide')" />
      <ul v-else-if="page" class="journal carte">
        <li v-for="ligne in page.elements" :key="ligne.id" class="ligne-journal">
          <div class="ligne ligne--espacee">
            <span class="texte-gras">@{{ ligne.administrateur }}</span>
            <span class="badge" :class="`action--${COULEURS[ligne.action] ?? 'neutre'}`">{{ t(`admin.actions.${ligne.action}`) }}</span>
          </div>
          <p>{{ ligne.cible }}</p>
          <p class="texte-petit">{{ date(ligne.createdAt) }}</p>
        </li>
      </ul>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.journal {
  padding: 0 16px;
}

.ligne-journal {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 12px 0;
}

.ligne-journal + .ligne-journal {
  border-top: 1px solid var(--separateur);
}

.action--danger {
  background: var(--danger-fond);
  color: #7a1a12;
}

.action--alerte {
  background: var(--alerte-fond);
  color: var(--alerte);
}

.action--info {
  background: var(--info-fond);
  color: var(--info);
}

@media (min-width: 1024px) {
  .journal {
    max-width: 880px;
  }
}
</style>
