<script setup>
import { onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Icone from '@/components/Icone.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import BoutonAbonnement from '@/components/social/BoutonAbonnement.vue'
import { api } from '@/services/api'

// Maquette 15 : recherche par nom d'utilisateur (un compte privé ne montre que son nom)
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const texte = ref(typeof route.query.q === 'string' ? route.query.q : '')
const page = ref(null)
let minuterie = null

async function chercher(numero = 1) {
  if (texte.value.trim().length < 2) {
    page.value = null
    return
  }
  page.value = await api(`/profils?q=${encodeURIComponent(texte.value.trim())}&page=${numero}`)
}

watch(texte, () => {
  clearTimeout(minuterie)
  minuterie = setTimeout(() => {
    router.replace({ query: texte.value.trim() ? { q: texte.value.trim() } : {} })
    chercher()
  }, 300)
})

onMounted(chercher)
</script>

<template>
  <div>
    <EnTete :titre="t('recherche.titre')" :retour="{ name: 'fil' }" />
    <div class="page page--serree">
      <div class="saisie-recherche">
        <Icone nom="recherche" :taille="22" />
        <label for="recherche-pseudo" class="visuellement-cache">{{ t('champs.pseudo') }}</label>
        <input id="recherche-pseudo" v-model="texte" class="saisie" type="search" autocapitalize="none" :placeholder="t('champs.pseudo')" autofocus />
      </div>
      <template v-if="page">
        <p class="texte-secondaire" role="status">{{ t('recherche.resultats', { n: page.total, texte: texte.trim() }) }}</p>
        <EtatVide v-if="!page.total" icone="recherche" :titre="t('recherche.aucun')" />
        <ul v-else class="carte liste-carte">
          <li v-for="membre in page.elements" :key="membre.id" class="resultat">
            <RouterLink :to="{ name: 'profilMembre', params: { pseudo: membre.pseudo } }" class="resultat__lien">
              <Avatar :membre="membre" :taille="44" />
              <span class="texte-gras">@{{ membre.pseudo }}</span>
              <Icone v-if="membre.estPrive" nom="cadenas" :taille="16" :libelle="t('profil.prive')" />
            </RouterLink>
            <BoutonAbonnement v-model:relation="membre.relation" :membre="membre" petit />
          </li>
        </ul>
        <Pagination :page="page" @changer="chercher" />
      </template>
    </div>
  </div>
</template>

<style scoped>
.resultat {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 64px;
  padding: 8px 14px;
}

.resultat__lien {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--texte);
  text-decoration: none;
}

@media (min-width: 1024px) {
  .page {
    max-width: 720px;
  }
}
</style>
