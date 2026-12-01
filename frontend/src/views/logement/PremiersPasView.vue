<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import EnTete from '@/components/cadre/EnTete.vue'
import ChoixLieu from '@/components/logement/ChoixLieu.vue'
import { useEnvoi } from '@/composables/envoi'
import { api } from '@/services/api'
import { useReferentielsStore } from '@/stores/referentiels'
import { corpsLieu } from '@/utils/lieux'

// Maquettes 06a (première pièce) et 06b (premier stockage) : chaque étape peut être passée
const props = defineProps({ id: { type: String, required: true } })
const { t } = useI18n()
const router = useRouter()
const referentiels = useReferentielsStore()
const { enCours, erreur, erreurs, envoyer } = useEnvoi()

const etape = ref(1)
const piece = ref(null)
const lieu = ref({ typeId: null, nom: '' })
const types = computed(() => (etape.value === 1 ? referentiels.typesPieces : referentiels.typesStockages))

function terminer() {
  router.replace({ name: 'logement' })
}

async function ajouter() {
  await envoyer(async () => {
    if (etape.value === 1) {
      piece.value = await api(`/logements/${props.id}/pieces`, { methode: 'POST', corps: corpsLieu(lieu.value.typeId, lieu.value.nom, types.value) })
      lieu.value = { typeId: null, nom: '' }
      etape.value = 2
    } else {
      await api(`/pieces/${piece.value.id}/stockages`, { methode: 'POST', corps: corpsLieu(lieu.value.typeId, lieu.value.nom, types.value) })
      terminer()
    }
  })
}

onMounted(() => referentiels.charger())
</script>

<template>
  <div class="ecran-plein">
    <EnTete :titre="t(etape === 1 ? 'premiersPas.titrePiece' : 'premiersPas.titreStockage')" :retour="etape === 1 ? { name: 'logement' } : null" />
    <form class="page formulaire" @submit.prevent="ajouter">
      <div class="progression" role="img" :aria-label="t('premiersPas.etape', { n: etape })">
        <span class="progression__barre progression__barre--faite" />
        <span class="progression__barre" :class="{ 'progression__barre--faite': etape === 2 }" />
      </div>
      <p class="texte-secondaire texte-gras">{{ t('premiersPas.etape', { n: etape }) }}</p>
      <div>
        <h2 class="titre-page">{{ t(etape === 1 ? 'premiersPas.questionPiece' : 'premiersPas.questionStockage') }}</h2>
        <p class="texte-secondaire sous-titre">
          {{ etape === 1 ? t('premiersPas.textePiece') : t('premiersPas.texteStockage', { piece: piece?.nom }) }}
        </p>
      </div>
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <ChoixLieu
        :key="etape"
        v-model:type-id="lieu.typeId"
        v-model:nom="lieu.nom"
        :types="types"
        :libelle-nom="t(etape === 1 ? 'lieux.nomPiece' : 'lieux.nomStockage')"
        :aide-nom="t(etape === 1 ? 'lieux.aideNomPiece' : 'lieux.aideNomStockage')"
        :erreurs="erreurs"
      />
      <div class="actions">
        <button type="submit" class="bouton bouton--large" :disabled="enCours || !lieu.typeId">{{ t('commun.ajouter') }}</button>
        <button type="button" class="bouton bouton--contour bouton--large" @click="terminer">{{ t('premiersPas.passer') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.progression {
  display: flex;
  gap: 6px;
  margin-top: 8px;
}

.progression__barre {
  flex: 1;
  height: 6px;
  border-radius: 3px;
  background: var(--separateur);
}

.progression__barre--faite {
  background: var(--primaire);
}

.sous-titre {
  margin-top: 8px;
  font-size: 16px;
  line-height: 1.5;
}
</style>
