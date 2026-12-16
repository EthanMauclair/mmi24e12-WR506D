# Suivi des prompts IA

Chaque utilisation d'un assistant IA est consignée ici : date, outil, prompt, et ce qui a été retenu.

---

## 2026-10-20 — Création de la structure du projet

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/project-setup`

**Prompt :**

> Tu es dans le dossier de ma futur application, c'est une application de pendeire.
> Crée la structure :
>
> Les choix techniques :
> Symfony 7.4 LTS
> Vue.js
> SQL, dernière version de MariaDB
>
> Utilisation de docker desktop
> Utilisation de POSTMAN
> Github :
> Gitflow main reste toujours déployable, develop intègre, une branche par fonctionnalité nommée feature/…, un correctif urgent en hotfix/…. Aucun commit direct sur main ni sur develop
> PR Obligatoires même en travaillant seul. Vous rédigez la description, vous vous relisez, vous fusionnez
> Commits conventionnels (feat:, fix:, docs:, refactor:, test:, chore:), au présent de l'impératif, un commit par intention. Ni « wip », ni « ça marche », ni un commit de 4 000 lignes généré d'un bloc
> Rien de superflu dans le dépôt, pas de vendor/, pas de node_modules/, pas de .env local, aucun secret. Un secret poussé une fois est compromis, même supprimé au commit suivant
> Read.md permettant à un tiers d'installer et de lancer le projet sans vous poser de question
> Aucun commit sur la branche "main"
>
> Prompts IA suivis dans un fichier ia-usage/prompts.md
> Ne signe pas tes commits (retire les mentions co-authored-by, etc) - pareil pour les futurs commits.
>
> Nom du repo Github : mmi24e12-WR506D

**Résultat retenu :**

- Squelette Symfony 7.4 dans `backend/` (Doctrine, Serializer, Validator, CORS, MakerBundle) avec une route `/api/health`
- Projet Vue 3 (Vite, Vue Router, Pinia, ESLint, Prettier) dans `frontend/`
- Environnement Docker : MariaDB 13.0, PHP 8.4-FPM, Nginx, Node 24
- Collection Postman, modèle de PR, README d'installation

---

## 2026-10-20 — Rédaction des pull requests

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/project-setup`

**Prompt :**

> Pour la PR, dnne moi le titre conventionnel à mettre ainsi que la description, et ça pour chaque PR qu'on va faire pendant le projet.

**Résultat retenu :**

- Titre et description de la PR `feature/project-setup` → `develop`, rédigés selon le modèle `.github/pull_request_template.md`

---

## 2026-10-20 — Fusion bloquée par la protection de branche

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/project-setup`

**Prompt :**

> Je ne peux pas Merge pull request dû au fait des règles de protection sur les branches

**Résultat retenu :**

- Réglage de la protection de `develop` et `main` pour un projet en solo : PR obligatoire, mais 0 approbation requise (on ne peut pas approuver sa propre PR)

---

## 2026-10-20 — Récupération des commits non poussés

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ia-usage-log`

**Prompt :**

> J'ai fusionné sans puh :/

**Résultat retenu :**

- Les commits non poussés de `feature/project-setup` sont repris sur une nouvelle branche `feature/ia-usage-log`, créée depuis `develop`, puis fusionnés par une nouvelle PR

---

## 2026-10-20 — Modèle de données

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/modele-donnees`

**Prompt :**

> Je viens d'ajouter un dossier annexe dans le projet. Il n'est pas à poussé sur github, il est simplement ici pour accompagner au développement de l'application. Prends connaissance du fichier contexte-projet.md et ensuite crée le modèle de données

Le prompt s'appuie sur deux documents de cadrage locaux (non versionnés) : le contexte du projet et la spécification du modèle de données.

**Résultat retenu :**

- 11 énumérations PHP et 22 entités Doctrine avec leurs repositories
- Validations Symfony (règles des mineurs, articles personnels, tenues, abonnements, prêts, annonces, conversations)
- Migration MariaDB avec les contraintes CHECK
- Fixtures des catégories (arborescence à 3 niveaux) et des couleurs

---

## 2026-10-23 — Écrans de connexion et d'inscription

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ecrans-authentification`

**Prompt :**

> Reproduis en Vue.js l'écran docs/maquettes/Inscription.dc.html docs/maquettes/Connexion.dc.html. Reprends exactement les couleurs, tailles, espacements et textes. Les balises sc-for, sc-if et {{ }} viennent de l'outil de maquette : traduis-les en v-for, v-if et données réactives. Mets les couleurs dans des variables CSS communes.

Le prompt s'appuie sur des maquettes HTML locales (non versionnées).

**Résultat retenu :**

- Couleurs et police dans des variables CSS communes (`frontend/src/assets/variables.css`), styles de formulaire partagés dans `main.css`
- Vues `ConnexionView` et `InscriptionView`, routes `/connexion` et `/inscription`
- Affichage du mot de passe et choix de la visibilité du profil en données réactives (`ref`, `computed`, `v-for`)

---

