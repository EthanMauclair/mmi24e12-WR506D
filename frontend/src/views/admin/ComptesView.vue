<script setup>
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import ActionsCompte from '@/components/admin/ActionsCompte.vue'
import StatutCompte from '@/components/admin/StatutCompte.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'
import { formatDate } from '@/utils/dates'

// Maquette 30b : liste des comptes, recherche, sanctions ; « Inspecter » ouvre la fiche du compte
const { t } = useI18n()
const page = ref(null)
const recherche = ref('')
let minuterie = null

async function charger(numero = 1) {
  page.value = await api(`/admin/comptes?page=${numero}&q=${encodeURIComponent(recherche.value.trim())}`)
}

function remplacer(index, compte) {
  page.value.elements[index] = compte
}

watch(recherche, () => {
  clearTimeout(minuterie)
  minuterie = setTimeout(() => charger(), 300)
})

const date = (iso) => formatDate(new Date(iso), { day: 'numeric', month: 'long', year: 'numeric' })

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('admin.comptes.titre')" />
    <div class="page page--serree">
      <div class="saisie-recherche">
        <Icone nom="recherche" :taille="22" />
        <label for="recherche-compte" class="visuellement-cache">{{ t('admin.comptes.rechercher') }}</label>
        <input id="recherche-compte" v-model="recherche" class="saisie ronde" type="search" :placeholder="t('admin.comptes.rechercher')" />
      </div>
      <EtatVide v-if="page && !page.total" icone="membres" :titre="t('admin.comptes.aucun')" />
      <ul v-else-if="page" class="comptes">
        <li v-for="(compte, index) in page.elements" :key="compte.id" class="compte carte">
          <div class="ligne">
            <Avatar :membre="compte" :taille="44" />
            <div class="flexible">
              <RouterLink :to="{ name: 'adminCompte', params: { id: compte.id } }" class="compte__pseudo">@{{ compte.pseudo }}</RouterLink>
              <p class="texte-petit">{{ t('admin.comptes.inscritLe', { date: date(compte.createdAt) }) }}<template v-if="compte.estAdmin"> · {{ t('admin.administrateur') }}</template></p>
            </div>
            <StatutCompte :statut="compte.statut" />
          </div>
          <ActionsCompte :compte="compte" @change="remplacer(index, $event)" @supprime="charger(page.page)" />
          <RouterLink :to="{ name: 'adminCompte', params: { id: compte.id } }" class="lien inspecter">{{ t('admin.comptes.inspecter') }}</RouterLink>
        </li>
      </ul>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.ronde {
  border-radius: 26px;
}

.comptes {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.compte {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 12px;
}

.compte__pseudo {
  font: 600 16px/1.3 var(--police);
  color: var(--texte);
}

.inspecter {
  align-self: flex-start;
  font-size: 14px;
}

@media (min-width: 1024px) {
  .saisie-recherche {
    max-width: 560px;
  }

  .comptes {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 16px;
  }
}
</style>
