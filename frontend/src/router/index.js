import { createRouter, createWebHistory } from 'vue-router'
import { useSessionStore } from '@/stores/session'

// meta.cadre : 'app' (navigation principale), 'admin' (navigation du back office) ou absent (écran plein)
// meta.onglet : entrée de la navigation à mettre en avant ; meta.public : accessible sans compte
const app = (onglet) => ({ cadre: 'app', onglet })
// Chaque écran est chargé à la demande (un fichier JavaScript par écran)
const vues = import.meta.glob('../views/**/*.vue')
const vue = (nom) => vues[`../views/${nom}.vue`]

const routes = [
  // ---------------------------------------------------------------- Accès
  { path: '/connexion', name: 'connexion', component: vue('acces/ConnexionView'), meta: { public: true, invitesSeulement: true } },
  { path: '/inscription', name: 'inscription', component: vue('acces/InscriptionView'), meta: { public: true, invitesSeulement: true } },
  { path: '/mot-de-passe-oublie', name: 'motDePasseOublie', component: vue('acces/MotDePasseOublieView'), meta: { public: true } },
  { path: '/mot-de-passe/reinitialisation', name: 'reinitialisation', component: vue('acces/ReinitialisationView'), meta: { public: true } },
  { path: '/conditions', name: 'conditions', component: vue('ConditionsView'), meta: { public: true } },
  { path: '/rattachement', name: 'rattachement', component: vue('acces/RattachementView'), meta: { cadre: 'app', onglet: 'profil', rattachement: true } },

  // ---------------------------------------------------------------- Logement
  { path: '/', name: 'logement', component: vue('logement/LogementView'), meta: app('logement') },
  { path: '/logements/nouveau', name: 'logementCreer', component: vue('logement/CreationLogementView') },
  { path: '/logements/:id/premiers-pas', name: 'premiersPas', component: vue('logement/PremiersPasView'), props: true },
  { path: '/logements/:id/membres', name: 'membresLogement', component: vue('logement/MembresView'), props: true, meta: app('logement') },
  { path: '/logements/:id/quitter', name: 'quitterLogement', component: vue('logement/QuitterView'), props: true, meta: app('logement') },
  { path: '/pieces/:id', name: 'piece', component: vue('logement/RangementView'), props: (r) => ({ id: r.params.id, lieu: 'piece' }), meta: app('logement') },
  { path: '/stockages/:id', name: 'stockage', component: vue('logement/RangementView'), props: (r) => ({ id: r.params.id, lieu: 'stockage' }), meta: app('logement') },
  { path: '/invitations/:id', name: 'invitation', component: vue('logement/InvitationView'), props: true, meta: app('logement') },
  { path: '/invitation/:code', name: 'lienInvitation', component: vue('logement/LienInvitationView'), props: true, meta: app('logement') },

  // ---------------------------------------------------------------- Articles et scan
  { path: '/scan', name: 'scan', component: vue('articles/ScanView'), meta: app('scan') },
  { path: '/scan/code-barres', name: 'codeBarres', component: vue('articles/CodeBarresView'), meta: app('scan') },
  { path: '/articles/nouveau', name: 'nouvelArticle', component: vue('articles/NouvelArticleView'), meta: app('scan') },
  { path: '/articles/:id', name: 'article', component: vue('articles/ArticleView'), props: true, meta: { ...app('logement'), public: true } },
  { path: '/articles/:id/modifier', name: 'modifierArticle', component: vue('articles/ModifierArticleView'), props: true, meta: app('logement') },
  { path: '/articles/:id/preter', name: 'preter', component: vue('articles/PreterView'), props: true, meta: app('logement') },
  { path: '/articles/:id/vendre', name: 'vendre', component: vue('articles/VendreView'), props: true, meta: app('logement') },

  // ---------------------------------------------------------------- Social
  { path: '/fil', name: 'fil', component: vue('social/FilView'), meta: app('fil') },
  { path: '/recherche', name: 'recherche', component: vue('social/RechercheView'), meta: { ...app('fil'), public: true } },
  { path: '/profil', name: 'profil', component: vue('social/ProfilView'), meta: app('profil') },
  { path: '/profils/:pseudo', name: 'profilMembre', component: vue('social/ProfilView'), props: true, meta: { ...app('profil'), public: true } },
  { path: '/profils/:pseudo/evaluations', name: 'evaluations', component: vue('social/EvaluationsView'), props: true, meta: { ...app('profil'), public: true } },
  { path: '/abonnes', name: 'abonnes', component: vue('social/AbonnesView'), meta: app('profil') },
  { path: '/notifications', name: 'notifications', component: vue('social/NotificationsView'), meta: app('profil') },
  { path: '/parametres', name: 'parametres', component: vue('social/ParametresView'), meta: app('profil') },
  { path: '/parametres/profil', name: 'modifierProfil', component: vue('social/ModifierProfilView'), meta: app('profil') },
  { path: '/parametres/mot-de-passe', name: 'changerMotDePasse', component: vue('social/ChangerMotDePasseView'), meta: app('profil') },
  { path: '/tableau-de-bord', name: 'tableauDeBord', component: vue('social/TableauDeBordView'), meta: app('profil') },

  // ---------------------------------------------------------------- Marché et prêts
  { path: '/marche', name: 'marche', component: vue('marche/MarcheView'), meta: { ...app('marche'), public: true } },
  { path: '/annonces/:id', name: 'annonce', component: vue('marche/AnnonceView'), props: true, meta: { ...app('marche'), public: true } },
  { path: '/ventes', name: 'ventes', component: vue('marche/VentesView'), meta: app('marche') },
  { path: '/achats', name: 'achats', component: vue('marche/AchatsView'), meta: app('marche') },
  { path: '/favoris', name: 'favoris', component: vue('marche/FavorisView'), meta: app('marche') },
  { path: '/conversations', name: 'conversations', component: vue('marche/ConversationsView'), meta: app('marche') },
  { path: '/conversations/:id', name: 'conversation', component: vue('marche/ConversationView'), props: true, meta: app('marche') },
  { path: '/prets', name: 'prets', component: vue('marche/PretsView'), meta: app('profil') },

  // ---------------------------------------------------------------- Looks
  { path: '/looks/generateur', name: 'generateur', component: vue('looks/GenerateurView'), meta: app('logement') },
  { path: '/looks', name: 'mesLooks', component: vue('looks/MesLooksView'), meta: app('profil') },
  { path: '/looks/:id', name: 'look', component: vue('looks/LookView'), props: true, meta: { ...app('fil'), public: true } },

  // ---------------------------------------------------------------- Back office
  { path: '/admin', name: 'admin', component: vue('admin/AccueilAdminView'), meta: { cadre: 'admin', admin: true, onglet: 'accueil' } },
  { path: '/admin/comptes', name: 'adminComptes', component: vue('admin/ComptesView'), meta: { cadre: 'admin', admin: true, onglet: 'comptes' } },
  { path: '/admin/comptes/:id', name: 'adminCompte', component: vue('admin/InspectionView'), props: true, meta: { cadre: 'admin', admin: true, onglet: 'comptes' } },
  { path: '/admin/listes/:liste?', name: 'adminListes', component: vue('admin/ListesView'), props: true, meta: { cadre: 'admin', admin: true, onglet: 'listes' } },
  { path: '/admin/signalements', name: 'adminSignalements', component: vue('admin/SignalementsView'), meta: { cadre: 'admin', admin: true, onglet: 'signalements' } },
  { path: '/admin/signalements/:id', name: 'adminSignalement', component: vue('admin/SignalementView'), props: true, meta: { cadre: 'admin', admin: true, onglet: 'signalements' } },
  { path: '/admin/journal', name: 'adminJournal', component: vue('admin/JournalView'), meta: { cadre: 'admin', admin: true, onglet: 'journal' } },

  { path: '/:chemin(.*)*', name: 'introuvable', component: vue('IntrouvableView'), meta: { ...app(null), public: true } },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: (vers, depuis, position) => position ?? (vers.path !== depuis.path ? { top: 0 } : undefined),
})

router.beforeEach(async (vers) => {
  const session = useSessionStore()
  await session.verifier()
  const moi = session.utilisateur

  if (!moi) {
    return vers.meta.public ? true : { name: 'connexion', query: vers.fullPath === '/' ? {} : { redirection: vers.fullPath } }
  }
  if (vers.meta.invitesSeulement) {
    return { name: 'logement' }
  }
  // Un compte de moins de 18 ans sans adulte commence par demander son rattachement
  if (moi.estMineur && !moi.rattachement && !vers.meta.rattachement && !vers.meta.public) {
    return { name: 'rattachement' }
  }
  if (vers.meta.admin && !moi.estAdmin) {
    return { name: 'logement' }
  }
  return true
})

export default router
