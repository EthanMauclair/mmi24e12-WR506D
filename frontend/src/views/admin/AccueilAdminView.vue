<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import Avatar from '@/components/Avatar.vue'
import Icone from '@/components/Icone.vue'
import StatutCompte from '@/components/admin/StatutCompte.vue'
import EnTete from '@/components/cadre/EnTete.vue'
import Courbe from '@/components/statistiques/Courbe.vue'
import Indicateur from '@/components/statistiques/Indicateur.vue'
import Repartition from '@/components/statistiques/Repartition.vue'
import SelecteurPeriode from '@/components/statistiques/SelecteurPeriode.vue'
import { useStatistiques } from '@/composables/statistiques'
import { jourCourt } from '@/utils/dates'
import { formatPrix } from '@/utils/prix'

// Données de toute l'application : inscriptions, membres, contenus, marché et modération
const { t, n } = useI18n()
const { jours, tableau, enCours, erreur } = useStatistiques('/admin/tableau-de-bord')

const CONTENUS = { articles: 'vetement', looks: 'cintre', annonces: 'etiquette', commentaires: 'commentaire', messages: 'enveloppe' }
const SANCTIONS = { contenusSupprimes: 'poubelle', comptesBloques: 'cadenas', comptesBannis: 'interdit', comptesSupprimes: 'sortie' }

const inscriptions = computed(() =>
  tableau.value.inscrits.courbe.map((p) => ({ libelle: p.debut === p.fin ? jourCourt(p.debut) : `${jourCourt(p.debut)} – ${jourCourt(p.fin)}`, valeur: p.valeur })),
)
const parMotif = computed(() => tableau.value.moderation.parMotif.map((l) => ({ cle: l.motif, libelle: t(`motifs.${l.motif}`), nombre: l.nombre })))
const parType = computed(() => tableau.value.moderation.parType.map((l) => ({ cle: l.type, libelle: t(`admin.cibles.${l.type}`), nombre: l.nombre })))

// Délai en heures, puis en jours au-delà de deux jours
const delai = (heures) => (heures < 48 ? t('admin.accueil.heures', { n: n(Math.round(heures)) }) : t('admin.accueil.joursDelai', { n: n(Math.round(heures / 24)) }))
const total = (valeur) => t('admin.accueil.auTotal', { n: valeur })
</script>

