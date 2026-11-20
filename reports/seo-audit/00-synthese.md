# Audit SEO / AEO / GEO de cary.bio : synthèse et plan d'action

Date : 20 novembre 2026. Détails et preuves : `01-technique-contenu.md` (technique et contenu, 34 problèmes, inventaire de 124 URL) et `02-mots-cles-concurrents-aeo-geo.md` (requêtes réelles, concurrents, AEO/GEO, liens).

## Ce qui a été vérifié, et comment

| Type | Contenu | Source |
|---|---|---|
| Fait vérifié | Crawl complet depuis l'accueil (280 URL), sitemap, robots, balises, JSON-LD, en-têtes, poids des pages | requêtes HTTP réelles sur cary.bio |
| Fait vérifié | 436 fiches infirmiers publiques, dont 63 seulement atteignables par lien | API publique `/api/public/nurses` + crawl |
| Fait vérifié | Requêtes réellement tapées (autocomplétion Google, 110 requêtes de départ) | suggestqueries.google.com |
| Relevé | Résultats de recherche pour 20 requêtes (DuckDuckGo, région France, pas Google) | duckduckgo.com |
| Mesure de laboratoire | LCP mobile 5,5 à 6,7 s sur les landings (Playwright, 1 passage) | indicatif, pas de données terrain |
| Non disponible | Volumes de recherche, difficulté, CPC, positions Google, trafic, Core Web Vitals terrain, Search Console, backlinks complets | aucun accès à ces outils |

## Réponses courtes

- **Ce qui empêche de ranker** : Google ne peut pas découvrir 86 % des fiches (pagination en JavaScript, sitemap sans fiches, cassé jusqu'à aujourd'hui) ; pages lourdes (photos en base64 dans le HTML, JS non compressé) ; fiches minces et dupliquées ; H1 sans mot-clé ; très peu d'autorité de marque (aucune mention presse trouvée, pas d'entité Wikidata).
- **Mots-clés les plus rentables** : réservation locale « prise de sang à domicile + ville » et « infirmière à domicile + ville / arrondissement » (Marseille décliné en 13003, 13008, 13013, 13015… dans l'autocomplétion). Ensuite les questions avant réservation : prix et remboursement, ordonnance, à jeun, délai des résultats.
- **Concurrents** : Casa Lab (même service, environ 2 760 pages ville/quartier, prix affiché), Doctolib, Soinvite, Libheros, Medicalib, pages « à domicile » des laboratoires, Pages Jaunes. Côté infirmiers : Inzee.care (gratuit, financé par les URPS).
- **Positions de cary.bio relevées** : seulement sur les requêtes de marque.

## Plan priorisé

| Priorité | Problème / opportunité | URL | Preuve | Impact | Correctif | Difficulté |
|---|---|---|---|---|---|---|
| P0 | Sitemap en erreur 500 | /sitemap.xml | `import.meta.glob` inexistant côté Nitro | aucune découverte par sitemap | **corrigé et déployé (6650f911)** | faible |
| P0 | 373 fiches sur 436 sans lien crawlable | /infirmiers, /infirmier/ville/* | pagination par boutons sans href ; `?page=2` = page 1 | fiches non découvertes | pagination SSR par URL `?page=n` | moyenne |
| P0 | Sitemap sans aucune fiche | /sitemap.xml | 18 URL | idem | ajouter les fiches indexables | faible |
| P1 | `<html>` sans `lang` | toutes | `<html><head>` | signal de langue absent | `htmlAttrs.lang = fr` | faible |
| P1 | Photos base64 dans le HTML | /infirmiers (3,4 Mo) | `data:image/jpeg;base64` dans `__NUXT_DATA__` | lenteur, crawl | servir les photos par URL | moyenne |
| P1 | 1,4 Mo de JSON pour 4 avatars | toutes les landings | `/api/public/nurses?limit=24` = 1 436 Ko | LCP | endpoint léger | faible |
| P1 | JS/JSON non compressés | /_nuxt/*.js | 464 Ko servis, 149 Ko en gzip | LCP, TBT | gzip nginx | faible |
| P1 | Fiches minces / FAQ identique sur 446 fiches | /infirmier/* | 398 fiches sans présentation | contenu de faible valeur | noindex des fiches vides, FAQ générée | moyenne |
| P1 | Adresses postales utilisées comme « ville » | 44 fiches | title « Infirmier libéral à 48 Avenue … » | SEO + **vie privée (DPO)** | ville seule | moyenne |
| P1 | 15 fiches en double | ex. alexiane-giraud / profil-980b… | titles identiques | dilution | fusion côté admin + 301 | décision humaine |
| P1 | og:image inutilisable | 91 pages | data URI / chemin relatif | partages sans aperçu | URL absolue | faible |
| P1 | H1 sans mot-clé | /, /prise-de-sang-a-domicile, /infirmiers… | « Les soins viennent à vous. » | pertinence | mot-clé dans le H1, accroche en sous-titre | faible |
| P2 | /contact en noindex, nofollow | /contact | balise robots | confiance (YMYL) | indexer | faible |
| P2 | Faux établissement « Cary Marseille » en JSON-LD | pages ville | MedicalBusiness sans adresse | données structurées trompeuses | Service + ItemList | faible |
| P2 | Annuaires et villes sous-maillés | /infirmiers, Aubagne, Martigues | 0 à 3 liens entrants | découverte | liens footer « villes desservies » | faible |
| P2 | www.cary.bio en 200 | www | 200 au lieu de 301 | doublon (limité par canonical) | 301 nginx | faible |
| P2 | Cannibalisation | /laboratoires vs /prise-de-sang-a-domicile | même intention dans le title | dilution | titles différenciés | faible |
| P2 | Pages manquantes | — | 404 vérifiés | requêtes non couvertes | guides prix/remboursement, ordonnance, à jeun ; À propos ; actes infirmiers | moyenne |
| P3 | lastmod, Twitter cards, og:locale, slugs `profil-<hex>`, casse des villes, `/forgot-password` indexable, logo 466 Ko | divers | voir 01 | faible | voir 01 | faible |

## Ordre d'exécution

1. Technique (P0/P1 automatisables) : pagination, sitemap des fiches, lang, avatars légers, photos par URL, og:image, H1, contact, JSON-LD, maillage, titles.
2. Serveur : gzip et 301 www (nginx).
3. Contenu : guides avant réservation (sources officielles Ameli / NGAP citées, pas de prix inventé), page À propos, pages par acte.
4. Hors code (à faire par l'équipe) : Google Search Console + Bing Webmaster (soumettre le sitemap), fiche Google Business, dédoublonnage des 15 fiches, validation DPO des adresses, relances aux infirmiers pour remplir leur présentation, démarches de liens (laboratoires partenaires, URPS, presse locale, French Tech).

## Limites

Aucune garantie de « top 1 » ne peut être donnée : les positions dépendent aussi de l'autorité du domaine, de l'ancienneté et des concurrents. Pas de Search Console, pas de volumes, pas de Core Web Vitals terrain, visibilité ChatGPT / Perplexity non testée.
