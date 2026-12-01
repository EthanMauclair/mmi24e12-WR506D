<script setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import EtatVide from '@/components/EtatVide.vue'
import Pagination from '@/components/Pagination.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'
import { ilYA } from '@/utils/dates'

// Messagerie entre acheteur et vendeur (gardée en plus des maquettes)
const { t } = useI18n()
const page = ref(null)

async function charger(numero = 1) {
  page.value = await api(`/conversations?page=${numero}`)
}

onMounted(charger)
</script>

<template>
  <div>
    <EnTete :titre="t('conversations.titre')" :retour="{ name: 'marche' }" />
    <div class="page page--serree colonne">
      <EtatVide v-if="page && !page.total" icone="commentaire" :titre="t('conversations.aucune')" :texte="t('conversations.aucuneTexte')" />
      <ul v-else-if="page" class="carte liste-carte">
        <li v-for="conversation in page.elements" :key="conversation.id">
          <RouterLink :to="{ name: 'conversation', params: { id: conversation.id } }" class="conversation">
            <Avatar :membre="conversation.interlocuteur" :taille="48" />
            <span class="flexible">
              <span class="ligne ligne--espacee">
                <span class="texte-gras">@{{ conversation.interlocuteur.pseudo }}</span>
                <span v-if="conversation.dernierMessage" class="texte-petit">{{ ilYA(conversation.dernierMessage.envoyeAt) }}</span>
              </span>
              <span class="texte-secondaire bloc">{{ conversation.annonce.article.titre }} · {{ t(conversation.estVendeur ? 'conversations.tuVends' : 'conversations.tuAchetes') }}</span>
              <span v-if="conversation.dernierMessage" class="apercu" :class="{ 'apercu--non-lu': conversation.nonLus }">{{ conversation.dernierMessage.contenu }}</span>
            </span>
            <span v-if="conversation.nonLus" class="badge badge--plein" :aria-label="t('conversations.nonLus', conversation.nonLus)">{{ conversation.nonLus }}</span>
          </RouterLink>
        </li>
      </ul>
      <Pagination v-if="page" :page="page" @changer="charger" />
    </div>
  </div>
</template>

<style scoped>
.conversation {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  color: var(--texte);
  text-decoration: none;
}

.bloc {
  display: block;
}

.apercu {
  display: block;
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 14px;
  color: var(--texte-secondaire);
}

.apercu--non-lu {
  color: var(--texte);
  font-weight: 600;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
