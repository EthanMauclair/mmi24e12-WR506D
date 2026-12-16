<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Icone from '@/components/Icone.vue'
import Miniature from '@/components/Miniature.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import Etoiles from '@/components/marche/Etoiles.vue'
import Courbe from '@/components/statistiques/Courbe.vue'
import Indicateur from '@/components/statistiques/Indicateur.vue'
import SelecteurPeriode from '@/components/statistiques/SelecteurPeriode.vue'
import { useStatistiques } from '@/composables/statistiques'
import { useSessionStore } from '@/stores/session'
import { formatDate, jourCourt } from '@/utils/dates'
import { formatPrix } from '@/utils/prix'

// Mon audience (profil et looks) et ma boutique (annonces, ventes, achats), sur 7, 30 ou 90 jours
const { t, n } = useI18n()
const session = useSessionStore()
const { jours, tableau, enCours, erreur } = useStatistiques('/moi/tableau-de-bord')

const audience = computed(() => tableau.value.audience)
const boutique = computed(() => tableau.value.boutique)
const pourcent = (valeur) => `${n(valeur)} %`
const courbeAbonnes = computed(() =>
  audience.value.abonnes.courbe.map((p) => ({ libelle: p.debut === p.fin ? jourCourt(p.debut) : `${jourCourt(p.debut)} – ${jourCourt(p.fin)}`, valeur: p.valeur })),
)
const courbeVentes = computed(() =>
  boutique.value.ventes.parMois.map((m) => ({ libelle: formatDate(new Date(`${m.mois}-01T12:00:00`), { month: 'short', year: '2-digit' }), valeur: m.montant })),
)
</script>