<template>
  <div>
    <EnTete :titre="t('admin.accueil.titre')" />
    <div class="page">
      <SelecteurPeriode v-model="jours" />
      <p v-if="erreur" class="bandeau bandeau--erreur" role="alert">{{ erreur }}</p>
      <div v-if="!tableau && !erreur" class="tuiles-kpi" aria-busy="true"><div v-for="i in 4" :key="i" class="miroitement" style="height: 120px" /></div>

      <div v-if="tableau" class="tableau" :class="{ 'tableau--attente': enCours }" :aria-busy="enCours">
        <RouterLink v-if="tableau.moderation.aTraiter" :to="{ name: 'adminSignalements' }" class="bandeau bandeau--alerte">
          <Icone nom="drapeau" />{{ t('admin.accueil.signalements', tableau.moderation.aTraiter) }}
        </RouterLink>

        <section class="rubrique" aria-labelledby="titre-membres">
          <h2 id="titre-membres" class="titre-section">{{ t('admin.accueil.membres') }}</h2>
          <div class="tuiles-kpi">
            <Indicateur icone="membres" :libelle="t('admin.accueil.inscrits')" :valeur="n(tableau.inscrits.total)" />
            <Indicateur icone="plus" :libelle="t('admin.accueil.nouveauxInscrits')" :valeur="n(tableau.inscrits.nouveaux.valeur)" :mesure="tableau.inscrits.nouveaux" />
            <Indicateur icone="horloge" :libelle="t('admin.accueil.actifs')" :valeur="n(tableau.membres.actifs7)" :detail="t('admin.accueil.actifs30', { n: n(tableau.membres.actifs30) })" />
            <div class="tuile">
              <p class="tuile__libelle"><Icone nom="profil" :taille="18" />{{ t('admin.accueil.ages') }}</p>
              <dl class="repartition">
                <div v-for="cle in ['adultes', 'mineurs']" :key="cle">
                  <dt>{{ t(`admin.accueil.${cle}`) }}</dt>
                  <dd>{{ n(tableau.membres[cle]) }}</dd>
                </div>
              </dl>
            </div>
            <div class="tuile">
              <p class="tuile__libelle"><Icone nom="bouclier" :taille="18" />{{ t('admin.accueil.comptes') }}</p>
              <dl class="repartition">
                <div v-for="[cle, statut] in [['actifs', 'ACTIF'], ['bloques', 'BLOQUE'], ['bannis', 'BANNI']]" :key="cle">
                  <dt>{{ t(`admin.accueil.statuts.${statut}`) }}</dt>
                  <dd>{{ n(tableau.membres[cle]) }}</dd>
                </div>
              </dl>
            </div>
          </div>
          <Courbe :titre="t('admin.accueil.courbeInscriptions')" :points="inscriptions" :vide="t('admin.accueil.aucuneInscription')" :colonnes="[t('statistiques.date'), t('admin.accueil.nouveauxInscrits')]" />
        </section>

        <section class="rubrique" aria-labelledby="titre-contenus">
          <div>
            <h2 id="titre-contenus" class="titre-section">{{ t('admin.accueil.contenus') }}</h2>
            <p class="texte-petit">{{ t('admin.accueil.contenusAide') }}</p>
          </div>
          <div class="tuiles-kpi">
            <Indicateur
              v-for="(icone, cle) in CONTENUS"
              :key="cle"
              :icone="icone"
              :libelle="t(`admin.accueil.${cle}`)"
              :valeur="n(tableau.contenus[cle].nouveaux.valeur)"
              :mesure="tableau.contenus[cle].nouveaux"
              :detail="total(n(tableau.contenus[cle].total))"
            />
          </div>
        </section>

        <section class="rubrique" aria-labelledby="titre-marche">
          <h2 id="titre-marche" class="titre-section">{{ t('marche.titre') }}</h2>
          <div class="tuiles-kpi">
            <Indicateur icone="coche" :libelle="t('admin.accueil.ventes')" :valeur="n(tableau.marche.ventes.periode.valeur)" :mesure="tableau.marche.ventes.periode" :detail="total(n(tableau.marche.ventes.total))" />
            <Indicateur
              icone="marche"
              :libelle="t('admin.accueil.montant')"
              :valeur="formatPrix(tableau.marche.montant.periode.valeur)"
              :mesure="tableau.marche.montant.periode"
              :format="formatPrix"
              :detail="total(formatPrix(tableau.marche.montant.total))"
            />
          </div>
        </section>

        <section class="rubrique" aria-labelledby="titre-moderation">
          <h2 id="titre-moderation" class="titre-section">{{ t('admin.accueil.moderation') }}</h2>
          <div class="tuiles-kpi">
            <Indicateur icone="drapeau" :libelle="t('admin.accueil.aTraiter')" :valeur="n(tableau.moderation.aTraiter)" />
            <Indicateur icone="alerte" :libelle="t('admin.accueil.recus')" :valeur="n(tableau.moderation.recus.valeur)" :mesure="tableau.moderation.recus" neutre />
            <Indicateur icone="coche" :libelle="t('admin.accueil.traites')" :valeur="n(tableau.moderation.traites.valeur)" :mesure="tableau.moderation.traites" neutre />
            <Indicateur
              icone="horloge"
              :libelle="t('admin.accueil.delai')"
              :valeur="tableau.moderation.delaiHeures.valeur === null ? '—' : delai(tableau.moderation.delaiHeures.valeur)"
              :mesure="tableau.moderation.delaiHeures"
              :format="delai"
              neutre
            />
            <Indicateur
              v-for="(icone, cle) in SANCTIONS"
              :key="cle"
              :icone="icone"
              :libelle="t(`admin.accueil.${cle}`)"
              :valeur="n(tableau.moderation.sanctions[cle].valeur)"
              :mesure="tableau.moderation.sanctions[cle]"
              neutre
            />
          </div>
          <div class="cote-a-cote">
            <Repartition :titre="t('admin.accueil.parMotif')" :lignes="parMotif" />
            <Repartition :titre="t('admin.accueil.parType')" :lignes="parType" />
          </div>
        </section>

        <section class="rubrique" aria-labelledby="titre-surveiller">
          <div>
            <h2 id="titre-surveiller" class="titre-section">{{ t('admin.accueil.aSurveiller') }}</h2>
            <p class="texte-petit">{{ t('admin.accueil.aSurveillerAide') }}</p>
          </div>
          <p v-if="!tableau.aSurveiller.length" class="texte-secondaire">{{ t('admin.accueil.personneASurveiller') }}</p>
          <ul v-else class="carte liste-carte">
            <li v-for="membre in tableau.aSurveiller" :key="membre.id">
              <RouterLink :to="{ name: 'adminCompte', params: { id: membre.id } }" class="compte">
                <Avatar :membre="membre" :taille="44" />
                <span class="flexible">
                  <span class="texte-gras compte__pseudo">@{{ membre.pseudo }}</span>
                  <span class="texte-petit">{{ t('admin.signalements.nombre', membre.signalements) }} · {{ t('admin.accueil.ouverts', membre.ouverts) }}</span>
                </span>
                <StatutCompte :statut="membre.statut" />
                <Icone nom="chevron" :taille="20" />
              </RouterLink>
            </li>
          </ul>
        </section>

        <div class="actions actions--ligne">
          <RouterLink :to="{ name: 'adminComptes' }" class="bouton"><Icone nom="membres" :taille="20" />{{ t('admin.accueil.gererComptes') }}</RouterLink>
          <RouterLink :to="{ name: 'adminJournal' }" class="bouton bouton--contour"><Icone nom="journal" :taille="20" />{{ t('admin.accueil.voirJournal') }}</RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.compte {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  color: var(--texte);
  text-decoration: none;
}

.compte__pseudo {
  display: block;
  overflow-wrap: anywhere;
}
</style>
