<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import EnTete from '@/components/cadre/EnTete.vue'
import { api } from '@/services/api'

// Maquette 29 : calculé à partir de mes seules données
const { t, n } = useI18n()
const tableau = ref(null)
const maximum = computed(() => Math.max(1, ...(tableau.value?.parCategorie ?? []).map((c) => c.nombre)))

onMounted(async () => {
  tableau.value = await api('/moi/tableau-de-bord')
})
</script>

<template>
  <div>
    <EnTete :titre="t('tableauDeBord.titre')" :retour="{ name: 'profil' }" />
    <div v-if="tableau" class="page">
      <div class="tuiles">
        <div class="tuile">
          <p class="tuile__libelle">{{ t('tableauDeBord.abonnes') }}</p>
          <p class="tuile__valeur">{{ n(tableau.abonnes.total) }}</p>
          <p class="texte-petit">{{ t('tableauDeBord.ceMois', { n: tableau.abonnes.ceMois }) }}</p>
        </div>
        <div class="tuile">
          <p class="tuile__libelle">{{ t('tableauDeBord.articles') }}</p>
          <p class="tuile__valeur">{{ n(tableau.articles) }}</p>
          <p class="texte-petit">{{ t('tableauDeBord.dansCollection') }}</p>
        </div>
        <div class="tuile">
          <p class="tuile__libelle">{{ t('tableauDeBord.ventes') }}</p>
          <p class="tuile__valeur">{{ n(tableau.ventes) }}</p>
          <p class="texte-petit">{{ t('tableauDeBord.depuisDebut') }}</p>
        </div>
        <div class="tuile">
          <p class="tuile__libelle">{{ t('tableauDeBord.looksPublies') }}</p>
          <p class="tuile__valeur">{{ n(tableau.looks.publies) }}</p>
          <p class="texte-petit">{{ t('tableauDeBord.surLooks', { n: tableau.looks.total }) }}</p>
        </div>
      </div>

      <section class="carte carte--remplie">
        <h2 class="titre-section espace">{{ t('tableauDeBord.parCategorie') }}</h2>
        <p v-if="!tableau.parCategorie.length" class="texte-secondaire">{{ t('tableauDeBord.aucunArticle') }}</p>
        <ul v-else class="barres">
          <li v-for="categorie in tableau.parCategorie" :key="categorie.nom" class="barre">
            <span class="barre__nom">{{ categorie.nom }}</span>
            <span class="barre__piste" aria-hidden="true"><span class="barre__valeur" :style="{ width: `${(categorie.nombre / maximum) * 100}%` }" /></span>
            <span class="barre__nombre">{{ categorie.nombre }}</span>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<style scoped>
.tuiles {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.tuile__valeur {
  font-size: 40px;
}

.espace {
  margin-bottom: 12px;
}

.barres {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.barre {
  display: flex;
  align-items: center;
  gap: 10px;
}

.barre__nom {
  width: 96px;
  font-size: 14px;
  overflow-wrap: anywhere;
}

.barre__piste {
  flex: 1;
  height: 14px;
  border-radius: 7px;
  background: var(--primaire-pale);
}

.barre__valeur {
  display: block;
  height: 14px;
  border-radius: 7px;
  background: var(--primaire);
}

.barre__nombre {
  width: 32px;
  text-align: right;
  font-weight: 600;
  font-size: 14px;
}

@media (min-width: 1024px) {
  .tuiles {
    grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
    gap: 16px;
  }

  .barre__nom {
    width: 160px;
  }
}
</style>