## 2026-10-23 — Ajustements de l'écran d'inscription

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ajustements-inscription`

**Prompts :**

> lance le serveur pour voir le rendu

> On va ajuster quelques éléments. Pour la page inscription :
> -dans le champs de 'nom d'utilisateur', enlèves le @ lea.chine et mets Nom d'utilisateur à la place.
> -dans le champs  'E-mail', enlèves vous@exemple.fr et mets E-mail à la place.
> -pour la date de naissance, ajoute un calendrier pour seléctionner une date facilement. Et garde la structure conventionnelle. Je m'explique, quand j'ai rentré une date, ça a supprimer les / et ça a juste mis les chiffres en suivant.
> -retire aussi le 100% gatuit en haut de l'écran

**Résultat retenu :**

- Serveur Vite lancé en local pour vérifier le rendu
- Textes d'aide « Nom d'utilisateur » et « E-mail », préfixe @ retiré
- Champ date natif (`type="date"`) : calendrier, format JJ/MM/AAAA conservé, date future impossible
- Pastille « 100 % gratuit » retirée

**Prompt de suivi :**

> Je viens de regarder les modifs. C'est pas mal, supprime la flèche retour en haut à gauche, il y a déjà  'Déjà inscrit ? Se connecter' en bas de la page, ajoute également un bandeau bordeaux pour habiller la page qui englobe Créer un compte et Indexez votre dressing et partagez vos tenues. je n'est pas fait :git push -u origin feature/ajustements-inscription. Je peux le faire une fois les modifs faites ou je dois en faire un nouveau ?

**Résultat retenu :**

- Flèche de retour retirée (le lien « Se connecter » en bas de page suffit)
- Bandeau bordeaux autour du titre et du sous-titre, dans le style de l'écran de connexion
- Les nouveaux commits restent sur la même branche, pas encore poussée : un seul push suffit

**Prompts de suivi (abandonnés) :**

> C'est mieux, avant que je pousse, fait une dernière modif, réduit l'espace entre 'J'accepte les conditions d'utilisation et la politique de confidentialité.' et le bouton créer son compte. Il y a u ntrop grand espace blanc.

> Je n'ai toujours pas poussé, je n'aime pas cette nouvelle version. remet le bouton comme avant mais réduit la taille du formulaire ci possible

**Résultat retenu :**

- Aucun : le rapprochement du bouton ne convenait pas. Retour à la version avec le bandeau bordeaux, bouton de création de compte en bas de l'écran

---

## 2026-10-23 — Écrans du dressing, d'une pièce et d'un article

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ecrans-inventaire`

**Prompt :**

> Reproduis en Vue.js l'écran docs/maquettes/Main.dc.html. docs/maquettes/Stockage.dc.html et docs/maquettes/Article.dc.html. Reprends exactement les couleurs, tailles, espacements et textes. Les balises sc-for, sc-if et {{ }} viennent de l'outil de maquette : traduis-les en v-for, v-if et données réactives. Mets les couleurs dans des variables CSS communes.

Le prompt s'appuie sur des maquettes HTML locales (non versionnées).

**Résultat retenu :**

- Nouvelles couleurs ajoutées aux variables CSS communes (pastels des pièces, vignettes, éléments sur photo, succès, interrupteur)
- Composant `BarreNavigation` partagé
- Vues `DressingView` (`/dressing`), `PieceView` (`/pieces/:id`) et `ArticleView` (`/articles/:id`), avec des données d'exemple en attendant l'API
- `sc-for` → `v-for` (pièces, articles, onglets, étiquettes, indicateurs de photo), `sc-if` → `v-if` (badge « Prêté »), onglet de stockage et interrupteur « Article personnel » en données réactives
- Deux défauts des maquettes corrigés : onglets qui passaient sur deux lignes, éléments de la photo masqués par le contenu

---

## 2026-10-23 — Ordre de développement front / back

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : aucune (question)

**Prompt :**

> Selon toi, est-il mieux de faire toutes les pages en front et après relier le back ou bien mixer les 2 en même temps ?

**Résultat retenu :**

