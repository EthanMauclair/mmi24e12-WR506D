<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useSessionStore } from '@/stores/session'
import { ilYA } from '@/utils/dates'
import { formatPrix } from '@/utils/prix'

// Une conversation : les messages reçus passent en « lus » ; mise à jour toutes les 5 secondes
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const session = useSessionStore()
const { enCours, erreur, envoyer } = useEnvoi()
const conversation = ref(null)
const contenu = ref('')
const liste = ref(null)
let minuterie = null

async function charger() {
  const avant = conversation.value?.messages.length ?? 0
  conversation.value = await api(`/conversations/${props.id}`)
  if (conversation.value.messages.length !== avant) {
    await nextTick()
    liste.value?.scrollTo({ top: liste.value.scrollHeight })
    session.rafraichir()
  }
}

async function ecrire() {
  await envoyer(async () => {
    await api(`/conversations/${props.id}/messages`, { methode: 'POST', corps: { contenu: contenu.value.trim() } })
    contenu.value = ''
    await charger()
  })
}

onMounted(async () => {
  await charger()
  minuterie = setInterval(charger, 5000)
})
onBeforeUnmount(() => clearInterval(minuterie))
</script>

<template>
  <div v-if="conversation" class="conversation">
    <EnTete :titre="`@${conversation.interlocuteur.pseudo}`" :retour="{ name: 'conversations' }" />
    <div class="page page--serree colonne">
      <RouterLink :to="{ name: 'annonce', params: { id: conversation.annonce.id } }" class="rappel carte">
        <Miniature :photo="conversation.annonce.article.photo" :famille="conversation.annonce.article.famille" :graine="conversation.annonce.article.id" :taille="48" />
        <span class="flexible">
          <span class="texte-gras bloc">{{ conversation.annonce.article.titre }}</span>
          <span class="texte-secondaire">{{ formatPrix(conversation.annonce.prix) }} · {{ t(`statuts.${conversation.annonce.statut}`) }}</span>
        </span>
        <Icone nom="chevron" />
      </RouterLink>

      <ol ref="liste" class="messages" aria-live="polite">
        <li v-for="message in conversation.messages" :key="message.id" class="message" :class="{ 'message--moi': message.deMoi }">
          <p class="message__bulle">{{ message.contenu }}</p>
          <span class="texte-petit">{{ ilYA(message.envoyeAt) }}<template v-if="message.deMoi && message.lu"> · {{ t('conversations.lu') }}</template></span>
        </li>
      </ol>

      <form v-if="!['VENDUE', 'RETIREE'].includes(conversation.annonce.statut)" class="envoi" @submit.prevent="ecrire">
        <label for="message" class="visuellement-cache">{{ t('annonce.message') }}</label>
        <textarea id="message" v-model="contenu" class="saisie" rows="1" maxlength="2000" :placeholder="t('conversations.ecrire')" @keydown.enter.exact.prevent="contenu.trim() && ecrire()" />
        <button type="submit" class="bouton" :disabled="enCours || !contenu.trim()" :aria-label="t('annonce.envoyer')"><Icone nom="envoyer" :taille="20" /></button>
      </form>
      <p v-else class="bandeau bandeau--info"><Icone nom="info" />{{ t('conversations.fermee') }}</p>
      <p v-if="erreur" class="champ__erreur">{{ erreur }}</p>
    </div>
  </div>
</template>

<style scoped>
.rappel {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  color: var(--texte);
  text-decoration: none;
}

.bloc {
  display: block;
}

.messages {
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 60dvh;
  overflow-y: auto;
  padding: 4px 0;
}

.message {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
  max-width: 82%;
}

.message--moi {
  align-self: flex-end;
  align-items: flex-end;
}

.message__bulle {
  padding: 10px 14px;
  border-radius: 16px 16px 16px 4px;
  background: var(--surface);
  border: 1px solid var(--separateur);
  line-height: 1.45;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.message--moi .message__bulle {
  border-radius: 16px 16px 4px 16px;
  background: var(--primaire);
  border-color: var(--primaire);
  color: #fff;
}

.envoi {
  display: flex;
  gap: 8px;
  align-items: flex-end;
}

.envoi .saisie {
  min-height: 52px;
  resize: none;
}

@media (min-width: 1024px) {
  .colonne {
    max-width: 820px;
  }
}
</style>
