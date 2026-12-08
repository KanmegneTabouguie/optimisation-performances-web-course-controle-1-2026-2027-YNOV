# Optimisation des performances web — Galerie Boissières

| Renseignements | Détails |
|---|---|
| **Auteur** | André Kanmegne Tabouguie |
| **Formation** | Mastère 2 Ynov Dev Fullstack |
| **Objet du contrôle** | Analyser et améliorer les performances de la page `/carousel` |
| **Environnement** | Application Symfony et base PostgreSQL exécutées localement sur ordinateur portable |

## Synthèse

Le premier affichage de la galerie téléchargeait **736,89 Mo**, dont **736,85 Mo de photos**. La création d’images adaptées à leur taille d’affichage et le chargement progressif ramènent le poids de la page à **0,36 Mo**. Sur trois essais Lighthouse avec le profil mobile simulé, le délai médian d’affichage du plus grand élément visible passe de **27,95 s à 1,97 s**.

Une seconde correction réduit les lectures de la base de données de **164 à 2 par affichage**. La galerie conserve ses 121 photos, leurs liens et leur ordre.

## 1. Contexte et diagnostic

La boutique a constaté une baisse de fréquentation après la refonte du site. Pour un visiteur sur mobile, attendre plusieurs secondes avant de voir une guitare peut suffire à interrompre la visite. L’analyse a donc suivi le parcours d’un client qui ouvre la page `/carousel`, parcourt les modèles puis agrandit une photo.

Deux observations expliquaient où chercher en priorité.

- **Dans le navigateur**, certaines vignettes de 84 × 56 pixels téléchargeaient une photo de 6 000 × 4 000 pixels pesant 12 à 13 Mo. Même les photos tout en bas de la page étaient demandées dès l’ouverture. Le premier audit comptait 121 demandes d’images et la première grande photo pesait à elle seule 1,87 Mo.
- **Sur le serveur**, l’application cherchait chaque modèle, puis ses photos, en interrogeant la base de données à répétition. Le panneau de mesure de Symfony a compté 164 requêtes pour construire une seule page.

## 2. Corrections apportées

**Des photos adaptées à l’écran.** Un script prépare les images au format WebP avant la mise en ligne. Pour une vignette, le navigateur choisit une version de 84 ou 168 pixels de large. Pour une grande photo, il choisit entre 360, 720 et 1 080 pixels selon l’écran. Un clic ouvre toujours l’original pour examiner les détails de la guitare.

**La première photo passe en priorité.** Le navigateur charge les autres photos à mesure qu’elles se rapprochent de l’écran. Il en anticipe certaines, ce qui explique les 32 images chargées à l’ouverture. La page réserve aussi la place de chaque image et présente les fiches en colonne sur mobile. Le texte reste ainsi en place pendant l’arrivée des photos.

**Deux lectures de la base suffisent.** La première récupère les fiches des guitares. La seconde récupère leurs photos en une fois. L’application rassemble ensuite les photos par modèle et conserve aussi les fiches sans photo. Une comparaison du HTML avant et après cette correction a confirmé que les textes, les liens et l’ordre des 121 photos étaient identiques.

## 3. Résultats avant et après correction

### 3.1. Affichage de la galerie

Lighthouse, l’outil de mesure de Chrome, a ouvert chaque version trois fois sur le même ordinateur, avec un écran mobile simulé et une connexion limitée pour les besoins du test. Le tableau donne la médiane, c’est-à-dire la valeur du milieu. Les mesures portent sur l’ouverture de la galerie, avant tout défilement.

| Mesure à l’ouverture | Avant | Après |
|---|---:|---:|
| Poids total téléchargé | 736,89 Mo | 0,36 Mo |
| Dont photos | 736,85 Mo | 0,27 Mo |
| Nombre de photos téléchargées | 121 | 32 |
| Délai d’affichage du plus grand élément visible (LCP) | 27,95 s | 1,97 s |
| Temps de blocage cumulé du navigateur (TBT) | 35 ms | 0 ms |
| Déplacements du contenu pendant le chargement (CLS, 0 signifie que le contenu reste en place) | 0,007 | 0 |
| Note de performance Lighthouse | 75/100 | 99/100 |

Le volume de photos téléchargé à l’ouverture diminue de **99,96 %**. D’autres images sont téléchargées si le visiteur poursuit sa lecture ou ouvre un original.

### 3.2. Temps de réponse du serveur

Cette seconde comparaison a été faite **après** la correction des images, en changeant uniquement la façon de lire la base de données.

| Mesure pour afficher une page | Avant | Après |
|---|---:|---:|
| Nombre de requêtes à la base | 164 | 2 |
| Durée cumulée des requêtes par visite (médiane de 5 visites) | 26,63 ms | 1,55 ms |
| Délai avant le premier octet de la page (médiane de 20 visites) | 29,80 ms | 12,12 ms |