- Avancer fonctionnalité par fonctionnalité (API, puis écran qui l'utilise), en commençant par l'authentification puis l'inventaire

---

## 2026-10-23 — Authentification et inventaire de bout en bout

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/authentification-inventaire`

**Prompt :**

> Termine la partie Authentification et Inventaire. Relie le back avec le front pour que ces 2 partie soit finit

**Résultat retenu :**

- API d'authentification par session Symfony (`json_login`) : inscription avec rattachement des mineurs, connexion limitée à 5 tentatives, déconnexion, utilisateur connecté
- Droits d'accès par voters : membres du logement, gestion réservée au propriétaire, articles personnels visibles par leur seul auteur
- API d'inventaire : logements, pièces, stockages, articles, recherche « Où est rangé… ? »
- Données de démonstration reprenant les maquettes, et rechargement des fixtures corrigé (catégories auto-référencées)
- Front : client API, store de session, routes protégées, écrans reliés à l'API avec gestion des erreurs
- `vendor/` et `var/` du backend dans des volumes Docker (requêtes environ 5 fois plus rapides sous Windows)
- Projet renommé « penderie » (README, Postman, `.env.example`), collection Postman complétée et vérifiée avec Newman

---

## 2026-10-23 — Ajout d'article par scan

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ajout-article-scan`

**Prompts :**

> C'est propre, on reviendra plus tard pour modifier le front. Continuons sur la fonctionnalité du scan.

Choix du service de reconnaissance des vêtements (question posée par l'assistant) :

> On va utiliser OpenRouteur avec les modèle Gemma free google/gemma-4-31b-it:free

Consignes ajoutées en cours de route :

> L'image doit être réduite
> L'image doit être convertie en JPG
> L'image doit être transformée en B64
> Le prompt envoyé au modèle doit être précis et reformulé

Le prompt s'appuie sur des maquettes HTML locales (non versionnées) : caméra, vérification du vêtement, vinyle trouvé.

**Résultat retenu :**

- Photo réduite à 1024 px et convertie en JPEG dans le navigateur puis à nouveau côté serveur (GD), encodée en base64 pour le modèle
- Reconnaissance des vêtements via OpenRouter (`google/gemma-4-31b-it:free`) : prompt système (rôle, règles, format JSON exact) et demande reformulée avec les catégories et couleurs autorisées ; chaque valeur renvoyée est vérifiée en base ; 30 analyses par heure et par utilisateur ; repli sur la saisie manuelle sans clé ou en cas d'échec
- Codes-barres lus dans le navigateur (ZXing en WebAssembly, servi par l'application) ; fiches cherchées dans Open Library, Google Books et MusicBrainz (réessai en cas de limite, correspondance exacte du code exigée)
- Création d'article avec son détail (vêtement, livre, vinyle), sa photo ou sa couverture, son emplacement et ses étiquettes
- Écrans caméra, vérification du vêtement, livre ou vinyle trouvé, saisie manuelle
- Correctif : `backend/.env` (valeurs par défaut, sans secret) n'avait jamais été versionné

**Prompts de suivi :**

> Expliuqe moi en détail comment faire, je ne comprends pas Ajoute ta clé dans .env (OPENROUTER_API_KEY=sk-or-...), puis lance docker compose up -d --build php. Le --build est nécessaire cette fois-ci, à cause de la nouvelle extension GD.
> Dis-moi quand c'est fait, sans coller la clé ici : je lancerai un vrai test de reconnaissance.

> c'est fait, il mereste le push à faire

**Résultat retenu :**

- Procédure pas à pas : création de la clé OpenRouter, ajout dans le `.env` racine (jamais dans `backend/.env`), recréation du conteneur PHP, vérification sans afficher la clé
- Test réel : une veste en jean reconnue (« Vestes en jean », Bleu, « Veste en jean », aucune marque inventée) ; les échecs du fournisseur gratuit (429, 500, 504) retombent proprement sur la saisie manuelle
- Correctifs trouvés pendant ce test : réessai de l'analyse après une surcharge, et droits d'écriture de PHP-FPM sur `var/` (la limite de 30 analyses par heure n'était jamais enregistrée)

---

## 2026-10-23 — Modèle d'IA de secours

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/ia-modele-secours`

**Prompt :**

> ajoute google/gemma-4-26b-a4b-it:free. Ensuite dit moi si le front pour le scan est fait et est-ce que la fonctionnalitée du scan est terminé ou on doit encore faire des choses

**Résultat retenu :**

- `google/gemma-4-26b-a4b-it:free` ajouté comme modèle de secours (paramètre `models` d'OpenRouter, variable `OPENROUTER_MODELE_SECOURS`)
- Cause des échecs trouvée en testant avec de vraies photos : le modèle raisonne avant de répondre (jusqu'à ~1 500 jetons, impossible à désactiver chez le fournisseur gratuit) et épuisait la limite de 400 jetons ; limite portée à 4 000, et budget global de 80 s (sous les 90 s de Nginx) avec un nouvel essai seulement s'il reste au moins 20 s
- Bilan de la fonctionnalité de scan et liste de ce qui reste à faire

---

## 2026-10-23 — Modification d'un article et caméra du scan en plein écran

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branches** : `feature/scan-plein-ecran` et `feature/modification-article`

**Prompt :**

> Modifie la fonctionnalité 'Modifier un article déjà enregistré' pour que le crayon de modification fonctionne. Pour cette page http://localhost:5173/scan mets un full screen en gardant le meme overlay, modifie juste la couleur du rond centrale plein en blanc

Le prompt est consigné une seule fois ici, pour éviter un conflit entre les deux branches.

**Résultat retenu (`feature/modification-article`) :**

- Le crayon de la fiche article ouvre le formulaire d'ajout en mode modification (`/articles/:id/modifier`), pré-rempli avec les valeurs de l'article
- Route `PUT /api/articles/{id}` : titre, catégorie (le détail change si la famille change), emplacement, étiquettes, détail ; réservée à celui qui a ajouté l'article ou au propriétaire du logement ; seul l'auteur peut changer « Article personnel »
- Correctif trouvé en testant : après le retrait d'une étiquette, la liste était renvoyée en objet JSON au lieu d'un tableau

**Résultat retenu (`feature/scan-plein-ecran`) :**

- Image de la caméra en plein écran, sous l'habillage inchangé (en-tête, cadre, consigne, onglets, boutons) ; le cadre devient transparent quand la caméra est active
- Ombre légère sous les textes pour rester lisibles sur n'importe quelle image
- Rond central du déclencheur en blanc plein

---

## 2026-11-02 — Point d'étape

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : aucune (question)

**Prompt :**

> Cela fait maintenant plus d'une semaine que je n'ai pas travaillé sur le projet, je ne me rappel plus ou en suis-je. Dit moi ce qu'on a fait depuis le début et si je suis à jour par rapport aux PR etc, et lance le serveur pour que je vois le rendu actuel.

**Résultat retenu :**

- Récapitulatif des PR #1 à #9 et des deux branches restées non poussées (modification d'article, scan en plein écran), serveur relancé avec un aperçu local des deux branches

---

## 2026-11-02 — Fiche ouverte dès la photo prise, remplie par l'IA en arrière-plan

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/scan-fiche-immediate`

**Prompt :**

> c'est bon, j'ai fais le git pull. Maintenant, je veux modifier le scan. Je vex qu'une fois que la photo soit prise, on se redirige directement sur sa fiche produit. Je ne veux plus que l'analyse ce fasse avac la caméra lancé. Je veux aussi pour le scan de vetement qu'il y ai plusieurs option d'encadré, c'est à idre, un haut (t-shirt), un bas ( pantalon) pour accompagné l'utilisateur à mettre l'artcile dans cet encadré. Je veux aussi une option sans encadré pour tout autre objet.

**Prompt de suivi :**

> Je ne fais pas encore le git push, je viens de regarder le rendu et ça ne me convient pas. Pour les encardé, je veux pas une forme noire, je veux un cadre de pointillé pour montrer visuellement à l'utilisateur ou placer l'article pour que l'analyse soit optimisé.

**Prompt de suivi :**

> Je viens de regarder le rendu, est il n'est toujours pas bon. Retire le cadrage haut, bas, etc et remet celui d'avant. Je n'ai pas fait le git push donc ca devrait être plus simple. Garde la redirection sur la fiche de l'article par contre mais laisse affiché les champs. La quand j'ai fait le test, ils n'étaient visibles, c'était l'analyse de l'IA qui la fait apparaitre au bout d'un certain temps. Ce que je veux : le scan, quand la photo est prise, direction la fiche de l'article avec les champs, la note, l'emplacement à remplir manuellement. L'IA rempli les champs qu'elle peux a travaers l'image prise, délai souhaité : 6s.

**Prompt de suivi** (réponse à la question sur le délai de 6 s) :

> On fait cette méthode : POC ( Proof of concept ) de la reconnaissance d'images. Utilisation OPEN ROUTER Bonne pratiques : L'image doit être réduite L'image doit être convertie en JPG L'image doit être transformée en B64 Le prompt envoyé au modèle doit être précis et reformulé

**Résultat écarté :**

- Cadres de visée « Haut », « Bas » et « Sans cadre » (silhouettes, puis cadres en pointillés) : abandonnés, le cadre d'origine est conservé

**Résultat retenu :**

- La photo prise, la fiche s'ouvre aussitôt avec tous ses champs, dont un nouveau champ « Note » et l'emplacement ; l'envoi de la photo puis l'analyse se poursuivent en arrière-plan et l'IA ne remplit que les champs restés vides
- API découpée en `POST /api/scans/photo` (enregistrement) et `POST /api/scans/analyse` (suggestions)
- Cause de l'affichage tardif des champs : la session PHP restait verrouillée pendant l'analyse et bloquait le chargement de la fiche ; elle est libérée dès le début de l'analyse
- Modèles gratuits OpenRouter conservés (bonnes pratiques inchangées : image réduite, JPEG, base64, prompt précis) ; le modèle le plus rapide (`gemma-4-26b-a4b-it`, 2 à 4 s) passe en premier, `gemma-4-31b-it` en secours ; analyse limitée à 20 s pour signaler vite une panne du fournisseur gratuit

**Prompt de suivi :**

> C'est mieux, mais retire les étiquettes, ajoute un champ couleur qui sera rempli par l'ia et également un champ marque

**Résultat retenu :**

- Les champs Marque et Couleur existaient déjà, mais n'apparaissaient qu'une fois la catégorie choisie : après la photo d'un vêtement, ils s'affichent dès l'ouverture de la fiche et l'IA les remplit
- Étiquettes retirées du formulaire ; en modification, celles déjà posées sur l'article sont conservées

**Prompt de suivi :**

> Jsp. Pour  le scan, j'ai toujours un problème. Ce projet est un projet universitaire, donc nous sommes plusieurs dizaines d'étudiant à faire la même chose, c'est pour cela que je te dit de passer par openrouteur, redimenssionner, etc. Pourquoi mon scan ne fonctionne t'il pas en autoomie alors que tout les autres étudiant on leurs champs qui se remplissent en 5s environ. Est ce que il y a une soluton pour reprendre le code des autres ou je ne sais quoi pour comparer, si je t'envoie un dépot github jsp.

**Résultat retenu :**

- Diagnostic d'après les journaux : la clé fonctionne (quota gratuit non atteint), mais les modèles Gemma gratuits, partagés par tous, répondent tantôt en 2 s, tantôt par une erreur 504 au bout de 13 à 27 s ; le modèle de secours de l'époque (Gemma 31B) dépendait du même fournisseur
- Si le modèle principal n'a pas répondu en 3 s, un second modèle gratuit hébergé ailleurs (`nvidia/nemotron-3.5-super-vl:free`) est interrogé en parallèle ; la première fiche valide l'emporte
- Bug trouvé en simulant OpenRouter en local (réponses lentes, 500, 504, JSON invalide) : une erreur 5xx faisait planter l'analyse au lieu de passer au modèle suivant
- L'envoi de la photo et son analyse partent en même temps au lieu de l'un après l'autre
- Autre cause de lenteur mesurée : sous Windows, chaque requête Symfony en mode debug coûte environ 2 s, à cause du dossier partagé avec Docker

---

## 2026-11-09 — Réseau social : profils, abonnements, amis et commentaires

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/reseau-social`

**Prompt :**

> C'est bon. Maintenant, faisons toute la partie sociale, avant de lancer quoi que ce soit, dit moi ce que tu as comme informations de ton coté pour la partie sociale

**Prompt de suivi** (réponses aux questions sur le périmètre) :

> 1. Je te suis.
> 2. Oui
> 3. Non
> 4. Oui
> 5. Non, ce fichier ne me parle pas

Questions posées : commencer par le réseau social seul (les tenues attendront le générateur) ; un abonné voit-il les articles du dressing ; tout membre peut-il commenter une tenue ; les profils publics sont-ils visibles sans compte ; existe-t-il une matrice des droits.

**Résultat retenu :**

- API : recherche de membres, profils, abonnement immédiat (profil public) ou demande à accepter (profil privé), choix des amis parmi les abonnés, modification du profil, commentaires d'articles réservés aux amis
- Règles regroupées dans un service `Relations` et deux voters ; un visiteur ou un abonné ne reçoit jamais l'emplacement d'un article ; les routes de consultation sont ouvertes sans compte
- Écrans : profil (le sien et celui des autres, d'après la maquette), recherche, abonnés, abonnements, amis, demandes, modification du profil, commentaires sur la fiche article
- Matrice des droits du réseau social rédigée dans le README, faute de document fourni
- Données de démonstration : profil privé de Léa, abonnés, amis, une demande en attente et des commentaires

---

## 2026-11-09 — Générateur de tenue

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/generateur-tenue`

**Prompt :**

> J'ai fait tout ce que tu m'as donné, que fais t-on maintenant ?

Proposition faite : le générateur de tenue, puis le fil des tenues ; météo avec Open-Meteo (gratuit, sans clé) et la position du navigateur ; un vêtement choisi par zone selon l'occasion et la météo, « Autre idée » pour relancer, enregistrement de la tenue.

**Prompt de suivi :**

> On part la dessus

**Résultat retenu :**

- API : proposition de tenue (haut et bas ou pièce unique, chaussures, veste s'il fait frais ou s'il pleut) parmi ses vêtements disponibles du logement ; filtre par étiquette qui écarte les vêtements portant seulement d'autres étiquettes ; météo en direct (Open-Meteo, ville via OpenStreetMap, position arrondie et réponses en cache) ; création d'étiquettes par le propriétaire et les co-propriétaires ; enregistrement, liste et suppression des tenues
- Écran « Générer » d'après la maquette (carte météo, occasions, quatre cases, « Autre idée », « Partager ») et onglet Tenues du profil
- Correctif trouvé en testant : les liens de la barre de navigation avaient un attribut `href="null"`
- Limite signalée : la saison, la chaleur, la capuche et l'imperméabilité des vêtements ne sont pas encore saisies à l'ajout d'un article

---

## 2026-11-12 — Fil des tenues

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/fil-tenues`

**Prompt :**

> Non, pas besoin de deviner.

Réponse à la question : faut-il que l'IA du scan devine la saison, la chaleur, la capuche et l'imperméabilité des vêtements avant d'attaquer le fil des tenues ? Le fil a été réalisé avec les règles déjà convenues : commentaires réservés aux amis, likes ouverts aux membres qui voient la tenue.

**Résultat retenu :**

- API : fil des tenues des membres suivis (par pages de 10), page d'une tenue ouverte aux visiteurs pour une tenue publique d'un profil public, likes, commentaires de tenues réservés au créateur et à ses amis ; likes et commentaires comptés en une requête pour toute la liste
- Écrans : onglet « Fil des tenues » et carte d'une tenue d'après la maquette, page d'une tenue avec ses commentaires, onglet Tenues du profil avec la même carte
- Partage Instagram : Instagram n'accepte pas de publication depuis un site ; le bouton génère une image de la tenue au format portrait (partagée depuis le téléphone, téléchargée sur ordinateur) et propose de copier son lien
- Bloc de commentaires extrait en composant, commun à la fiche article et à la page d'une tenue

---

## 2026-11-12 — Suivi des prêts

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/suivi-prets`

**Prompt :**

> Fais donc ça

Réponse à la proposition de faire le suivi des prêts avant la place de marché.

**Résultat retenu :**

- API : prêter un article à un membre (pseudo) ou à un simple nom, avec date de prêt, retour prévu et note ; liste de ses prêts en cours et rendus ; retour d'un prêt ; suppression d'un prêt saisi par erreur ; l'article passe « Prêté » puis redevient disponible
- Règles : prêter demande le droit de modifier l'article ; un seul prêt en cours par article ; pas de prêt d'un article en vente ou vendu ; date de prêt jamais dans le futur ; le prêt en cours n'est visible que des membres du logement
- Écrans : « Prêts » d'après la maquette (En cours / Rendus, badge « En retard » ou « Dans 10 j »), formulaire « Prêter », prêt en cours et « Marquer rendu » sur la fiche article, onglet « Prêts · N » du profil
- Données de démonstration : un prêt à un membre, un prêt en retard à un simple nom, un prêt rendu

---

## 2026-11-12 — Place de marché

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/place-de-marche`

**Prompt :**

> Passons à la place de marché

**Résultat retenu :**

- API : mise en vente d'un article par le membre qui l'a ajouté (prix, description), marché des annonces en ligne et réservées (recherche, filtres par famille, « mes annonces »), gestion de l'annonce par le vendeur (prix, réservée, en ligne, vendue à un acheteur, retirée), messagerie : une conversation par acheteur et par annonce, messages non lus
- Règles : un article personnel ou prêté ne se vend pas ; une seule annonce active par article ; vendu, l'article quitte le dressing ; retiré, il redevient disponible ; une conversation n'est visible que par ses deux participants ; le marché ne montre jamais l'emplacement
- Écrans : « Marché » et « Conversation » d'après les maquettes, page d'une annonce (contact ou gestion par le vendeur), liste des messages, formulaire « Mettre en vente », prix et annonce sur la fiche article ; la conversation se met à jour toutes les 5 secondes
- Données de démonstration : trois annonces dont une réservée, et la conversation de la maquette

---

## 2026-11-13 — Traduction en trois langues (I18N)

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/i18n`

**Prompt :**

> Top, maintenant je dois traduire mon site en 3 langue différentes, c'est la fonctionnalité I18N, la langue principale reste le français, en deuxième langue je veux de l'anglais, en troisième langue je veux du portuguais.

**Réponses aux questions posées :**

- Portugais du Portugal (pt-PT)
- Traduire aussi les données de référence (catégories, couleurs, états, statuts), pas seulement l'interface
- Langue choisie automatiquement d'après le navigateur, puis avec un sélecteur mémorisé

**Prompt de suivi :**

> Tu as fini ?

**Résultat retenu :**

- Front : vue-i18n, 427 textes par langue (`frontend/src/i18n/{fr,en,pt}.json`), pluriels selon chaque langue, dates et prix au format de la langue, sélecteur FR / EN / PT sur la connexion, l'inscription et les paramètres du profil
- API : langue lue dans `Accept-Language`, messages d'erreur, messages de validation et données de référence traduits (`backend/translations/`), le français servant de clé ; libellés d'énumérations inutilisés retirés au profit des codes
- Scan : l'IA propose le titre de l'article dans la langue de l'utilisateur
- Les textes saisis par les membres ne sont pas traduits

---

## 2026-11-13 — Back office et « Mon espace »

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/back-office`

**Prompt :**

> Mets en place un "back office" pour les utilisateurs et le "super admin" : - pour que votre commanditaire/propriétaire du site, puisse administrer son application totalement et avoir des KPI pertinentes. - pour que l'utilisateur puisse disposer d'information sur son espace

**Résultat retenu :**

- Rôles : super admin (propriétaire du site, `ROLE_SUPER_ADMIN`) qui hérite de l'administrateur du cahier des charges (`ROLE_ADMIN`) ; commande `app:admin:nommer` et compte de démonstration `admin@exemple.fr`
- Back office `/admin` : tableau de bord d'indicateurs (membres, inventaires, part des ajouts par scan, marché, prêts, réseau social, courbes sur 30 jours), gestion des membres (blocage qui ferme aussi la session en cours, rôle, suppression après affichage de son impact), référentiels (catégories, couleurs, marques) et modération (commentaires, annonces, tenues publiques)
- « Mon espace » pour chaque membre : chiffres de son inventaire, de ses prêts, de ses ventes et de son activité sociale, ajouts par mois sur un an
- Graphiques en SVG sans bibliothèque, une seule couleur de données vérifiée pour le contraste, valeurs au survol et au clavier, tableau des données
- Tout en français, anglais et portugais ; dernière connexion enregistrée pour mesurer les membres actifs

---

## 2026-11-16 — Version responsive

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/responsive`

**Prompt :**

> Parfait, maintenant fais moi une version rsponsive

**Résultat retenu :**

- Trois paliers : téléphone (inchangé), tablette à partir de 600 px (colonne de 720 px), ordinateur à partir de 1024 px
- Sur ordinateur, la barre de navigation du bas devient un menu latéral (nom de l'application, bouton « Scanner un article », onglets) ; les écrans qui l'affichent s'étendent sur la largeur
- Grilles adaptatives (articles d'une pièce, marché, profil, tenues proposées, fil des tenues, « Mon espace »)
- Fiches article et annonce sur deux colonnes, photo fixe à gauche ; connexion et inscription en carte centrée ; scan en plein écran ; bulles de messages proportionnelles à la largeur
- Vérifié à 390, 820 et 1280 px : aucun défilement horizontal

**Prompt de suivi :**

> Je veux que la page connexion/inscription soit responsive aussi.

**Résultat retenu :**

- Connexion et inscription : inchangées sur téléphone, carte centrée sur tablette, carte en deux parties sur ordinateur (bandeau de présentation avec trois atouts de l'application à gauche, formulaire à droite), en français, anglais et portugais

---

## 2026-11-16 — Site vierge et comptes de test

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/site-vierge`

**Prompt :**

> Parfait, maintenant je veux que sur reset le site (retireles informations brut pour avoir un site vierge). Crée moi un utilisateur admin, et un utilisateur classique pour que j'effectue mes tests etc

**Réponses aux questions posées :**

- Vider la base locale et changer aussi les fixtures, en gardant la démonstration disponible à la demande
- Comptes `admin@penderie.fr` et `membre@penderie.fr`

**Résultat retenu :**

- Fixtures en deux groupes : `base` (catégories, couleurs, un super admin et un membre classique) et `demo` (la même chose plus les données de démonstration)
- Base locale remise à zéro avec le groupe `base` et photos de test supprimées
- README et collection Postman mis à jour

---

## 2026-11-16 — Reprise des maquettes

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/maquettes`

**Prompt :**

> Modifie le site, reprends exactement les maquette qui sont dans ce dossier : wireframes-penderie

**Prompt de suivi :**

> Fini

**Résultat retenu :**

- Les 32 écrans des maquettes (téléphone et ordinateur) repris sur une base commune de briques d'interface (`maquette.css`) et de composants (vignette d'article, rappel d'article, illustration d'accueil)
- Ordinateur : menu latéral sur tous les écrans, menu propre au back office avec « Retour à l'application »
- API : météo pour la carte « tenue du jour », photo de profil, relation dans la recherche de membres, chemin complet de rangement et de catégorie sur la fiche, source des fiches code-barres
- Nouveaux textes en français, anglais et portugais ; vérifié dans le navigateur à 390 et 1280 px

---

## 2026-11-16 — Back office centré

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/back-office-centre`

**Prompt :**

> Merci, maintenant modifie la partie back-office, je veux qu'elle soit centré 'sur la page, actuellement ele est collé à la barre latérale à gauche

**Résultat retenu :**

- Sur ordinateur, le contenu du back office est centré dans l'espace à droite du menu latéral, comme les écrans de l'application

---

## 2026-11-16 — Mise à jour de quatre maquettes

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/maquettes-v2`

**Prompt :**

> Je viens de modifier 4 wireframes, modifie les sur le sites. C'est Main, Bureau acces, Mobile dressing, Bureau pièce article

**Résultat retenu :**

- Connexion et inscription : fond dégradé rose (vertical sur téléphone, en diagonale sur tablette et ordinateur)
- Fiche article : photo moins haute sur téléphone, photo en paysage sur ordinateur avec les commentaires dessous
- Commentaires : en-tête « Commentaires · n » et « Amis uniquement », auteur et date au-dessus du texte, suppression par « ✕ », bouton « Publier »

---

## 2026-12-01 — Refonte selon le contrat d'API et les nouvelles maquettes (backend)

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/refonte-api`

**Prompts :**

> Dans le dossier /docs ... j'ai ajouté un nouveau modèle de données qui me semble plus explicite : Contrat d'API - Appli Penderie Dit moi si mon ressenti est bon, et j'ai aussi ajouté un dossier penderie-maquettes qui est plus important que les premieres maquettes réalisé..

> Je veux m'aligner sur ces nouveaux docs. Je vuex tout lancer dans ce chantier. Pose moi les questions dont tu as besoin, etc. pour qu'on soient bien aligné, sans zone de flou, etc.

> 1/ je n'avais pas compris, tu parle d'un utilisateurs qui signale un autre utilisateur, l'utilisateur signalé est "inspécté" par l'admin (il voit ces conversation, actions, etc d'utilisateur)

> Go

> Lance l'étape 2. Il se peux que sa coupe car je vais mettre me déplacer ailleurs. Si sa coupe je pourrai relancer ou il en ai ? ou mieux vaut attendre d'etre libre ?

**Décisions prises avec l'IA (questions posées avant de coder) :** base repartie de zéro ; session par cookie plutôt que jeton ; contrôleurs écrits à la main et `openapi.yaml` rédigé ; messagerie et j'aime conservés ; un seul rôle administrateur ; scan photo en arrière-plan (Symfony Messenger) ; pièces et stockages typés avec nom libre ; article privé visible par les membres du logement ; e-mail de mot de passe oublié capté par Mailpit ; ville du générateur par géolocalisation ou saisie ; signalements avec inspection du compte signalé ; catégories en liste simple avec zone de tenue et climat ; détails d'article en texte libre ; date de retour de prêt facultative ; photo et bio de profil conservées.

**Résultat retenu :**
- Modèle de données v2 : 28 entités (logement sans propriétaire, invitations, rattachement des mineurs, pièces et stockages typés, tâches de scan, looks, notifications, signalements, journal de l'administrateur, réinitialisation du mot de passe), une migration unique avec ses contraintes CHECK
- API réécrite selon le contrat : 132 routes, règle du 404 pour ce qu'on ne doit pas voir, pagination par 20, erreurs JSON traduites
- Scan photo en arrière-plan avec Symfony Messenger (conteneur worker), e-mails de mot de passe oublié captés par Mailpit
- Back office : inspection des comptes, sanctions (bloquer, bannir, supprimer), listes fixes, signalements, journal
- Fixtures de base et de démonstration reprises des maquettes ; traductions anglaises et portugaises ; backend/openapi.yaml, collection Postman et README réécrits
- Vérifié par un test de bout en bout de l'API (209 vérifications)

---

## 2026-12-01 — Refonte des écrans selon les nouvelles maquettes (frontend)

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/refonte-ecrans`

**Prompts :**

> Lance l'étape 3

> reprends l'étape 3

**Résultat retenu :**
- Socle refait d'après les maquettes : variables de couleurs et composants communs dans `main.css`, police Inter, cadre mobile (barre de 5 onglets avec le Scan au centre) et cadre ordinateur (barre latérale), cadre séparé pour le back office
- Composants réutilisables : icônes reprises des maquettes, vignettes et tuiles d'article, badges de statut, filtre par catégorie, pagination, feuille (fenêtre du bas sur mobile), signalement, commentaires, carte de look et d'annonce
- Écrans réécrits pour l'API v2 :
  - accès et rattachement des mineurs ;
  - logement, pièces, stockages, membres et invitations ;
  - scan photo (suivi de la tâche) et code-barres, fiche, modification, prêt et vente d'un article ;
  - fil, profil, abonnés, notifications, paramètres, tableau de bord ;
  - marché, ventes, achats, messagerie, prêts ;
  - générateur, mes looks, page d'un look ;
  - back office (comptes et inspection, listes fixes, signalements, journal)
- Deux ajouts à l'API pour les écrans : catégories présentes (filtre par catégorie) et identifiant des photos d'un article
- Textes réécrits en français, anglais et portugais (mêmes clés dans les trois fichiers, vérifiées par un script) ; le caractère `@` échappé pour vue-i18n
- Vérifié par le lint, le build et un parcours automatique des écrans dans Chrome à 390 et 1440 px (clés manquantes, erreurs JS, débordements)

---

## 2026-12-14 — Accueil sans logement sur toute la largeur

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `fix/accueil-sans-logement`

**Prompt :**

> Je veux commencer par faire une modif. Pour la page d'accueil, quand il n'y a pas de logment crée, le contenu de la page ne prends pas tout l'espace disponible. Règle ça, il y a la barre latérale sur la gauche, c'est bien mais le contenu lui ne prends pas tout l'espace disponible.

**Résultat retenu :**
- Contenu limité à 1120 px au lieu de 640 px, comme sur la maquette ordinateur D04
- À partir de 1280 px : texte, étapes et bouton à gauche, illustration à droite ; en dessous, illustration au-dessus du texte, comme sur mobile
- Vérifié dans Chrome à 390, 1024, 1280 et 1440 px (aucun débordement)

---

## 2026-12-14 — Retour en arrière sur la création d'un logement

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `fix/retour-en-tete`

**Prompt :**

> Quand je vais pour créer un logement, il n'y a pas de retour en arrière, ajoute en un

**Résultat retenu :**
- Cause : dans `EnTete`, la prop `retour` déclarait `String` avant `Boolean` ; Vue lisait alors l'attribut seul (`<EnTete retour />`) comme une chaîne vide, et la flèche n'était pas affichée
- Ordre des types corrigé : le retour réapparaît sur quatre écrans (création d'un logement, invitation, page d'un look, conditions d'utilisation)
- Vérifié dans Chrome à 390 et 1440 px : lien visible, le clic revient à la page précédente

---

## 2026-12-16 — Nouveaux indicateurs, favoris et évaluations

- **Outil** : Claude Code (Claude Opus 5.5)
- **Branche** : `feature/kpi-favoris-evaluations`

**Prompts :**

> On va retravailler les KPI. DOnne moi les KPI actuels des utilisateurs et admin. Fais moi une liste

> Propose moi la nouvelle liste, je cherche quelque chose de complet et indispensable au projet, je ne veux pas que KPI générique qui sont hors périmètre.

> ça ne me convient pas, inspire toi des KPI d'instagram et des KPI de vinted pour la partir utilisateur. Pour la partie admin ça ne me convient pas non plus, il doit pouvoir faire plein d'action pour modérer l'application et voir les données de l'application nombre d'inscrits etc. Refait les 2 listes

> Utilisateurs : - dans MA boutique, enlève prix moyen, valeur en ligne, Délai moyen de vente / Admin : - dans les données, enlève part des annonces vendues / Reprends les favoris et les évaluations de Vinted / Faiq ça en 2 PR, tu peux enregistrer les vues. Commences

**Résultat retenu :**
- Première des deux PR : les données. Les actions de modération de l'administrateur viennent dans la seconde
- Tableau de bord personnel en deux parties, « Mon audience » (Instagram) et « Ma boutique » (Vinted), sur 7, 30 ou 90 jours, avec comparaison à la période précédente
- Tableau de bord de l'administrateur : inscrits, membres, contenus, marché, modération, comptes à surveiller
- Enregistrement des vues : une par jour, par membre et par contenu, sans compter ses propres visites
- Favoris sur les annonces et évaluation du vendeur par l'acheteur après la vente
- Courbes accessibles : lecture au survol, au clavier, et tableau des chiffres
- Vérifié par des tests de l'API et un parcours dans Chrome, en trois langues, à 390 et 1440 px
