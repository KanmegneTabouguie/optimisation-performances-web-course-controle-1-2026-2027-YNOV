# Performance mobile de la galerie Boissières

**André Kanmegne Tabouguie — Mastère 2 Ynov Dev Fullstack**

## Pourquoi intervenir

La galerie présente les guitares aux visiteurs de la boutique. Télécharger plusieurs centaines de mégaoctets avant même de parcourir les modèles consomme le forfait mobile du visiteur et mobilise la bande passante du VPS canadien. Sur une connexion lente, la première guitare peut apparaître assez tard pour que le visiteur quitte la page. Établir un lien avec la baisse de fréquentation ou du chiffre d’affaires demanderait les données de trafic et de conversion de la boutique.

## Diagnostic initial

Le premier audit mobile dans le navigateur indiquait 56/100, un LCP de 11,3 s, un TBT de 660 ms et un CLS de 0,022. Sur 737,0 Mo transférés, 736,9 Mo provenaient de 121 images. La première grande photo pesait 1,87 Mo. Des vignettes de 84 × 56 px téléchargeaient des originaux de 6000 × 4000 px pesant jusqu’à 12–13 Mo. Lighthouse estimait à environ 241 Mo le gain potentiel lié à la livraison des images. Les extensions actives et un délai dépassé lors de la capture limitaient la comparaison de ce premier score.

Le template confirmait deux causes distinctes. Il demandait le fichier original quelle que soit sa taille à l’écran et plaçait toutes les photos dans le chargement initial. Redimensionner une photo en CSS conserve son poids réseau. Les vignettes dépourvues de dimensions contribuaient aussi aux déplacements signalés par Lighthouse.

## Protocole et résultats

Six navigations locales avec Lighthouse CLI 12.8.1 en mode mobile, limitation simulée, Chrome headless sans extensions, sans défilement. Les deux instances utilisaient le mode production de Symfony sans barre de debug, les assets compilés et la même base. Le témoin servait les templates de la révision `4c0e772` sur le port 8890. La version corrigée utilisait le port 8889. Trois audits indépendants par version, avec réinitialisation du stockage par Lighthouse. Pour reproduire un passage, adapter le port et le nom du fichier de sortie.

```sh
lighthouse http://127.0.0.1:8889/carousel --only-categories=performance \
  --chrome-flags="--headless --disable-extensions" --output=json --output-path=rapport.json
```

| Indicateur, médiane des trois passages | Avant | Après |
|---|---:|---:|
| Score de performance | 75/100 | 99/100 |
| LCP, apparition du plus grand élément visible | 27,95 s | 1,97 s |
| TBT, temps de blocage cumulé | 35 ms | 0 ms |
| CLS, déplacements de mise en page | 0,007 | 0 |
| Requêtes image initiales | 121 | 32 |
| Octets transférés pour les images | 736 848 653 | 270 720 |
| Octets transférés pour toute la page | 736 894 053 | 361 310 |

| Passage | Score avant → après | LCP avant → après | TBT avant → après |
|---|---:|---:|---:|
| 1 | 39 → 99 | 133,43 → 1,96 s | 1 829 → 0 ms |
| 2 | 75 → 99 | 27,93 → 2,03 s | 2 → 0 ms |
| 3 | 75 → 99 | 27,95 → 1,97 s | 35 → 0 ms |

Les transferts image sont identiques sur les trois passages de chaque version. Le témoin montre une forte variabilité du LCP et du TBT, particulièrement au premier passage. Les six rapports Lighthouse complets sont dans [mesures](mesures/). Après décompression, consulter `audits.resource-summary.details.items` pour les octets et les requêtes, et `audits.network-requests.details.items` pour chaque fichier.

## Correctifs livrés

- Le script Python génère les fichiers WebP avant déploiement. Les vignettes disposent de variantes de 84 et 168 px. Les grandes photos disposent de variantes de 360, 720 et 1080 px sélectionnées avec `srcset` et `sizes`. Le serveur évite le réencodage à chaque consultation. Cliquer sur une image ouvre l’original et permet d’inspecter les détails hors du recadrage.
- Le HTML donne la priorité à la première grande photo. Les 120 autres images utilisent le chargement différé natif. Le navigateur anticipe certaines photos proches de la zone visible, d’où les 32 requêtes observées. La galerie affiche une liste continue de fiches.
- Les dimensions explicites réservent l’espace des images. La balise viewport et la disposition en colonne sur mobile adaptent les fiches à la largeur de l’écran. Les 121 images figurent toujours dans le HTML et toutes les variantes référencées ont été vérifiées.

## Conclusion et suites

La page transfère **99,96 % d’octets image en moins** au chargement initial. Le LCP médian diminue d’environ **93 %**. Ces gains mesurent l’ensemble des changements. Un visiteur qui défile jusqu’en bas déclenche d’autres chargements.

Le contrôleur effectue aussi des lectures Doctrine dans des boucles. Une prochaine expérience consisterait à compter les requêtes SQL, mesurer le TTFB, puis comparer une lecture groupée sur la même base. Sur le VPS de 2 cœurs et 2 Go de RAM, il resterait à mesurer la latence depuis les pays des visiteurs, les en-têtes de cache lors d’une seconde visite et le comportement sous concurrence. Enfin, des mesures terrain du LCP et du parcours de consultation permettraient de vérifier l’effet commercial réel.