Le serveur commence à répondre environ **18 millisecondes plus tôt** dans cet essai local. Le gain le plus visible pour le visiteur vient des images.

## 4. Vérifications complémentaires

**Essai manuel dans Chrome.** Entre les deux relevés manuels, la note passe de 56 à 84/100, le plus grand élément apparaît en 2,2 s au lieu de 11,3 s et les déplacements du contenu passent de 0,022 à 0. Le navigateur reste toutefois bloqué pendant 550 ms au total, contre 660 ms au départ. Le dernier relevé signale 11 tâches longues. Le premier avait des extensions actives et sa capture d’écran avait dépassé le délai prévu. Ces conditions justifient de conserver les résultats manuels séparément des trois essais contrôlés.

**Visibilité dans les moteurs de recherche.** La note de référencement de 45/100 a été reproduite sur la version de développement. Symfony y envoie la consigne `noindex`, qui demande aux moteurs de recherche de ne pas référencer la page. En mode production sur la même machine, la consigne disparaît et la note atteint 91/100. Il reste à vérifier ce que reçoit un moteur de recherche sur le site public.

**Lisibilité et accessibilité.** Le lien sans nom, les liens difficiles à explorer et le contraste insuffisant signalés pendant le test provenaient de la barre d’outils de développement. Sur la galerie en mode production, il reste à indiquer que la page est en français, à remplacer le titre « Hello CarouselController! » et à rédiger une courte description. Certaines photos différentes portent aussi le même nom de lien lorsque les guitares partagent le même nom de modèle.

## 5. Conclusion et limites

La galerie conserve son contenu tout en demandant moins de données au navigateur et moins de travail à la base. Les mesures établissent ce gain sur une machine locale avec un seul visiteur simulé. Pour en vérifier l’effet sur la boutique, il faudrait mesurer le délai d’affichage depuis les pays de ses visiteurs, puis suivre combien de personnes ouvrent la galerie et poursuivent vers une fiche produit. Ces données aideraient à déterminer si la lenteur a contribué à la baisse de fréquentation ou des ventes.

Sur le serveur canadien doté de 2 cœurs et de 2 Go de mémoire, deux vérifications seraient particulièrement utiles : observer le temps de réponse avec plusieurs visiteurs simultanés et vérifier si les photos déjà téléchargées sont réutilisées lors d’une seconde visite.

---

## Annexe — Protocole et résultats détaillés

**Mesures des images.** Les six rapports Lighthouse 12.8.1 sont conservés dans le [dossier des mesures](mesures/). Les deux versions utilisaient Chrome sans extensions, la même base de données et Symfony en mode production. Lighthouse réinitialisait le stockage du navigateur à chaque passage. La version d’origine utilisait les fichiers d’affichage de la révision `4c0e772` sur le port 8890. La version optimisée répondait sur le port 8889.

| Passage | Note avant → après | Affichage du plus grand élément avant → après | Temps de blocage avant → après |
|---|---:|---:|---:|
| 1 | 39 → 99 | 133,43 → 1,96 s | 1 829 → 0 ms |
| 2 | 75 → 99 | 27,93 → 2,03 s | 2 → 0 ms |
| 3 | 75 → 99 | 27,95 → 1,97 s | 35 → 0 ms |

Le premier passage sur la version d’origine a été particulièrement lent. Le poids des images était en revanche identique à chaque passage d’une même version : 736 848 653 octets avant, 270 720 après. Pour relancer un essai, adapter le port et le nom du fichier de sortie.

```sh
lighthouse http://127.0.0.1:8889/carousel --only-categories=performance \
  --chrome-flags="--headless --disable-extensions" --output=json --output-path=rapport.json
```

**Mesures du serveur.** Après une première visite pour préparer chaque version, le panneau Doctrine de Symfony a fourni les durées des requêtes en mode développement. Les cinq valeurs étaient de 33,74 / 40,99 / 26,63 / 22,28 / 21,81 ms avant et de 2,73 / 1,30 / 1,51 / 1,77 / 1,55 ms après. Le délai avant le premier octet a été mesuré séparément en mode production. Pour le reproduire, exécuter vingt fois la commande suivante et retenir la médiane. Le résultat est exprimé en secondes.

```sh
curl -fsS -o /dev/null -w '%{time_starttransfer}\n' http://127.0.0.1:8889/carousel
```

**Conditions du dernier essai manuel.** Le relevé a été effectué avec Lighthouse 13.5.0 et Chromium 158, sur l’ordinateur portable, avec le profil simulé « Moto G Power » et le réglage « 4G lente ». Le premier contenu apparaît en 1,6 s. Les notes complémentaires sont de 88/100 en accessibilité, 96/100 en bonnes pratiques et 45/100 en référencement. L’origine des tâches longues et des erreurs de console de ce passage reste à identifier dans le rapport original. Lors d’un essai séparé en mode production sans extensions, Lighthouse a relevé une tâche longue de 89 ms et aucune erreur de console.