<template>
  <div>
    <EnTete :titre="t('tableauDeBord.titre')" :retour="{ name: 'profil' }" />
    <div class="page">
      <SelecteurPeriode v-model="jours" />
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!tableau && !erreur" class="tuiles-kpi" aria-busy="true"><div v-for="i in 4" :key="i" class="miroitement" style="height: 120px" /></div>

      <div v-if="tableau" class="tableau" :class="{ 'tableau--attente': enCours }" :aria-busy="enCours">
        <section class="rubrique" aria-labelledby="titre-audience">
          <h2 id="titre-audience" class="titre-section">{{ t('tableauDeBord.audience') }}</h2>
          <div class="tuiles-kpi">
            <Indicateur icone="membres" :libelle="t('tableauDeBord.abonnes')" :valeur="n(audience.abonnes.total)" :detail="t('tableauDeBord.nouveaux', audience.abonnes.nouveaux.valeur)" />
            <Indicateur icone="profil" :libelle="t('tableauDeBord.vuesProfil')" :valeur="n(audience.vuesProfil.valeur)" :mesure="audience.vuesProfil" />
            <Indicateur icone="oeil" :libelle="t('tableauDeBord.comptesTouches')" :valeur="n(audience.comptesTouches.valeur)" :mesure="audience.comptesTouches" :detail="t('tableauDeBord.comptesTouchesAide')" />
            <Indicateur
              icone="coeur"
              :libelle="t('tableauDeBord.interactions')"
              :valeur="n(audience.interactions.valeur)"
              :mesure="audience.interactions"
              :detail="`${t('tableauDeBord.jaime', { n: audience.interactions.jaime })} · ${t('look.commentaires', audience.interactions.commentaires)}`"
            />
            <Indicateur
              icone="statistiques"
              :libelle="t('tableauDeBord.engagement')"
              :valeur="audience.tauxEngagement.valeur === null ? '—' : pourcent(audience.tauxEngagement.valeur)"
              :mesure="audience.tauxEngagement"
              :format="(v) => t('tableauDeBord.points', { n: n(v) })"
              :detail="t('tableauDeBord.engagementAide', audience.vuesLooks.valeur)"
            />
          </div>
          <div class="cote-a-cote">
            <Courbe
              :titre="t('tableauDeBord.courbeAbonnes')"
              :points="courbeAbonnes"
              :vide="t('tableauDeBord.aucunAbonne')"
              :colonnes="[t('statistiques.date'), t('tableauDeBord.abonnes')]"
            />
            <section class="carte carte--remplie">
              <h3 class="sous-titre">{{ t('tableauDeBord.meilleursLooks') }}</h3>
              <p v-if="!audience.meilleursLooks.length" class="texte-secondaire">{{ t('tableauDeBord.aucunLook') }}</p>
              <ol v-else class="classement">
                <li v-for="look in audience.meilleursLooks" :key="look.id">
                  <RouterLink :to="{ name: 'look', params: { id: look.id } }" class="classement__ligne">
                    <span class="mosaique" aria-hidden="true"><Miniature v-for="article in look.articles" :key="article.id" :photo="article.photo" :famille="article.famille" :graine="article.id" :taille="28" :arrondi="6" /></span>
                    <span class="flexible">
                      <span class="texte-gras bloc">{{ look.titre }}</span>
                      <span class="compteurs">
                        <span :aria-label="t('tableauDeBord.jaime', { n: look.jaime })"><Icone nom="coeur" :taille="15" />{{ look.jaime }}</span>
                        <span :aria-label="t('look.commentaires', look.commentaires)"><Icone nom="commentaire" :taille="15" />{{ look.commentaires }}</span>
                        <span :aria-label="t('tableauDeBord.vues', look.vues)"><Icone nom="oeil" :taille="15" />{{ look.vues }}</span>
                      </span>
                    </span>
                    <Icone nom="chevron" :taille="20" />
                  </RouterLink>
                </li>
              </ol>
            </section>
          </div>
        </section>

        <section class="rubrique" aria-labelledby="titre-boutique">
          <h2 id="titre-boutique" class="titre-section">{{ t('tableauDeBord.boutique') }}</h2>
          <div class="tuiles-kpi">
            <Indicateur icone="etiquette" :libelle="t('tableauDeBord.montantVentes')" :valeur="formatPrix(boutique.ventes.montant.valeur)" :mesure="boutique.ventes.montant" :format="formatPrix" />
            <Indicateur icone="coche" :libelle="t('tableauDeBord.articlesVendus')" :valeur="n(boutique.ventes.nombre.valeur)" :mesure="boutique.ventes.nombre" />
            <Indicateur icone="oeil" :libelle="t('tableauDeBord.vuesAnnonces')" :valeur="n(boutique.vues.valeur)" :mesure="boutique.vues" />
            <Indicateur icone="coeur" :libelle="t('tableauDeBord.favorisRecus')" :valeur="n(boutique.favoris.valeur)" :mesure="boutique.favoris" />
            <Indicateur icone="commentaire" :libelle="t('tableauDeBord.interesses')" :valeur="n(boutique.acheteursInteresses.valeur)" :mesure="boutique.acheteursInteresses" :detail="t('tableauDeBord.interessesAide')" />
            <Indicateur icone="etoile" :libelle="t('tableauDeBord.evaluations')" :valeur="boutique.evaluations.moyenne === null ? '—' : `${n(boutique.evaluations.moyenne)} / 5`">
              <Etoiles v-if="boutique.evaluations.moyenne !== null" :note="boutique.evaluations.moyenne" :taille="15" />
              <RouterLink v-if="boutique.evaluations.nombre" :to="{ name: 'evaluations', params: { pseudo: session.utilisateur.pseudo } }" class="lien">{{ t('evaluations.nombre', boutique.evaluations.nombre) }}</RouterLink>
              <p v-else class="texte-petit">{{ t('evaluations.aucune') }}</p>
            </Indicateur>
            <Indicateur icone="marche" :libelle="t('tableauDeBord.achats')" :valeur="n(boutique.achats.nombre.valeur)" :mesure="boutique.achats.nombre" :detail="t('tableauDeBord.depense', { montant: formatPrix(boutique.achats.montant.valeur) })" neutre />
            <div class="tuile">
              <p class="tuile__libelle"><Icone nom="listes" :taille="18" />{{ t('tableauDeBord.mesAnnonces') }}</p>
              <dl class="repartition">
                <div v-for="cle in ['enLigne', 'reservees', 'vendues']" :key="cle">
                  <dt>{{ t(`tableauDeBord.${cle}`) }}</dt>
                  <dd>{{ n(boutique.annonces[cle]) }}</dd>
                </div>
              </dl>
            </div>
          </div>
          <div class="cote-a-cote">
            <Courbe
              :titre="t('tableauDeBord.courbeVentes')"
              :points="courbeVentes"
              :format="formatPrix"
              :vide="t('tableauDeBord.aucuneVente')"
              :colonnes="[t('statistiques.mois'), t('tableauDeBord.montantVentes')]"
            />
            <section class="carte carte--remplie">
              <h3 class="sous-titre">{{ t('tableauDeBord.parAnnonce') }}</h3>
              <p v-if="!boutique.parAnnonce.length" class="texte-secondaire">{{ t('tableauDeBord.aucuneAnnonce') }}</p>
              <ul v-else class="classement">
                <li v-for="annonce in boutique.parAnnonce" :key="annonce.id">
                  <RouterLink :to="{ name: 'annonce', params: { id: annonce.id } }" class="classement__ligne">
                    <span class="flexible">
                      <span class="texte-gras bloc">{{ annonce.titre }}</span>
                      <span class="compteurs">
                        <span :aria-label="t('tableauDeBord.vues', annonce.vues)"><Icone nom="oeil" :taille="15" />{{ annonce.vues }}</span>
                        <span :aria-label="t('favoris.nombre', annonce.favoris)"><Icone nom="coeur" :taille="15" />{{ annonce.favoris }}</span>
                        <span :aria-label="t('tableauDeBord.acheteurs', annonce.acheteursInteresses)"><Icone nom="commentaire" :taille="15" />{{ annonce.acheteursInteresses }}</span>
                      </span>
                    </span>
                    <Icone nom="chevron" :taille="20" />
                  </RouterLink>
                </li>
              </ul>
            </section>
          </div>
        </section>
        <p class="texte-petit">{{ t('tableauDeBord.noteVues') }}</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bloc {
  display: block;
}

.classement > li + li {
  border-top: 1px solid var(--separateur);
}

.classement__ligne {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 64px;
  padding: 8px 0;
  color: var(--texte);
  text-decoration: none;
}

.mosaique {
  display: grid;
  grid-template-columns: repeat(2, 28px);
  gap: 2px;
}

.compteurs {
  display: flex;
  gap: 14px;
  margin-top: 4px;
  font-size: 14px;
  color: var(--texte-secondaire);
}

.compteurs > span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
</style>
