# Penderie — mmi24e12-WR506D

Application web pour inventorier ce qu'on possède chez soi (vêtements, accessoires, vinyles, livres…) et savoir où chaque article est rangé : Logement › Pièce › Stockage › Article. Autour de cet inventaire : un générateur de looks selon la météo, un réseau social de looks, le suivi des prêts, un marché entre membres et un back office.

API **Symfony 7.4 LTS**, interface **Vue.js 3**, base **MariaDB 13**, le tout lancé avec **Docker**.

Le comportement de l'API est décrit par le **contrat d'API** (version 2), traduit techniquement dans [backend/openapi.yaml](backend/openapi.yaml).

## Prérequis

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (lancé avant toute commande)
- Git
- [Postman](https://www.postman.com/downloads/) (facultatif, pour tester l'API)

Aucune installation locale de PHP, Composer, Node ou MariaDB n'est nécessaire : tout tourne dans les conteneurs.

## Installation

```bash
git clone https://github.com/<votre-compte>/mmi24e12-WR506D.git
cd mmi24e12-WR506D
cp .env.example .env
```

Ouvrez `.env` et remplacez les valeurs `change_me` :

- `MARIADB_PASSWORD` et `MARIADB_ROOT_PASSWORD` : mots de passe de votre choix
- `APP_SECRET` : une chaîne aléatoire, par exemple générée avec `openssl rand -hex 32`
- `OPENROUTER_API_KEY` (facultatif) : clé gratuite à créer sur [openrouter.ai/keys](https://openrouter.ai/keys), pour la reconnaissance des articles par IA. Sans clé, le scan garde la photo et la fiche se remplit à la main.

## Lancement

```bash
docker compose up -d --build
docker compose exec php bin/console doctrine:migrations:migrate -n
```

| Service | URL | Rôle |
|---|---|---|
| Frontend Vue | http://localhost:5173 | L'application |
| API Symfony | http://localhost:8080/api/health | Répond `{"status":"ok"}` si tout fonctionne |
| Mailpit | http://localhost:8025 | Boîte de réception locale : les e-mails « mot de passe oublié » y arrivent, rien ne part sur Internet |
| MariaDB | `localhost:3306` | Base de données |

Six conteneurs tournent : `database`, `php`, `nginx`, `frontend`, `worker` (tâches en arrière-plan : analyse des scans par l'IA, avec Symfony Messenger) et `mailpit`. Les ports se changent dans `.env` s'ils sont déjà pris.

Chargez ensuite les données de départ. Deux possibilités :

```bash
# Site vierge : listes fixes (catégories, types de pièces et de stockages) et deux comptes de test
docker compose exec php bin/console doctrine:fixtures:load --group=base -n

# Site de démonstration : la même chose, plus les logements, articles, looks, ventes, prêts et signalements des maquettes
docker compose exec php bin/console doctrine:fixtures:load --group=demo -n
```

Attention : ces commandes vident la base avant de la remplir. Pour repartir d'un site vierge, supprimez aussi les photos de `backend/public/uploads/`.

Arrêter le projet :

```bash
docker compose down          # conserve la base de données
docker compose down -v       # supprime aussi les données et les dépendances installées
```

## Comptes de test

Chargés dans les deux cas, avec le mot de passe `penderie2026` :

| E-mail | Nom d'utilisateur | Rôle |
|---|---|---|
| `admin@penderie.fr` | `admin` | Administrateur : accès au back office |
| `membre@penderie.fr` | `membre` | Membre classique, sans logement ni article |

## Comptes de démonstration

Avec `--group=demo`, s'ajoutent ces comptes (e-mail `<nom d'utilisateur>@exemple.fr`, mot de passe `penderie2026`) :

| Nom d'utilisateur | Situation |
|---|---|
| `lea.martin` | **Compte principal** : vit au logement « Paris, rue des Lilas » avec Camille et Julie ; articles privés, prêts (dont un en retard), annonce réservée par Julie, looks publiés et brouillons, invitée à rejoindre « Chez Mamie », demande de rattachement de Tom en attente ; vues, ventes et évaluations pour remplir le tableau de bord |
| `camille.r` | Partage le logement de Léa ; met en vente le manteau camel ; a publié « Look du dimanche », que seuls ses amis Julie, Noa et Léa M. peuvent commenter |
| `julie.b` | Partage le logement de Léa ; a réservé la robe portefeuille ; prête une pochette à Léa |
| `noa.p` | Compte **privé**, suivi par Léa ; deux demandes d'abonnement en attente ; annonce « Montre acier » signalée |
| `marie.dupont` | Logement « Chez Mamie » ; adulte de Sam |
| `sam.d` | **Mineur** rattaché à Marie : membre de « Chez Mamie », ne peut ni vendre ni réserver |
| `tom.l` | **Mineur** en attente : compte en lecture seule tant que Léa n'a pas accepté |
| `lea.m` | Commentaire signalé deux fois pour spam |
| `user4821` | Compte **bloqué**, profil signalé pour harcèlement |

Pour donner (ou retirer) le rôle d'administrateur à un compte :

```bash
docker compose exec php bin/console app:admin:nommer lea.martin@exemple.fr
docker compose exec php bin/console app:admin:nommer lea.martin --retirer
```

## Fonctionnalités de l'API

- **Compte** : inscription (prénom, e-mail, date de naissance, nom d'utilisateur, mot de passe, conditions), connexion par **session** (cookie `HttpOnly`), 5 essais au plus, mot de passe oublié par e-mail (lien valable 1 heure, à usage unique, réponse toujours neutre), réglages (public ou privé, langue, bio, photo), changement de mot de passe, suppression du compte.
- **Tableau de bord personnel**, sur 7, 30 ou 90 jours, chaque mesure étant comparée à la période précédente :
  - **mon audience** : abonnés et leur courbe, vues du profil, comptes touchés, interactions, taux d'engagement (interactions / vues des looks), trois meilleurs looks ;
  - **ma boutique** : montant des ventes et courbe par mois, articles vendus, annonces par statut, vues, favoris et acheteurs intéressés par annonce, évaluations reçues, achats ;
  - une **vue** est comptée une fois par jour, par membre et par contenu. Ne comptent pas : ses propres visites, celles des visiteurs sans compte et celles de l'administrateur.
- **Mineurs** : un compte de moins de 18 ans demande son rattachement à un adulte. Tant que l'adulte n'a pas accepté, il est en **lecture seule** (403 sur toute écriture). Accepté, il rejoint les logements de son adulte ; il ne crée pas de logement, ne vend pas et ne réserve pas.
- **Logements** : pas de propriétaire, tous les adultes ont les mêmes droits. On y entre par invitation (nom d'utilisateur) ou par lien d'invitation (un adulte accepte la demande). Quitter un logement supprime ses articles ; le dernier adulte qui part supprime le logement, avec ses mineurs.
- **Pièces et stockages** : un type pris dans une liste gérée par l'administrateur, et un nom libre facultatif.
- **Articles** : une pièce obligatoire, un stockage facultatif. Les détails dépendent de la famille de la catégorie : marque, couleur, matière, taille (vêtement) ; modèle (accessoire) ; auteur (livre) ; artiste (vinyle). Un article **privé** n'est visible que des membres du logement. Seul le propriétaire modifie, déplace, prête, vend ou supprime son article.
- **Scan** :
  - **photo** : l'API répond tout de suite (202) avec un numéro de tâche. Le conteneur `worker` envoie la photo à un modèle de vision d'OpenRouter, qui propose catégorie, nom, couleur, matière et marque. L'écran suit la tâche (en cours, terminé ou échec). 30 analyses par heure et par membre ; les tâches de plus de 24 heures sont nettoyées par `app:scans:nettoyer` ;
  - **code-barres** : livres sur Open Library (Google Books en secours), vinyles sur MusicBrainz.
- **Marché** : prix fixe et état (neuf, très bon état, bon état, usé). Les étapes sont : réserver, annuler la réservation, marquer vendu. S'y ajoutent mes ventes, mes achats et une messagerie entre acheteur et vendeur, des **favoris**, et l'**évaluation** du vendeur (1 à 5 étoiles et un commentaire facultatif), réservée à l'acheteur, une seule fois, après la vente. La note moyenne est affichée sur le profil du vendeur et sur ses annonces. Une annonce ne montre jamais la pièce ni le stockage. Aucun paiement dans l'application.
- **Prêts** : à un membre ou à un simple nom. La date du jour est automatique et la date de retour prévue facultative (badge « en retard »). L'article prêté est masqué dans le logement. Seul un prêt rendu peut être supprimé.
- **Looks** : générateur selon la météo du jour à la ville choisie (géolocalisation ou saisie, via Open-Meteo). Il compose un look avec les articles rangés et non privés, en tenant compte de la zone de tenue et du climat de chaque catégorie. Un look est en brouillon ou publié, et reçoit des j'aime et des commentaires. Quand un de ses articles part en vente, en prêt ou en privé, il sort du look, qui **repasse en brouillon** avec un motif.
- **Réseau social** :
  - le profil a trois rubriques : En vente, Collection, Looks ;
  - abonnements, avec acceptation pour un compte privé, et **amis** choisis parmi les abonnés : seuls les amis commentent ;
  - fil des looks et des nouveaux articles ;
  - notifications ;
  - **signalement** d'un profil, d'un look, d'une annonce ou d'un commentaire, avec un motif.
- **Back office** (administrateur) :
  - tableau de bord global, sur 7, 30 ou 90 jours : inscrits et leur courbe, membres (actifs, adultes et mineurs, bloqués, bannis), contenus, ventes et montant échangé, modération (signalements reçus et traités, délai, motifs, sanctions), comptes à surveiller ;
  - comptes : recherche, **inspection** d'un compte (contenus, commentaires, annonces, signalements, sanctions, conversations du marché), bloquer, débloquer, bannir (l'e-mail ne peut plus resservir), supprimer ;
  - listes fixes : catégories, types de pièces et de stockages. Une valeur encore utilisée ne peut pas être supprimée ;
  - signalements regroupés par contenu, avec la décision : classer, supprimer le contenu, supprimer et bloquer ou bannir l'auteur ;
  - **journal** : chaque action de l'administrateur y est inscrite, y compris chaque lecture d'une conversation.
- **Trois langues** : français (langue principale), anglais et portugais du Portugal. Les messages d'erreur, les catégories, les types et la météo suivent la langue du compte ou l'en-tête `Accept-Language` ; le texte français sert de clé dans `backend/translations/`.

### Qui voit quoi

| Contenu | Qui le voit |
|---|---|
| Profil (nom, photo) | Tout le monde, sauf un compte bloqué ou banni |
| Rubriques d'un profil public | Tout le monde, même sans compte |
| Rubriques d'un profil privé | Le membre et ses abonnés acceptés |
| Emplacement d'un article (logement, pièce, stockage) | Les membres du logement uniquement |
| Article privé | Les membres du logement |
| Article prêté | Son propriétaire |
| Brouillon d'un look | Son auteur |
| Commenter un look ou un article | Les amis de l'auteur (et les membres du logement pour un article) |
| Conversation du marché | L'acheteur et le vendeur, et l'administrateur lors d'une inspection (inscrite au journal) |

Ce qu'une personne n'a pas le droit de voir répond **404**, jamais 403, pour ne pas révéler que cela existe.

## Interface

Les écrans suivent les maquettes `penderie-maquettes` : une version mobile (390 px) et une version ordinateur (1440 px).

- **Mise en page** :
  - sur mobile, une barre de 5 onglets en bas (Logement, Fil, Scan au centre, Marché, Profil) ;
  - à partir de 1024 px, une barre latérale ;
  - le back office a son propre cadre, avec sa navigation.
- **Écrans** :
  - accès : connexion, inscription, mot de passe oublié, rattachement d'un mineur ;
  - logement : pièces, stockages, recherche « Où est rangé… ? », membres, invitations ;
  - scan : photo, analysée en arrière-plan, ou code-barres ;
  - article : fiche, modification, prêt, mise en vente ;
  - social : fil, profil, abonnés, évaluations, notifications, paramètres, tableau de bord ;
  - marché : annonces, favoris, ventes, achats, messagerie, prêts ;
  - looks : générateur, mes looks, page d'un look ;
  - back office : tableau de bord, comptes et inspection, listes fixes, signalements, journal.
- **Langues** : tous les textes sont dans `frontend/src/i18n/` (`fr.json`, `en.json`, `pt.json`, mêmes clés dans les trois fichiers). Le caractère `@` s'y écrit `{'@'}` (syntaxe de vue-i18n).
- **Socle** :
  - les couleurs, les espacements et les composants communs (boutons, cartes, onglets, bandeaux, badges) sont dans `frontend/src/assets/main.css` ;
  - les composants réutilisables sont dans `frontend/src/components/`.

## API

La liste complète des demandes (138 routes), avec leurs paramètres, leurs réponses et leurs erreurs, est dans [backend/openapi.yaml](backend/openapi.yaml). Ouvrez-la dans [Swagger Editor](https://editor.swagger.io) ou importez-la dans Postman.

- Les listes sont paginées par 20 : `{ elements, total, page, pages }`, avec `?page=2`.
- Les listes d'articles se filtrent par catégorie : `?categorie=<id>`.
- Les codes de réponse :
  - **200**, **201** (créé), **202** (traitement en arrière-plan), **204** (sans contenu) ;
  - 400, 401 (non connecté), **403** (vu mais pas le droit d'agir), **404** (introuvable ou invisible), **422** (règle métier), 429, 503.
- Les erreurs sont en JSON : `{"message": "…"}`, plus `violations` (`{"champ": "message"}`) pour une erreur 422.

## Commandes utiles

```bash
docker compose exec php bin/console doctrine:migrations:migrate
docker compose exec php bin/console app:scans:nettoyer          # supprime les tâches de scan de plus de 24 h
docker compose exec php bin/console messenger:failed:show       # analyses en échec
docker compose logs -f worker                                   # suivre les analyses des scans
docker compose exec php composer require <paquet>
docker compose exec frontend npm run lint
```

Les dépendances PHP (`vendor/`) et le cache Symfony (`var/`) vivent dans des volumes Docker, pour de meilleures performances sous Windows et macOS : utilisez toujours Composer via `docker compose exec php`.

Les photos sont enregistrées dans `backend/public/uploads/` (non versionné) : `scans/` (temporaires), `articles/` et `avatars/`.

Après une modification de `.env` (par exemple l'ajout de la clé OpenRouter), recréez les conteneurs PHP pour qu'ils la prennent en compte :

```bash
docker compose up -d php worker
```

## Postman

Importez `postman/penderie.postman_collection.json` dans Postman. La collection suit les sections du contrat. Lancez d'abord « Compte › Connexion (Léa) » : Postman garde le cookie de session, et les requêtes remplissent elles-mêmes les identifiants à réutiliser (logement, pièce, article, annonce…). Le dossier « Administrateur » se connecte avec `admin@penderie.fr`. La collection s'appuie sur les données de démonstration : chargez-les avec `--group=demo` avant de la lancer.

## Structure

```
backend/      API Symfony 7.4 (openapi.yaml : contrat technique)
frontend/     Application Vue 3 (Vite, Vue Router, Pinia)
docker/       Images et configuration (PHP-FPM, Nginx)
postman/      Collection Postman de l'API
ia-usage/     Suivi des prompts IA utilisés
compose.yaml  Orchestration des services
```

En développement, le serveur Vite relaie les appels `/api/*` vers Symfony : le front et l'API partagent la même origine, ce qui permet l'authentification par cookie de session.

## Workflow Git

Le projet suit **Gitflow** :

- `main` : toujours déployable, ne reçoit que des fusions de `develop` (release) ou de `hotfix/…`
- `develop` : branche d'intégration
- `feature/<nom>` : une branche par fonctionnalité, créée depuis `develop`
- `hotfix/<nom>` : correctif urgent, créé depuis `main`

Aucun commit direct sur `main` ni sur `develop` : tout passe par une **Pull Request** (description rédigée, relecture, puis fusion), même en travaillant seul.

Les messages de commit suivent les [Conventional Commits](https://www.conventionalcommits.org/fr/) au présent de l'impératif, un commit par intention :

```
feat: ajoute la recherche d'un article
fix: corrige le décompte des articles prêtés
docs: complète la procédure d'installation
```

Préfixes utilisés : `feat`, `fix`, `docs`, `refactor`, `test`, `chore`.

Ne sont jamais versionnés : `vendor/`, `node_modules/`, `.env`, `.env.local` et tout secret.

## Usage de l'IA

Les prompts utilisés avec un assistant IA sont consignés dans [ia-usage/prompts.md](ia-usage/prompts.md).
