# Audit SEO technique et contenu : cary.bio

**Date des mesures** : 20 novembre 2026 (matin, heure de Paris), juste après la réparation du sitemap (commit `6650f911`).
**Méthode** : requêtes HTTP réelles (curl et Python `requests` + BeautifulSoup) sur https://cary.bio, crawl des liens internes depuis l'accueil, API publique (`/api/public/nurses`, `/api/public/labs`, `/api/public/directory-cities`), mesures de laboratoire avec Playwright (Chromium, profil Pixel 5), et lecture du code (`frontend/`, `backend/api/public/`).
**Périmètre** : audit seulement. Aucun fichier du dépôt n'a été modifié et rien n'a été déployé. Le seul fichier créé est ce rapport.
**Règle** : aucun volume de recherche ni aucune position Google n'est cité. Ces données n'ont pas été vérifiées.

---

## 0. Synthèse

| Gravité | Nb | Sujets |
|---|---|---|
| P0 | 2 | 86 % des fiches infirmiers sont orphelines (ni lien crawlable, ni sitemap) ; le sitemap couvre 18 URL sur environ 464 URL indexables |
| P1 | 9 | `<html>` sans `lang` ; photos en base64 dans le HTML (3,4 Mo pour `/infirmiers`) ; 1,4 Mo de JSON chargé sur chaque landing pour afficher 4 avatars ; JS et JSON servis sans compression ; adresses postales utilisées comme « ville » (titles, URL) ; fiches doublons ; fiches minces ou quasi identiques (91 % sans présentation) ; `og:image` en data URI ou relative ; H1 sans mot-clé |
| P2 | 13 | Cannibalisation prise de sang / soins / accueil ; `/contact` en `noindex, nofollow` ; FAQ identique sur 446 fiches ; `MedicalBusiness` « Cary Marseille » fictif ; `sameAs` mal utilisé ; « Zone d'intervention France » ; pages ville du sitemap orphelines ; `/laboratoires` et `/infirmiers` peu maillées ; www servi en 200 ; 370 Ko de CSS inline par page ; pas de cache sur les images landing ; LCP lent sur les landings ; titles et descriptions trop longs |
| P3 | 10 | `lastmod` absent ; Twitter Cards et `og:locale` absents sur une partie des pages ; slugs `profil-xxxx` et `-oneandlab` ; casse « Aix-en-provence » ; alt vides ; dimensions d'images absentes ; liens `/login?returnTo=` ; `/forgot-password` indexable ; textes de pages ville non utilisés ; image OG carrée 512 px |

---

## 1. Inventaire des URL

### 1.1 Chiffres

| Source | URL | Détail |
|---|---|---|
| Sitemap (`/sitemap.xml`) | **18** | 12 statiques + 4 villes infirmiers + 2 villes laboratoires. Pas de `lastmod`. |
| Crawl depuis `/` (BFS, sans limite de profondeur, file vidée) | **280 découvertes / 280 crawlées** | profondeur maximale 4 |
| dont exclues car bloquées par robots.txt | 177 | 103 `/login?returnTo=…` (règle `Disallow: /login`) + 74 `/rendez-vous/nouveau?provider_id=…` (règle `Disallow: /rendez-vous/`) |
| dont exclues car hors périmètre public | 2 | `/nurse/register`, `/lab/register` (règles `Disallow: /nurse/`, `/lab/`) : liens non suivis |
| dont pages de contenu analysées | **103** | 13 statiques, 63 fiches infirmier, 10 fiches labo, 11 pages ville infirmiers, 6 pages ville labos |
| Présentes dans le sitemap mais **non trouvées par le crawl** | 2 | `/infirmier/ville/aubagne`, `/infirmier/ville/martigues` (0 lien entrant) |
| Fiches infirmiers publiques (API, pagination complète) | **436** | `pagination.total = 436` ; seules **63** sont liées depuis le site |
| Fiches laboratoires publiques (API) | **10** | toutes liées depuis `/laboratoires` |
| Fiches `/professionnel/<slug>` | inconnu | pas d'endpoint de liste public et aucun lien trouvé sur le site ; aucune fiche n'a pu être vérifiée |
| Pages `/pharmacie/<uuid>` | inconnu | pages d'atterrissage QR en `noindex, nofollow` (code `pages/pharmacie/[id].vue` l. 111) ; hors périmètre d'indexation |

**Échantillon de fiches vérifiées** : les 63 fiches infirmier trouvées par le crawl, plus **18 fiches orphelines** choisies dans l'API (4 avec présentation, 4 avec avis, 10 au hasard, graine 42), plus les **10 fiches labo**. Total : **91 fiches** analysées. Toutes répondent 200, ont un canonical auto-référent, un seul H1 et un JSON-LD valide.

**Estimation des URL indexables** (200, sans `noindex`, canonical auto-référent) : 12 statiques + 446 fiches + 6 pages ville éditoriales, soit **environ 464**. Le sitemap en contient 18 (3,9 %).

### 1.2 Tableau d'inventaire

Le tableau complet (124 lignes) est en **annexe A**. Résumé par type :

| Type | Nb analysées | Statut | Title moyen | H1 | Canonical | Robots | Mots visibles (médiane) | JSON-LD |
|---|---|---|---|---|---|---|---|---|
| Landings et éditoriales (`/`, `/prise-de-sang-a-domicile`, `/soins-infirmiers-a-domicile`, `/pour-les-*`, `/infirmiers`, `/laboratoires`) | 10 | 200 | 50-79 car. | 1 | auto | indexable | 2 000 à 5 500 | WebPage, WebSite, Organization, BreadcrumbList, FAQPage (sauf annuaires) |
| Légales (`/cgv`, `/mentions-legales`, `/politique-confidentialite`) | 3 | 200 | 23-35 | 1 | auto | indexable | 800 à 1 000 | aucun |
| `/contact` | 1 | 200 | 14 | 1 | auto | **noindex, nofollow** | 188 | aucun |
| Pages ville éditoriales (Marseille, Aix, Aubagne, Martigues infirmiers ; Marseille, Aix labos) | 6 | 200 | 37-68 | 1 | auto | indexable | 1 940 à 2 630 | + MedicalBusiness, FAQPage |
| Pages ville sans texte (dont 8 slugs = adresses postales) | 13 | 200 | 50-88 | 1 | auto | noindex, follow | 112 à 145 | MedicalBusiness « Cary <ville> » |
| Fiches infirmier | 81 | 200 | 45-90 | 1 | auto | indexable | 397 à 744 (≈ 410 sans présentation) | WebPage, Person, MedicalBusiness, BreadcrumbList, FAQPage, AggregateRating si avis |
| Fiches labo | 10 | 200 | 50-92 | 1 | auto | indexable | 383 à 636 | MedicalOrganization/MedicalBusiness, BreadcrumbList, FAQPage |

---

## 2. Technique

### 2.1 robots.txt (`frontend/server/routes/robots.txt.ts`)

```
User-agent: *
Allow: /
Disallow: /admin/ /nurse/ /pro/ /lab/ /subaccount/ /preleveur/ /patient/ /profile/ /rendez-vous/ /api/
Disallow: /login
Sitemap: https://cary.bio/sitemap.xml
```

Le fichier est correct. `/pro/` ne bloque pas `/professionnel/`, et `/lab/` ne bloque pas `/laboratoire/` (préfixes avec slash). Les pages à token (`/p/rdv/*`, `/qr/*`, `/pharmacie/*`) ne sont pas bloquées, mais elles portent `noindex, nofollow`, ce qui est le bon choix.

### 2.2 Redirections, variantes d'URL, 404

| Test | Résultat | Avis |
|---|---|---|
| `http://cary.bio/` | 301 → `https://cary.bio/` | OK |
| `http://www.cary.bio/` | 301 → `https://www.cary.bio/` | une étape, puis pas de redirection vers l'apex |
| `https://www.cary.bio/`, `https://www.cary.bio/infirmiers` | **200**, canonical `https://cary.bio/...` | doublon d'hôte rattrapé par le canonical, mais une 301 serait plus propre (P2) |
| `/infirmiers/` (slash final), `/INFIRMIERS`, `?utm_source=x`, `?page=2` | 200, canonical `https://cary.bio/infirmiers` | canonical correct |
| `/pour-les-infirmiers/tarifs`, `/pour-les-laboratoires/tarifs` | 301 → `/pour-les-…#tarifs` en une étape ; ancre `id="tarifs"` présente | OK |
| `/infirmiers/marseille`, `/infirmiers/ville/marseille`, `/laboratoires/marseille` | 301 → `/infirmier/ville/marseille` (ou labo) en une étape | OK |
| `/Laboratoire/biogroup` | 301 → `/laboratoire/biogroup` | OK |
| Page, fiche, ville ou pharmacie inexistante | **404** réel | OK, pas de soft 404 |
| `/infirmier/ville/paris`, `/laboratoire/ville/paris`, `/laboratoire/ville/aubagne`, `/laboratoire/ville/martigues` | 404 (aucun professionnel) | cohérent ; les textes éditoriaux de ces villes ne sont pas utilisés (P3) |
| `/p/rdv/abc` (token invalide) | 200 + `noindex, nofollow` | soft 404, sans impact SEO |
| `/sitemap.xml/` | 200 | sans impact |

Aucune chaîne de redirection trouvée : toutes les 301 testées vont à la cible en une étape.

### 2.3 Canonicals, hreflang, langue

- Canonical présent, unique et auto-référent sur les 124 URL de contenu analysées. Il normalise www, slash final, casse et paramètres.
- **Aucun attribut `lang` sur `<html>`.** Le HTML servi commence par `<!DOCTYPE html><html><head>`, et aucun `htmlAttrs` n'existe dans `nuxt.config.ts` ni dans `app.vue`.
- hreflang absent. C'est normal pour un site uniquement en français (un `hreflang="fr"` n'est pas nécessaire). `og:locale` est absent.

### 2.4 Doublons title, description, H1

- Sur les 124 URL analysées, aucun title ni aucune description n'est en double strict. Un seul H1 par page.
- **Mais 15 paires de fiches infirmiers portent le même nom** (données API). Exemples vérifiés en HTTP :
  - `/infirmier/alexiane-giraud` et `/infirmier/profil-980bafb53348` : même title « Alexiane Giraud - Infirmier libéral à Marseille | Cary », chacune avec son propre canonical.
  - `/infirmier/adeline-cheli` et `/infirmier/adeline-cheli-`
  - `/infirmier/anais-de-loriol-oneandlab` et `/infirmier/profil-c2f9dc9c63a7`
  - aussi `laura-saada` / `laura-saada-oneandlab`, `bleitrach-ilana-oneandlab` / `ilana-bleitrach`, etc.
- Les H1 de l'accueil et de `/soins-infirmiers-a-domicile` sont presque identiques : « Les soins viennent à vous. » et « Les soins viennent à domicile ».

### 2.5 Données structurées (JSON-LD)

Tous les blocs JSON-LD des 124 pages se parsent sans erreur (`json.loads`). Types trouvés :
- Landings : `@graph` WebPage + WebSite + Organization (+ ContactPoint) + BreadcrumbList + FAQPage (`composables/useLandingSeo.ts`).
- Fiche infirmier : WebPage + Person + MedicalBusiness (+ AggregateRating si avis) + BreadcrumbList, puis un 2e bloc FAQPage (`composables/usePublicProfile.ts` et `PublicProfileLayout`).
- Fiche labo : `["MedicalOrganization","MedicalBusiness"]` + BreadcrumbList + FAQPage.
- Pages ville : `MedicalBusiness` nommé « Cary Marseille » avec `areaServed` City (`useLandingSeo` avec `medicalBusiness: true`).

Problèmes de fond (détaillés en section 5) : MedicalBusiness sans `address`, `telephone` ni `image` ; `sameAs` qui pointe vers la page ville du site ; entité « Cary <ville> » qui n'existe pas ; FAQPage identique sur 446 fiches ; pas de `sameAs` (App Store, réseaux) dans Organization ; `logo` = `/images/logo-cary.png` de 466 Ko.

### 2.6 Open Graph et Twitter

- Les landings ont un jeu OG et Twitter complet. L'image est `https://cary.bio/android-chrome-512x512.png` (178 Ko, **carrée 512×512**, l'icône de l'app).
- Pages légales et `/contact` : pas d'`og:image`. `/contact` n'a aucune balise OG.
- **91 des 123 pages analysées ont un `og:image` relatif ou en data URI** :
  - fiches sans photo : `og:image` = `/images/logo-cary-header.png` (relatif, refusé par Facebook, LinkedIn et WhatsApp) ;
  - fiches avec photo : `og:image` = `data:image/jpeg;base64,/9j/4AAQ…` (ex. `/infirmier/adeline-cheli-`, `/infirmier/amar-chloe-`, `/infirmier/chanonat-jade-`, `/infirmier/ilana-bleitrach`, `/infirmier/joseph-zenou`). Une data URI n'est jamais lue par les réseaux sociaux.
- Fiches : pas de balise `twitter:*`. Au total, 95 pages sur 123 n'en ont pas.

### 2.7 Images

- Images des landings : WebP de 4 à 219 Ko, `width`/`height` présents, `loading="lazy"` sous la ligne de flottaison, `fetchpriority="high"` sur le hero. Bon niveau. Les plus lourdes : `soin-domicile-senior.webp` 219 Ko, `soin-domicile-patiente.webp` 159 Ko, `soin-domicile-tension.webp` 150 Ko.
- `/images/landing/**` est servi **sans `Cache-Control`**. Seul `/images/care/**` a une `routeRules` (7 jours, `nuxt.config.ts` l. 55).
- **Photos des professionnels stockées et servies en base64** (`profile_image_url` = `data:image/jpeg;base64,…`) : 50 infirmiers ont une photo, de 48 à 628 Ko chacune, 18,7 Mo au total. Elles sont injectées dans le HTML (balise `<img>` + payload `__NUXT_DATA__` + `og:image`), donc 2 à 3 fois par page. Aucune n'a de `width`/`height`. Elles ne sont pas indexables dans Google Images (pas d'URL).
- Les vignettes de soins (`/images/care/*.webp`, environ 10 par fiche) ont `alt=""` et pas de dimensions. Le `alt=""` est acceptable si elles sont décoratives (le libellé est à côté). Il faut quand même ajouter les dimensions.
- `alt` vide sur des images de contenu des landings (5 sur 8 sur `/pour-les-patients`, `/pour-les-laboratoires`, `/pour-les-professionnels`).

### 2.8 En-têtes HTTP, compression, cache

| Ressource | Compression | Cache-Control |
|---|---|---|
| HTML | gzip ✔ | **absent** (pas de `s-maxage`/`stale-while-revalidate`, donc chaque visite repasse par le rendu SSR) |
| `/_nuxt/*.js` | **aucune** : `D8EadyHY.js` est servi en 464 485 octets bruts ; en gzip il ferait 149 282 octets (-68 %) | `public, max-age=31536000, immutable` ✔ |
| `/_nuxt/*.css` | à vérifier (petits fichiers) | immutable ✔ |
| `/api/public/nurses` (JSON) | **aucune** | absent |
| `/images/care/**` | n/a | 7 jours ✔ |
| `/images/landing/**` | n/a | **absent** |
| Toutes les réponses | | HSTS `max-age=31536000` (sans `includeSubDomains` ni `preload`), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, CSP `frame-ancestors` ✔ |

Diagnostic probable : nginx a `gzip on` avec les `gzip_types` par défaut (`text/html` seulement). Il faut ajouter `text/javascript application/javascript application/json text/css application/xml image/svg+xml`, et brotli si le module est disponible. La config nginx n'est pas dans le dépôt : à corriger sur le serveur.

**Poids du HTML** (décompressé) : environ 370 Ko de `<style>` inline sur **chaque** page (6 balises `<style>`, dont `nuxt-ui-colors`). Accueil 523 Ko. Fiche sans photo 410 Ko. **`/infirmiers` 3 404 Ko** (2,3 Mo gzip). **`/infirmier/ville/marseille` 3 188 Ko**. `/laboratoire/laboratoire-labio` 1 080 Ko. Fiche avec photo jusqu'à 2 102 Ko (`/infirmier/chanonat-jade-`).

### 2.9 TTFB mesuré

Mesure curl × 3 par page, depuis le poste d'audit. Connexion TCP ≈ 0,13 s, donc la latence réseau est notable.

| Page | TTFB (3 essais) | Total téléchargement |
|---|---|---|
| `/` | 0,56 / 0,59 / 0,65 s | 0,78-0,89 s |
| `/prise-de-sang-a-domicile` | 0,53 / 0,57 / 0,66 s | 0,73-0,80 s |
| `/infirmier/joseph-zenou` | 0,57 / 0,58 / 0,61 s | 1,05-1,10 s |
| `/laboratoire/laboratoire-labio` | 0,55 / 0,55 / 0,57 s | 1,17-1,23 s |
| `/infirmier/ville/marseille` | 0,75 / 0,75 / 0,80 s | 1,72-1,91 s |
| `/infirmiers` | 0,79 / 0,81 / 0,87 s | 1,66-1,91 s |

Avec une connexion réutilisée (crawl Python), le TTFB médian sur 124 pages est de **0,174 s** (max 0,83 s). Le temps serveur est donc correct. Le problème est le poids des réponses, pas le rendu.

### 2.10 Core Web Vitals

- **API PageSpeed Insights : échec.** Les 5 appels (`/`, `/infirmiers`, `/prise-de-sang-a-domicile`, `/infirmier/ville/marseille`, `/infirmier/joseph-zenou`) ont renvoyé `429 Quota exceeded … 'Queries per day'` (quota partagé, sans clé API). **Aucune donnée terrain CrUX n'a donc été obtenue.**
- **Mesure de laboratoire de remplacement** (Playwright/Chromium, Pixel 5, CPU ralenti ×4, réseau 1,6 Mb/s et 150 ms de latence, 1 passage par page). Ce sont des valeurs de laboratoire indicatives, pas des CWV officiels. Le TBT est approximé par la somme des long tasks au-delà de 50 ms.

| Page | FCP | LCP | élément LCP | CLS | TBT approx. | Transfert | Requêtes |
|---|---|---|---|---|---|---|---|
| `/` | 1,6 s | **6,7 s** | image hero | 0,00 (0,148 sans bridage réseau) | 768 ms | 1,7 Mo* | 108 |
| `/prise-de-sang-a-domicile` | 1,4 s | **5,5 s** | image hero | 0,001 | 477 ms | 1,7 Mo | 101 |
| `/pour-les-infirmiers` | 1,9 s | **6,2 s** | image hero | 0 | 1 213 ms | 1,5 Mo | 118 |
| `/infirmiers` | 1,9 s | 3,1 s | paragraphe | 0 | 596 ms | 3,8 Mo | 114 |
| `/infirmier/ville/marseille` | 1,9 s | 1,9 s | H1 | 0,001 | 590 ms | 3,4 Mo | 95 |
| `/infirmier/joseph-zenou` | 1,7 s | 1,7 s | H1 | 0,001 | 621 ms | 1,8 Mo | 116 |

\* Sans bridage réseau, l'accueil transfère **4,4 Mo** en 149 requêtes : JS 1,5 Mo (110 fichiers), images 1,46 Mo (dont 1 Mo de photos base64), et **un fetch `/api/public/nurses?limit=24&page=1` de 1,4 Mo** déclenché par `composables/usePublicProAvatars.ts` (appelé dans `LandingMaquetteHero.vue`) pour afficher 4 avatars. Sous bridage, ce fetch et les images concurrencent l'image LCP, ce qui explique en partie les LCP de 5,5 à 6,7 s. Le CLS de 0,148 sans bridage sur l'accueil est probablement lié à l'apparition de ces avatars.

---

## 3. Rendu SSR

Vérifié sur le HTML brut, sans exécuter de JavaScript :

- **Fiches** : nom (H1), note et nombre d'avis, zone, soins proposés, présentation (ex. 200 mots sur `/infirmier/joseph-zenou`), **texte des avis** (ex. « Yannis G. 21 octobre 2026 … » sur `/infirmier/gregory-intilla`) et FAQ sont présents dans le HTML servi. ✔
- **Annuaires** `/infirmiers`, `/laboratoires`, pages ville : les 24 premières cartes (nom, ville, extrait, lien `<a href>`) sont dans le HTML. ✔ **Mais la pagination est en JavaScript seulement** (`UButton @click="loadPage(...)"` dans `pages/infirmiers/index.vue` l. 44-62 et `pages/infirmier/ville/[ville].vue` l. 68-72). Il n'y a ni `<a href="?page=2">` ni rendu SSR de `?page=2` : `https://cary.bio/infirmiers?page=2` renvoie la page 1.
- **Avis globaux** : la note « 4,8 » et les avis récents (« Victoria K. », « Elodie T. ») sont dans le HTML de `/` et `/pour-les-patients`. ✔
- Textes éditoriaux longs (`seo/pages/*.ts`, `seo/cities/**`) : rendus en SSR. ✔
- **Seul contenu client** : les avatars de la preuve sociale du hero (`usePublicProAvatars`, `onMounted`). C'est sans enjeu SEO, mais c'est coûteux en performance (voir 2.10).

---

## 4. Contenu

### 4.1 Intention, mot-clé probable, cannibalisation

Les mots-clés ci-dessous sont déduits du title, du H1 et du texte. Aucun volume n'a été vérifié.

| URL | Intention | Mot-clé principal probable (title) | H1 actuel | Risque |
|---|---|---|---|---|
| `/` | navigationnelle / transactionnelle | prise de sang et soins infirmiers à domicile | « Les soins viennent à vous. » | cannibalise les 2 pages service |
| `/prise-de-sang-a-domicile` | transactionnelle | prise de sang à domicile | « La prise de sang vient chez vous » | concurrencée par `/`, `/laboratoires`, `/laboratoire/ville/*` |
| `/soins-infirmiers-a-domicile` | transactionnelle | soins infirmiers à domicile | « Les soins viennent à domicile » | concurrencée par `/`, `/infirmiers` |
| `/pour-les-patients` | informationnelle | soins à domicile (patients) | « Vos soins, chez vous » | **doublon d'intention avec `/`** : même description de fond, même bloc avis, 3 236 mots contre 3 235 |
| `/infirmiers` | locale / annuaire | infirmier à domicile (France) | « Un infirmier. Près de chez vous. » | proche de `/soins-infirmiers-a-domicile` |
| `/laboratoires` | annuaire | « Prise de sang à domicile : annuaire des laboratoires » | « Un laboratoire. Près de chez vous. » | **le title commence par le même mot-clé que `/prise-de-sang-a-domicile`** |
| `/infirmier/ville/<ville>` | locale | infirmier à domicile <ville> | « Infirmier à domicile à <Ville> » | bon ciblage |
| `/laboratoire/ville/<ville>` | locale | prise de sang à domicile <ville> | « Prise de sang à domicile à <Ville> » | bon ciblage, mais l'intention « prise de sang Marseille » est partagée avec `/infirmier/ville/marseille`, qui parle aussi de prises de sang |
| `/pour-les-infirmiers` | B2B | logiciel / demandes de soins infirmier libéral | « Vos tournées, bien organisées » | OK (absorbe l'ancienne page tarifs) |
| `/pour-les-laboratoires` | B2B | prélèvements à domicile laboratoire | « Vos prélèvements, une équipe coordonnée » | OK |
| `/pour-les-professionnels` | B2B | prescripteurs | « Vos patients à domicile, le suivi avec vous » | OK |
| Fiches | navigationnelle (nom) + locale | « <Nom> infirmier libéral <ville> » | nom | doublons (4.3) |

Similarité textuelle (Jaccard sur 5-grammes, texte visible complet) : aucune paire de landings au-dessus de 0,15. Le problème vient donc des titles, H1 et intentions, pas d'un texte copié. Le paragraphe éditorial de l'accueil contient une section « Une direction produit sobre, médicale et durable » : c'est un vocabulaire interne, sans valeur pour la recherche.

### 4.2 Pages ville

- Les textes éditoriaux des villes (`frontend/seo/cities/{nurses,labs}/*.ts`) sont **uniques** (Jaccard ≤ 0,10 entre villes), sauf **Aix-en-Provence et Marseille (infirmiers) : 0,30**, une reprise partielle notable.
- Les 6 pages ville éditoriales font 1 940 à 2 630 mots, ont une FAQ et sont indexables. ✔
- Les pages ville sans texte (13 trouvées) font 112 à 145 mots et sont en `noindex, follow`. ✔ C'est la bonne protection.
- **Mais 8 de ces pages ont pour « ville » une adresse postale**, car le champ `city_plain` contient l'adresse complète. Exemples : `/infirmier/ville/48-avenue-fournacle-13013-marseille`, `/infirmier/ville/9-traverse-des-rosiers-13014-marseille`, `/infirmier/ville/22-rue-nationale-908-13124-peypin`, `/laboratoire/ville/avenue-paul-sirvent-13380-plan-de-cuques`. L'API `/api/public/directory-cities?kind=nurses` renvoie des dizaines d'entrées de ce type, et 44 des 436 fiches ont une adresse en guise de ville.
- `/infirmier/ville/aubagne` et `/infirmier/ville/martigues` sont **dans le sitemap, sans aucun lien interne**.
- `/laboratoire/ville/aix-en-provence` n'a qu'un lien entrant (depuis une fiche labo). `/laboratoire/ville/marseille` en a 4.

### 4.3 Fiches publiques : contenu mince et dupliqué

Données de l'API (436 infirmiers) :
- **398 sur 436 (91 %) sans présentation.** La fiche type compte alors environ 410 mots visibles, dont environ 75 % de gabarit (menu, 5 FAQ identiques, footer, soins). Le seul contenu propre est le nom, la ville et la liste de soins.
- **274 sur 436 ont « France » comme ville** dans l'annuaire (API liste) ; 15 n'en ont aucune. Sur les fiches, « Zone d'intervention France · 5 km autour » s'affiche sur **64 des 81 fiches** analysées.
- 16 fiches ont au moins un avis.
- 278 slugs sont du type `profil-<hex>` et 73 se terminent par `-oneandlab` (ancien nom de marque). 7 se terminent par un tiret (`adeline-cheli-`).
- 15 paires de doublons de nom (voir 2.4). 9 noms contiennent un double espace, qui apparaît dans les titles : « Adeline  Cheli  - … », « Sofia Amrouche  - … ».
- Titles avec adresse : « NOUR-EL-HOUDA Bagdadi  - Infirmier libéral à 9 Traverse des rosiers 13014 Marseille | Cary » (90 caractères), « Deborah Cohen  - Infirmier libéral à 126 Rue du commandant rolland 13008 Marseille | Cary ».
- Meta description = début brut de la biographie : « 🧪✨ Laboratoire Biosud – Marseille 9e ✨🧪\nMembre du réseau Biogroup… » (`/laboratoire/biogroup`), 27 à 29 caractères sur `/infirmier/laissus-pascale-oneandlab` et `/infirmier/chanonat-jade-`.
- Fiches labo : 4 sur 10 avec slug `profil-…`. Une « fiche laboratoire » porte un nom de personne (`/laboratoire/profil-dca50b266596` « Catherine Carboni »). Faute d'orthographe probable sur « Cerbaliance Bouchard ».

### 4.4 FAQ

FAQ présentes et balisées sur toutes les landings sauf les annuaires, sur les 6 pages ville éditoriales et sur toutes les fiches. Les 5 questions des fiches infirmiers sont **identiques sur 436 pages** (`pages/infirmier/[slug].vue` l. 22-43), et il en va de même pour les fiches labo et pro. Depuis 2023, Google n'affiche plus les résultats enrichis FAQ que pour des sites gouvernementaux ou de santé faisant autorité. Le balisage n'apporte donc quasiment rien, alors que le texte dupliqué alourdit chaque fiche.

### 4.5 Maillage interne

Liens entrants (pages distinctes parmi les 103 crawlées) :

| Page | Liens entrants | Remarque |
|---|---|---|
| `/`, `/prise-de-sang-a-domicile`, `/soins-infirmiers-a-domicile`, `/pour-les-*`, `/contact` | 103 (menu et footer) | `/contact` reçoit tout ce jus mais est en `noindex, nofollow` |
| `/infirmiers` | **3** (`/`, `/pour-les-patients`, `/soins-infirmiers-a-domicile`) | absent du menu et du footer |
| `/laboratoires` | **2** (`/pour-les-patients`, `/prise-de-sang-a-domicile`) | absent du menu et du footer |
| `/infirmier/ville/marseille`, `/aix-en-provence` | 24 (depuis des fiches) | aucun lien depuis les landings |
| `/infirmier/ville/aubagne`, `/martigues` | **0** | orphelines |
| `/laboratoire/ville/aix-en-provence` | 1 | |
| Fiches infirmier liées | 63 sur 436, 1 à 2 liens entrants chacune | 373 orphelines |

Les liens « Infirmiers » et « Laboratoires » du menu pointent vers les pages B2B `/pour-les-infirmiers` et `/pour-les-laboratoires`, pas vers les annuaires. Le footer lie `/cgv` sous le libellé « Conditions d'utilisation ».

---

## 5. Liste numérotée des problèmes

### P0 : bloquants pour l'indexation des annuaires

**1. 373 fiches infirmiers sur 436 (86 %) sont orphelines : aucun lien crawlable.**
- *Preuve* : le crawl complet depuis `/` (280 URL, file vidée) n'atteint que 63 fiches. `/infirmiers` et `/infirmier/ville/marseille` n'affichent que 24 cartes, et la pagination est faite de `<UButton @click="loadPage(...)">` sans `href`. `curl https://cary.bio/infirmiers?page=2` renvoie les mêmes 24 fiches. L'API annonce `"total":436` pour les infirmiers et 229 pour Marseille seul.
- *Impact* : Google ne découvre pas ces fiches et ne peut pas les indexer. Les requêtes locales « infirmier à domicile <ville> » et « <nom> infirmier » sont perdues.
- *Correctif* : pagination SSR par URL. `usePublicDirectory` (`frontend/composables/usePublicDirectory.ts`) lit `route.query.page` ; les boutons deviennent des `<NuxtLink :to="{ query: { page: n } }">` dans `pages/infirmiers/index.vue`, `pages/laboratoires/index.vue` et `pages/infirmier|laboratoire/ville/[ville].vue`. Les pages `?page=n` gardent un canonical auto-référent (`/infirmiers?page=2`) au lieu de pointer vers la page 1 : il faut adapter `useLandingSeo` / `useSeoEditorialPage` pour inclure `page>1`. En complément : liens « autres infirmiers à <ville> » sur chaque fiche.

**2. Le sitemap ne liste que 18 URL sur environ 464 indexables : aucune fiche.**
- *Preuve* : `https://cary.bio/sitemap.xml` contient 18 `<loc>` et aucune `/infirmier/<slug>` ni `/laboratoire/<slug>`. Le code `frontend/server/routes/sitemap.xml.ts` ne lit que `listSeoStaticPaths()` et `directory-cities`.
- *Impact* : combiné au point 1, 446 fiches n'ont aucun moyen d'être découvertes.
- *Correctif* : dans `sitemap.xml.ts`, paginer `GET {apiInternalBase}/public/nurses?limit=50&page=n` et `/public/labs` (et un endpoint pros si les fiches pro doivent être indexées), puis ajouter `/infirmier/<slug>` et `/laboratoire/<slug>`. N'inclure que les fiches indexables (voir point 7). Ajouter `<lastmod>` (date de mise à jour du profil, à exposer dans l'API) et, à terme, un sitemap index (`sitemap-pages.xml`, `sitemap-infirmiers.xml`…). Mettre en cache la réponse (ex. `routeRules: { '/sitemap.xml': { swr: 3600 } }`).

### P1 : forts

**3. `<html>` sans attribut `lang`.**
- *Preuve* : le HTML commence par `<!DOCTYPE html><html><head>`. Aucun `htmlAttrs` dans le frontend.
- *Impact* : signal de langue absent pour les moteurs et les lecteurs d'écran (accessibilité), mauvaise détection possible par les outils.
- *Correctif* : `app: { head: { htmlAttrs: { lang: 'fr' } } }` dans `frontend/nuxt.config.ts` (bloc `app.head`, l. 104), et `og:locale` = `fr_FR` dans `useLandingSeo`.

**4. Photos des professionnels en base64 dans le HTML : `/infirmiers` pèse 3,4 Mo.**
- *Preuve* : `/infirmiers` = 3 404 Ko décompressés, dont `__NUXT_DATA__` = 1 541 Ko ; images `data:537KB`, `data:525KB`… `/infirmier/ville/marseille` = 3 188 Ko. `/infirmier/chanonat-jade-` = 2 102 Ko. 50 photos, 18,7 Mo au total en base de données (`profiles.profile_image_url`).
- *Impact* : temps de téléchargement de 1,7 à 1,9 s rien que pour le HTML (mesuré). Le seuil de 15 Mo de Googlebot n'est pas atteint, mais le budget de crawl, le rendu, le LCP mobile et la consommation de données en pâtissent.
- *Correctif* : stocker les photos comme fichiers (ex. `/uploads/profiles/<id>-<hash>.webp`, redimensionnés en 160, 320 et 640 px) et ne renvoyer qu'une URL dans `backend/api/public/nurses/index.php`, `labs/index.php`, `nurse/[slug].php` et `lab/[slug].php`. Ajouter une migration dans `database/` pour convertir l'existant. En attendant, ne pas renvoyer `profile_image_url` en data URI dans les listes. Côté front (`PublicProfileCard`), utiliser `<img width height loading="lazy">`.

**5. Chaque landing télécharge 1,4 Mo de JSON pour afficher 4 avatars.**
- *Preuve* : sur l'accueil (Playwright), la plus grosse ressource est `Fetch https://cary.bio/api/public/nurses?limit=24&page=1` avec 1 436 Ko. Le code est `frontend/composables/usePublicProAvatars.ts`, utilisé par `components/landing/maquette/LandingMaquetteHero.vue`.
- *Impact* : concurrence directe avec l'image LCP. LCP de laboratoire de 5,5 à 6,7 s sur `/`, `/prise-de-sang-a-domicile` et `/pour-les-infirmiers`. CLS de 0,148 sur `/` sans bridage.
- *Correctif* : endpoint dédié léger (ex. `/api/public/avatars?limit=4` qui renvoie 4 URL de vignettes) ou liste statique au build. Réserver la place des avatars (dimensions fixes) pour supprimer le CLS.

**6. JS et JSON servis sans compression.**
- *Preuve* : `curl -H "Accept-Encoding: gzip, br" https://cary.bio/_nuxt/D8EadyHY.js` renvoie `Content-Length: 464485`, sans `Content-Encoding` ; gzip donne 149 282 octets. Même constat pour `/api/public/nurses`. Le HTML, lui, est en gzip.
- *Impact* : environ 1 Mo de JS en trop par première visite (110 fichiers JS, 1,5 Mo transférés sur l'accueil). TBT de laboratoire de 480 à 1 210 ms.
- *Correctif* : config nginx du serveur (absente du dépôt) : `gzip_types text/css text/javascript application/javascript application/json application/xml image/svg+xml;` (et `brotli on` si disponible). Option : pré-compression Nitro `nitro: { compressPublicAssets: true }` dans `frontend/nuxt.config.ts`, avec `gzip_static on`.

**7. Fiches minces et quasi identiques : 91 % sans présentation, gabarit majoritaire.**
- *Preuve* : 398 fiches sur 436 avec `presentation: ""`. Fiche type = 410 mots, dont 5 FAQ identiques (`pages/infirmier/[slug].vue` l. 22-43). « Zone d'intervention France » sur 64 des 81 fiches analysées.
- *Impact* : risque de classement en « contenu de faible valeur » ou « explorée, actuellement non indexée » à grande échelle, ce qui dilue la qualité perçue du site (YMYL santé).
- *Correctif* : (a) règle d'indexation : `noindex, follow` tant qu'une fiche n'a ni présentation (≥ 50 mots), ni avis, ni ville valide, appliquée dans `usePublicProfile.ts` et reprise dans le sitemap ; (b) enrichir automatiquement : ville et arrondissement corrects, rayon, liste des soins, liens vers la page ville et les fiches voisines ; (c) inciter les infirmiers à remplir leur présentation (onboarding mobile et web) ; (d) remplacer « France » par la vraie ville, ou masquer la ligne (`components/public/PublicProfileLayout`, et `backend/api/public/nurses/index.php` qui prend la dernière partie de `address.label`, souvent « France »).

**8. Adresses postales utilisées comme « ville » : titles, URL de pages ville, descriptions.**
- *Preuve* : `/infirmier/aline-contassot-oneandlab` a pour title « Aline Contassot - Infirmier libéral à 48 Avenue fournacle 13013 Marseille | Cary ». Le crawl découvre des pages comme `/infirmier/ville/48-avenue-fournacle-13013-marseille` (H1 « Infirmier à domicile à 48-avenue-fournacle-13013-marseille »). `/api/public/directory-cities?kind=nurses` renvoie « 1 Rue martiny 13008 Marseille »… 44 fiches sont concernées.
- *Impact* : SEO (titles trop longs, pages ville parasites même si elles sont en `noindex`) et **vie privée** : il s'agit peut-être de l'adresse personnelle de l'infirmier, exposée dans l'URL, le title et le JSON-LD `homeLocation`. Point à valider avec le DPO.
- *Correctif* : backend : normaliser `city_plain` (ville seule, via code postal et géocodage) à l'enregistrement et par migration de correction ; `lib/DirectoryCities.php` doit exclure les valeurs qui contiennent un numéro de voie. Front : `usePublicProfile.locationLabel` ne doit jamais renvoyer `address.label`. Enfin, renvoyer en 301 les slugs-adresses vers la ville normalisée.

**9. Fiches en double (même professionnel, 2 URL).**
- *Preuve* : 15 paires (ex. `alexiane-giraud` et `profil-980bafb53348`, `laura-saada` et `laura-saada-oneandlab`), titles identiques, chacune avec un canonical vers elle-même.
- *Impact* : contenu dupliqué, signaux (avis, liens) dispersés, confusion pour le patient.
- *Correctif* : identifier les comptes en double côté admin. Fusionner ou désactiver `is_public_profile_enabled` sur le doublon, avec une 301 vers la fiche conservée. Le backend sait déjà renvoyer `redirect/new_slug` (`usePublicProfile.ts` l. 20).

**10. `og:image` inutilisable sur 91 pages : data URI ou chemin relatif.**
- *Preuve* : `/infirmier/joseph-zenou` a `og:image` = `data:image/jpeg;base64,/9j/…` ; `/infirmier/adeline-cheli` a `og:image` = `/images/logo-cary-header.png`.
- *Impact* : aperçus vides au partage (WhatsApp, Facebook, LinkedIn), alors que le partage de fiche est un canal d'acquisition naturel pour les infirmiers.
- *Correctif* : `pages/infirmier/[slug].vue` (l. 98-100), `pages/laboratoire/[slug].vue` et `pages/professionnel/[slug].vue` : URL absolue (`siteOrigin + chemin`), jamais de data URI (dépend du point 4). Ajouter `twitter:card`. Créer une vraie image OG 1200×630 au lieu de l'icône 512×512.

**11. H1 sans mot-clé sur les pages stratégiques.**
- *Preuve* : `/` « Les soins viennent à vous. », `/prise-de-sang-a-domicile` « La prise de sang vient chez vous », `/soins-infirmiers-a-domicile` « Les soins viennent à domicile », `/infirmiers` « Un infirmier. Près de chez vous. », `/laboratoires` « Un laboratoire. Près de chez vous. ».
- *Impact* : signal de pertinence affaibli sur les requêtes cœur ; H1 presque identiques entre `/` et `/soins-infirmiers-a-domicile`.
- *Correctif* : garder l'accroche en sous-titre et mettre le mot-clé dans le H1. Exemples : « Prise de sang à domicile : un préleveur vient chez vous », « Soins infirmiers à domicile, sur rendez-vous », « Annuaire des infirmiers à domicile ». Composants `components/landing/maquette/LandingMaquetteHero.vue` (prop `title-lines`) et `components/public/PublicDirectoryHero.vue` l. 10.

### P2 : moyens

**12. Cannibalisation sur « prise de sang à domicile » et « soins à domicile ».** `/laboratoires` a pour title « Prise de sang à domicile : annuaire des laboratoires partenaires Cary », en concurrence avec `/prise-de-sang-a-domicile`. `/pour-les-patients` et `/` partagent la même intention (« soins à domicile pour les patients »). *Correctif* : `seo/pages/laboratoires.ts` → « Laboratoires partenaires pour prélèvement à domicile : annuaire | Cary » ; `/` cible la marque et le couple « prise de sang et soins à domicile » ; `/pour-les-patients` cible le parcours (« comment réserver un soin à domicile, ordonnance, remboursement »). Ajouter des liens contextuels de `/` vers les deux pages service avec une ancre exacte.

**13. `/contact` en `noindex, nofollow`.** *Preuve* : `<meta name="robots" content="noindex, nofollow">` (`pages/contact.vue` l. 270), alors que la page reçoit 103 liens internes. *Impact* : pour un site santé (YMYL), une page contact indexable avec adresse (« 230 B avenue Corot, 13014 Marseille ») est un signal de confiance ; le `nofollow` coupe aussi les liens sortants. *Correctif* : retirer la balise robots, et ajouter OG et `ContactPage` / `Organization.address` en JSON-LD.

**14. FAQ identique sur 446 fiches**, balisée en FAQPage (voir 4.4). *Correctif* : garder 1 ou 2 questions spécifiques et générées (soins réellement proposés, zone, avis) ; retirer le JSON-LD FAQPage des fiches et le réserver aux landings et pages ville.

**15. JSON-LD des pages ville : `MedicalBusiness` « Cary Marseille » fictif.** *Preuve* : `{"@type":"MedicalBusiness","name":"Cary Marseille","areaServed":{"@type":"City","name":"Marseille"}}` (`useLandingSeo.ts` l. 92-100). Cette entité locale n'existe pas, sans adresse. *Correctif* : remplacer par `ItemList` des fiches affichées (`ListItem` → URL de fiche), ou `Service` (`serviceType` « Prise de sang à domicile », `provider` Organization, `areaServed` City).

**16. JSON-LD des fiches : `sameAs` vers la page ville du site, `MedicalBusiness` incomplet.** *Preuve* : `"sameAs":["https://cary.bio/infirmier/ville/marseille"]` sur Person et MedicalBusiness (`usePublicProfile.ts` l. 96 et 105). `sameAs` doit désigner la même entité sur un autre site (RPPS/annuaire santé, Google Business Profile). Aucun `address`, `telephone`, `image` ni `priceRange`. *Correctif* : supprimer ce `sameAs` ; garder `Person` + `MedicalBusiness` en ajoutant `address` (ville et code postal seulement), `image` (URL), `geo` si public, `medicalSpecialty`. Pour les fiches labo, ajouter `address` réel et `telephone`.

**17. Pages ville du sitemap orphelines** : `/infirmier/ville/aubagne` et `/infirmier/ville/martigues` ont 0 lien. *Correctif* : bloc « Villes desservies » dans le footer ou sur `/infirmiers`, `/laboratoires` et les pages service, alimenté par `listNurseCitySlugs()` / `listLabCitySlugs()` filtrés par `directory-cities` (même logique que le sitemap).

**18. Annuaires sous-maillés** : `/infirmiers` a 3 liens entrants, `/laboratoires` 2. Absents du menu et du footer. *Correctif* : lien « Trouver un infirmier » / « Trouver un laboratoire » dans le footer (`components/landing/maquette/*Footer*`) et dans le menu Patients.

**19. `https://www.cary.bio` répond 200** (canonical vers l'apex, donc limité). *Correctif* : `return 301 https://cary.bio$request_uri;` sur le vhost www (nginx).

**20. Environ 370 Ko de CSS inline dans chaque HTML** (6 balises `<style>`). *Impact* : 400 Ko minimum par fiche, CSS non mis en cache entre les pages. *Correctif* : vérifier `features.inlineStyles` et la config Nuxt UI/Tailwind (purge, `@source`) dans `frontend/nuxt.config.ts` ; viser moins de 50 Ko de CSS critique inline et le reste en fichier `immutable`.

**21. Pas de `Cache-Control` sur le HTML ni sur `/images/landing/**`.** *Correctif* : `routeRules` : `'/images/landing/**': { headers: { 'cache-control': 'public, max-age=2592000, immutable' } }` (renommer les fichiers à chaque changement) ; pour les pages publiques, `swr: 600` (ou `isr`) sur `/`, `/prise-de-sang-a-domicile`, `/infirmier/**`… si la personnalisation (session) le permet.

**22. LCP de laboratoire lent sur les landings (5,5 à 6,7 s, mobile bridé).** Causes identifiées : points 5, 6 et 20, plus 110 fichiers JS en `modulepreload`. *Correctif* : en plus des points 5 et 6, `<link rel="preload" as="image" fetchpriority="high">` sur le hero avec `srcset` mobile (le hero fait 1200×1600, ce qui est trop pour un écran de 393 px) ; auditer le bundle (le chunk `D8EadyHY.js` fait 454 Ko).

**23. Titles et descriptions trop longs.** Titles > 65 car. : `/pour-les-laboratoires` (79), `/pour-les-professionnels` (71), `/laboratoires` (69), `/laboratoire/laboratoire-labio` (92), fiches avec adresse (jusqu'à 90). Descriptions > 160 car. : `/pour-les-laboratoires` (185), `/laboratoire/ville/aix-en-provence` (179), `/pour-les-professionnels` (174), `/laboratoires` (173), `/pour-les-infirmiers` (170), `/infirmiers` (169), `/infirmier/ville/aubagne` (168). Descriptions de fiches tronquées à 140 caractères bruts de la biographie, avec emojis et retours à la ligne. *Correctif* : `seo/pages/*.ts`, `seo/cities/**` ; pour les fiches, nettoyer (supprimer les emojis et `\n`, couper au mot) dans `pages/infirmier/[slug].vue` l. 61-67 et dans les équivalents labo et pro.

**24. Contenu éditorial interne visible** : la section « Une direction produit sobre, médicale et durable » sur `/` (`seo/pages/home.ts` l. 69). *Correctif* : la réécrire pour le patient ou la retirer.

### P3 : faibles

**25. Pas de `<lastmod>` dans le sitemap** (`sitemap.xml.ts`).

**26. Twitter Cards absentes sur les fiches et les pages légales (95 pages) ; `og:locale` absent partout ; OG absent sur `/contact`.**

**27. Slugs peu lisibles** : 278 `profil-<hex>`, 73 `-oneandlab`, 7 avec tiret final. *Correctif* : regénérer en `prenom-nom-ville` avec 301 depuis l'ancien slug (mécanisme `redirect/new_slug` déjà présent).

**28. Casse incorrecte** : H1 « Infirmier à domicile à Aix-en-provence », « Plan-de-cuques », « Levallois-perret » (`cityLabel` dans `pages/infirmier/ville/[ville].vue` l. 87-91 met tout en minuscules sauf la 1re lettre). *Correctif* : utiliser le libellé `city` renvoyé par `directory-cities`.

**29. Images** : `alt=""` sur 3 à 5 images de contenu par landing ; vignettes de soins et photos sans `width`/`height`.

**30. Liens `/login?returnTo=<page>` uniques sur chaque page** : 103 URL bloquées par robots.txt, qui consomment du crawl. *Correctif* : lien `/login` sans paramètre dans le HTML (ajouter `returnTo` au clic) ou `rel="nofollow"`.

**31. `/forgot-password` indexable** (200, pas de `noindex`). *Correctif* : `noindex` (et sur `/reset-password`).

**32. Textes éditoriaux non utilisés** : `seo/cities/{nurses,labs}/paris.ts`, `seo/cities/labs/aubagne.ts` et `martigues.ts` (pages en 404 faute de professionnel). Ils sont prêts à servir dès qu'un professionnel est actif.

**33. HSTS sans `includeSubDomains; preload`.**

**34. `Organization` sans `sameAs` (App Store, réseaux) ; logo de 466 Ko.**

---

## 6. Quick wins (moins d'une journée chacun)

1. `htmlAttrs: { lang: 'fr' }` dans `nuxt.config.ts` (point 3).
2. nginx : `gzip_types` pour JS, CSS, JSON et XML, plus 301 www → apex (points 6, 19).
3. `usePublicProAvatars` : endpoint léger ou avatars statiques (point 5). Gain immédiat de 1,4 Mo par landing.
4. Sitemap : ajouter les 446 fiches (ou seulement les indexables) avec pagination de l'API (point 2).
5. Pagination annuaire en `<NuxtLink ?page=n>` + SSR de `?page` + canonical par page (point 1).
6. Retirer `noindex, nofollow` de `/contact` (point 13).
7. `og:image` absolue sur les fiches et image OG 1200×630 (point 10).
8. Liens footer vers `/infirmiers`, `/laboratoires` et les 6 pages ville (points 17, 18).
9. Supprimer `sameAs` vers la page ville et `MedicalBusiness` « Cary <ville> » (points 15, 16).
10. Corriger `cityLabel` (casse) et nettoyer les descriptions de fiches : emojis, `\n`, doubles espaces (points 23, 28).

Chantiers plus longs : photos en fichiers (point 4), normalisation des villes et adresses (point 8), dédoublonnage des fiches (point 9), règle d'indexation et enrichissement des fiches (point 7), poids CSS et JS (points 20, 22).

---

## 7. Limites de l'audit

- **PageSpeed Insights / CrUX : non obtenus** (HTTP 429, quota journalier épuisé, sans clé API). Les CWV présentés sont des **mesures de laboratoire Playwright** (1 passage par page, bridage approximatif). Elles ne remplacent pas les données terrain de la Search Console.
- **Aucune donnée Google Search Console, aucun volume de recherche, aucune position** : pas d'accès. Les « mots-clés probables » sont déduits des balises.
- Fiches `/professionnel/<slug>` : aucun endpoint de liste et aucun lien public, donc **aucune n'a été vérifiée**. Pages `/pharmacie/<uuid>` : non échantillonnées (`noindex` par conception).
- Fiches infirmiers : **81 analysées sur 436** (63 liées + 18 orphelines échantillonnées) et 10 labos sur 10. Les statistiques globales (présentation vide, ville « France », slugs, doublons) viennent de l'API complète. Les statistiques HTML viennent de l'échantillon.
- TTFB mesuré depuis un seul poste (RTT ≈ 130 ms) : ce n'est pas représentatif de tous les utilisateurs.
- Le crawl suit les `<a href>` du HTML SSR, sans exécuter le JS (comme le premier passage de Googlebot). Les liens créés uniquement côté client ne sont pas comptés.
- La configuration nginx n'est pas dans le dépôt : le diagnostic de compression est fait par observation des en-têtes.
- Mesures prises le 20/11/2026. Le sitemap venait d'être réparé ; l'état d'indexation Google actuel n'est pas connu.

---

## Annexe A : inventaire détaillé (124 URL analysées)

Colonnes : statut HTTP ; title (longueur) ; longueur de la meta description ; nombre de H1 ; canonical (`auto` = auto-référent) ; robots meta ; mots du texte visible (`body` sans script ni style, menu et footer inclus) ; liens internes uniques sortants ; types JSON-LD ; présence dans le sitemap ; poids HTML décompressé.

#### Pages statiques et variantes (14 URL)

| URL | HTTP | Title (longueur) | Meta desc. | H1 | Canonical | Robots meta | Mots (texte visible) | Liens internes uniques | JSON-LD (@type principaux) | Sitemap | HTML (Ko, décompressé) |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `/` | 200 | Prise de sang et soins infirmiers à domicile \| Cary (51) | 154 car. | 1 | auto | — | 3235 | 16 | FAQPage, Organization, WebPage, WebSite | oui | 523 |
| `/pour-les-infirmiers` | 200 | Infirmiers libéraux : recevez des demandes à domicile avec Cary (63) | 170 car. | 1 | auto | — | 5517 | 14 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 556 |
| `/pour-les-laboratoires` | 200 | Laboratoires partenaires Cary : prélèvements à domicile, préleveurs et tournées (79) | 185 car. | 1 | auto | — | 5228 | 15 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 551 |
| `/pour-les-professionnels` | 200 | Professionnels de santé : orientez vos patients vers le domicile \| Cary (71) | 174 car. | 1 | auto | — | 3523 | 15 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 537 |
| `/contact` | 200 | Contact — Cary (14) | 126 car. | 1 | auto | noindex, nofollow | 188 | 14 |  | non | 405 |
| `/prise-de-sang-a-domicile` | 200 | Prise de sang à domicile : réserver un prélèvement \| Cary (57) | 143 car. | 1 | auto | — | 2110 | 15 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 424 |
| `/soins-infirmiers-a-domicile` | 200 | Soins infirmiers à domicile : réserver une visite \| Cary (56) | 157 car. | 1 | auto | — | 1976 | 15 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 424 |
| `/infirmiers` | 200 | Infirmier à domicile en France : soins et prises de sang avec Cary (66) | 169 car. | 1 | auto | — | 2407 | 38 | BreadcrumbList, Organization, WebPage, WebSite | oui | 3404 |
| `/pour-les-patients` | 200 | Soins à domicile pour les patients \| Cary (41) | 156 car. | 1 | auto | — | 3236 | 16 | BreadcrumbList, FAQPage, Organization, WebPage, WebSite | oui | 523 |
| `/politique-confidentialite` | 200 | Politique de confidentialité — Cary (35) | 84 car. | 1 | auto | — | 934 | 14 |  | oui | 392 |
| `/cgv` | 200 | Conditions générales de vente — Cary (36) | 107 car. | 1 | auto | — | 999 | 14 |  | oui | 392 |
| `/mentions-legales` | 200 | Mentions légales — Cary (23) | 84 car. | 1 | auto | — | 816 | 14 |  | oui | 392 |
| `/laboratoires` | 200 | Prise de sang à domicile : annuaire des laboratoires partenaires Cary (69) | 173 car. | 1 | auto | — | 2056 | 24 | BreadcrumbList, Organization, WebPage, WebSite | oui | 1059 |
| `/infirmiers?page=2` | 200 | Infirmier à domicile en France : soins et prises de sang avec Cary (66) | 169 car. | 1 | auto | — | 2407 | 38 | BreadcrumbList, Organization, WebPage, WebSite | non | 3404 |

#### Pages ville (19 URL)

| URL | HTTP | Title (longueur) | Meta desc. | H1 | Canonical | Robots meta | Mots (texte visible) | Liens internes uniques | JSON-LD (@type principaux) | Sitemap | HTML (Ko, décompressé) |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `/infirmier/ville/plan-de-cuques` | 200 | Infirmier libéral à domicile à Plan-de-cuques \| Cary (52) | 148 car. | 1 | auto | noindex, follow | 144 | 18 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 402 |
| `/infirmier/ville/marseille` | 200 | Infirmier à domicile à Marseille \| Cary (39) | 152 car. | 1 | auto | — | 2309 | 38 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 3188 |
| `/infirmier/ville/marignane` | 200 | Infirmier libéral à domicile à Marignane \| Cary (47) | 143 car. | 1 | auto | noindex, follow | 145 | 18 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 401 |
| `/infirmier/ville/48-avenue-fournacle-13013-marseille` | 200 | Infirmier libéral à domicile à 48-avenue-fournacle-13013-marseille \| Cary (73) | 169 car. | 1 | auto | noindex, follow | 123 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/infirmier/ville/aix-en-provence` | 200 | Infirmier à domicile à Aix-en-Provence \| Cary (45) | 158 car. | 1 | auto | — | 2169 | 38 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 1130 |
| `/infirmier/ville/55-avenue-de-la-rose-13013-marseille` | 200 | Infirmier libéral à domicile à 55-avenue-de-la-rose-13013-marseille \| Cary (74) | 170 car. | 1 | auto | noindex, follow | 143 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 612 |
| `/infirmier/ville/9-traverse-des-rosiers-13014-marseille` | 200 | Infirmier libéral à domicile à 9-traverse-des-rosiers-13014-marseille \| Cary (76) | 172 car. | 1 | auto | noindex, follow | 124 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/infirmier/ville/22-rue-nationale-908-13124-peypin` | 200 | Infirmier libéral à domicile à 22-rue-nationale-908-13124-peypin \| Cary (71) | 167 car. | 1 | auto | noindex, follow | 124 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/infirmier/ville/5-boulevard-rouvier-13010-marseille` | 200 | Infirmier libéral à domicile à 5-boulevard-rouvier-13010-marseille \| Cary (73) | 169 car. | 1 | auto | noindex, follow | 123 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/infirmier/ville/allee-plein-sud-13380-plan-de-cuques` | 200 | Infirmier libéral à domicile à Allee-plein-sud-13380-plan-de-cuques \| Cary (74) | 170 car. | 1 | auto | noindex, follow | 124 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/infirmier/ville/60-avenue-jean-jaures-13530-trets` | 200 | Infirmier libéral à domicile à 60-avenue-jean-jaures-13530-trets \| Cary (71) | 167 car. | 1 | auto | noindex, follow | 124 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/laboratoire/ville/marseille` | 200 | Prise de sang à domicile à Marseille : laboratoires partenaires Cary (68) | 160 car. | 1 | auto | — | 2628 | 18 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 652 |
| `/laboratoire/ville/toulon` | 200 | Laboratoire de prélèvements à domicile à Toulon \| Cary (54) | 131 car. | 1 | auto | noindex, follow | 112 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/laboratoire/ville/avenue-paul-sirvent-13380-plan-de-cuques` | 200 | Laboratoire de prélèvements à domicile à Avenue-paul-sirvent-13380-plan-de-cuques \| Cary (88) | 165 car. | 1 | auto | noindex, follow | 117 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 637 |
| `/laboratoire/ville/plan-de-cuques` | 200 | Laboratoire de prélèvements à domicile à Plan-de-cuques \| Cary (62) | 139 car. | 1 | auto | noindex, follow | 118 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 395 |
| `/laboratoire/ville/levallois-perret` | 200 | Laboratoire de prélèvements à domicile à Levallois-perret \| Cary (64) | 141 car. | 1 | auto | noindex, follow | 113 | 15 | BreadcrumbList, MedicalBusiness, Organization, WebPage, WebSite | non | 552 |
| `/laboratoire/ville/aix-en-provence` | 200 | Prise de sang à domicile à Aix-en-Provence avec Cary (52) | 179 car. | 1 | auto | — | 2207 | 15 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 414 |
| `/infirmier/ville/aubagne` | 200 | Infirmier à domicile à Aubagne : soins et prises de sang \| Cary (63) | 168 car. | 1 | auto | — | 2283 | 21 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 428 |
| `/infirmier/ville/martigues` | 200 | Infirmier à domicile à Martigues : soins et prises de sang \| Cary (65) | 154 car. | 1 | auto | — | 1939 | 23 | BreadcrumbList, FAQPage, MedicalBusiness, Organization, WebPage, WebSite | oui | 1474 |

#### Fiches laboratoire (10 URL)

| URL | HTTP | Title (longueur) | Meta desc. | H1 | Canonical | Robots meta | Mots (texte visible) | Liens internes uniques | JSON-LD (@type principaux) | Sitemap | HTML (Ko, décompressé) |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `/laboratoire/biogroup` | 200 | Biogroup - Prélèvement à domicile - Marseille \| Cary (52) | 136 car. | 1 | auto | — | 636 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 946 |
| `/laboratoire/cerbaliance-bouchard` | 200 | Cerbaliance Bouchard - Prélèvement à domicile \| Cary (52) | 76 car. | 1 | auto | — | 383 | 15 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 406 |
| `/laboratoire/cerballiance` | 200 | Cerballiance - Prélèvement à domicile - Toulon \| Cary (53) | 77 car. | 1 | auto | — | 403 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 408 |
| `/laboratoire/laboratoire-inovie` | 200 | LABORATOIRE INOVIE - Prélèvement à domicile - Marseille \| Cary (62) | 86 car. | 1 | auto | — | 412 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 576 |
| `/laboratoire/laboratoire-labio` | 200 | Laboratoire LABIO - Prélèvement à domicile - Avenue Paul Sirvent 13380 Plan-de-Cuques \| Cary (92) | 116 car. | 1 | auto | — | 413 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 1080 |
| `/laboratoire/laboratory-rotonde-labio` | 200 | LABORATORY ROTONDE - LABIO - Prélèvement à domicile - Plan-de-Cuques \| Cary (75) | 99 car. | 1 | auto | — | 394 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 408 |
| `/laboratoire/ouilab` | 200 | Ouilab - Prélèvement à domicile - Levallois-Perret \| Cary (57) | 81 car. | 1 | auto | — | 410 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 639 |
| `/laboratoire/profil-2f7b4299b794` | 200 | INOVIE Labosud Provence Aix Mirabeau - Prélèvement à domicile - Aix-en-Provence \| Cary (86) | 110 car. | 1 | auto | — | 406 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 408 |
| `/laboratoire/profil-855dd922dc8a` | 200 | INOVIE LABOSUD PROVENCE - Prélèvement à domicile - Marseille \| Cary (67) | 91 car. | 1 | auto | — | 408 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 410 |
| `/laboratoire/profil-dca50b266596` | 200 | Catherine Carboni - Prélèvement à domicile - Marseille \| Cary (61) | 85 car. | 1 | auto | — | 402 | 16 | BreadcrumbList, FAQPage, MedicalOrganization/MedicalBusiness, WebPage | non | 408 |

#### Fiches infirmier (63 liées + 18 orphelines échantillonnées) (81 URL)

| URL | HTTP | Title (longueur) | Meta desc. | H1 | Canonical | Robots meta | Mots (texte visible) | Liens internes uniques | JSON-LD (@type principaux) | Sitemap | HTML (Ko, décompressé) |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `/infirmier/abramovich-deborah-oneandlab` | 200 | Deborah Abramovich - Infirmier libéral à Plan-de-Cuques \| Cary (62) | 116 car. | 1 | auto | — | 425 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 413 |
| `/infirmier/adeline-cheli` | 200 | Adeline Cheli - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/adeline-cheli-` | 200 | Adeline  Cheli  - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 426 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 2090 |
| `/infirmier/akarim-smail` | 200 | A.Karim Smail - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 327 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 403 |
| `/infirmier/alexandra-dos-santos-costa` | 200 | Alexandra Dos Santos costa - Infirmier libéral à Marignane \| Cary (65) | 119 car. | 1 | auto | — | 423 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 412 |
| `/infirmier/alexiane-giraud` | 200 | Alexiane Giraud - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/aline-contassot-oneandlab` | 200 | Aline Contassot - Infirmier libéral à 48 Avenue fournacle 13013 Marseille \| Cary (80) | 134 car. | 1 | auto | — | 421 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/amandine-bruneau-oneandlab` | 200 | Amandine Bruneau - Infirmier libéral à Aix-en-Provence \| Cary (61) | 115 car. | 1 | auto | — | 396 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/amar-chloe-` | 200 | Chloe Amar - Infirmier libéral à 55 Avenue de la rose 13013 Marseille \| Cary (76) | 140 car. | 1 | auto | — | 744 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 845 |
| `/infirmier/amrouche-sofia-oneandlab` | 200 | Sofia Amrouche  - Infirmier libéral à Aix-en-Provence \| Cary (60) | 114 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/anais-de-loriol-oneandlab` | 200 | Anais De Loriol - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 404 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/anissa-aiouni` | 200 | Anissa Aiouni - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 415 |
| `/infirmier/aussillou-sailly-caroline-oneandlab` | 200 | Sailly caroline Aussillou - Infirmier libéral à Aix-en-Provence \| Cary (70) | 124 car. | 1 | auto | — | 415 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/bagdadi-nour-el-houda-oneandlab` | 200 | NOUR-EL-HOUDA Bagdadi  - Infirmier libéral à 9 Traverse des rosiers 13014 Marseille \| Cary (90) | 144 car. | 1 | auto | — | 423 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/bailbe-arno-oneandlab` | 200 | Arno Bailbe - Infirmier libéral à Marseille \| Cary (50) | 104 car. | 1 | auto | — | 393 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 409 |
| `/infirmier/beatrice-morillas` | 200 | Beatrice Morillas - Infirmier libéral à Marseille \| Cary (56) | 110 car. | 1 | auto | — | 408 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 2028 |
| `/infirmier/beauchet-damien-oneandlab` | 200 | Damien Beauchet - Infirmier libéral à 22 Rue Nationale 908 13124 Peypin \| Cary (78) | 133 car. | 1 | auto | — | 423 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/ben-abdallah-sarah-oneandlab` | 200 | BEN ABDALLAH SARAH - Infirmier libéral à Marseille \| Cary (57) | 111 car. | 1 | auto | — | 408 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/benamo-jonathan-oneandlab` | 200 | Benamo Jonathan - Infirmier libéral à 5 Boulevard rouvier 13010 Marseille \| Cary (80) | 134 car. | 1 | auto | — | 421 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/benfetima-nourine-oneandlab` | 200 | Nourine Benfetima - Infirmier libéral à Marseille \| Cary (56) | 110 car. | 1 | auto | — | 402 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/benjamin-marciano` | 200 | Benjamin Marciano - Infirmier libéral à Marseille \| Cary (56) | 140 car. | 1 | auto | — | 440 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 1136 |
| `/infirmier/berenice-brousse` | 200 | Bérénice Brousse - Infirmier libéral à Marseille \| Cary (55) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/beretti-cordaro-virginie-oneandlab` | 200 | virginie Beretti cordaro - Infirmier libéral à Allée Plein Sud 13380 Plan-de-Cuques \| Cary (90) | 144 car. | 1 | auto | — | 400 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/bertrand-jeanne-oneandlab` | 200 | Jeanne Bertrand - Infirmier libéral à 60 Avenue Jean Jaurès 13530 Trets \| Cary (78) | 132 car. | 1 | auto | — | 423 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/kaprielian-isabelle-oneandlab` | 200 | Kaprielian Isabelle - Infirmier libéral à Plan-de-Cuques \| Cary (63) | 117 car. | 1 | auto | — | 414 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/profil-377f4603587f` | 200 | Jeremy Calise - Infirmier libéral à Plan-de-Cuques \| Cary (57) | 111 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-6d05c3af0e68` | 200 | Laurent faucher - Infirmier libéral à Plan-de-Cuques \| Cary (59) | 113 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/botrel-marie-oneandlab` | 200 | Marie Botrel - Infirmier libéral à Marseille \| Cary (51) | 105 car. | 1 | auto | — | 404 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/camelia-boukada` | 200 | Camelia Boukada - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/carine-crimon` | 200 | Carine Crimon - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 395 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 415 |
| `/infirmier/carole-attali` | 200 | Carole Attali - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 402 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/cecile-daniel` | 200 | Cécile Daniel - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/cecile-schonrock` | 200 | Cécile Schonrock - Infirmier libéral à Marseille \| Cary (55) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/celia-balzano` | 200 | Celia Balzano - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/celine-andreini-oneandlab` | 200 | Celine  Andreini - Infirmier libéral à Marseille \| Cary (55) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/celine-miniggio` | 200 | céline CASTELLAN MINIGGIO - Infirmier libéral à Marseille \| Cary (64) | 140 car. | 1 | auto | — | 491 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 414 |
| `/infirmier/charlene-caponi` | 200 | Charlene Caponi - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 396 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/cherif-maimouna-` | 200 | MAÏMOUNA CHERIF - Infirmier libéral à Marseille \| Cary (54) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/clement-lageard` | 200 | Clement Lageard - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 402 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/cathy-billebault` | 200 | Cathy Billebault - Infirmier libéral à Marignane \| Cary (55) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-d981a141f618` | 200 | Priscillia Fina - Infirmier libéral à Marignane \| Cary (54) | 108 car. | 1 | auto | — | 396 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/yachou-fatima-oneandlab` | 200 | Fatima Yachou - Infirmier libéral à Marignane \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/christelle-martin` | 200 | Christelle Martin - Infirmier libéral à Aix-en-Provence \| Cary (62) | 116 car. | 1 | auto | — | 387 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 409 |
| `/infirmier/donia-ben-amor-oneandlab` | 200 | Donia  Ben amor  - Infirmier libéral à Aix-en-Provence \| Cary (61) | 115 car. | 1 | auto | — | 404 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/hamani-nabil-oneandlab` | 200 | nabil Hamani - Infirmier libéral à Aix-en-Provence \| Cary (57) | 111 car. | 1 | auto | — | 419 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 412 |
| `/infirmier/houda-rezaikia` | 200 | Houda Rezaikia - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 417 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 411 |
| `/infirmier/meguedad-faiza-oneandlab` | 200 | Faiza MEGUEDAD - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/precylia-malgoire` | 200 | Precylia Malgoire - Infirmier libéral à Aix-en-Provence \| Cary (62) | 116 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-04e6784165d4` | 200 | Joris Baiocchi - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 396 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-0db83b0cd056` | 200 | Virgile Gaquiere - Infirmier libéral à Aix-en-Provence \| Cary (61) | 115 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-1bd6583c73b3` | 200 | Auriane CASTEL - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-1e05c41032dd` | 200 | Manon MARION - Infirmier libéral à Aix-en-Provence \| Cary (57) | 111 car. | 1 | auto | — | 414 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-26dcacb85f96` | 200 | Anne-Claire Guérin - Infirmier libéral à Aix-en-Provence \| Cary (63) | 117 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-2a5473e33e43` | 200 | Samantha Brier - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-2e689ff5f27e` | 200 | Emilie Brémond - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-328253a5bc47` | 200 | Celine Rémy - Infirmier libéral à Aix-en-Provence \| Cary (56) | 110 car. | 1 | auto | — | 424 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 412 |
| `/infirmier/profil-37e24fd8aba7` | 200 | Catherine Philip - Infirmier libéral à Aix-en-Provence \| Cary (61) | 115 car. | 1 | auto | — | 425 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 752 |
| `/infirmier/profil-440ff780a785` | 200 | El-kebira El mani - Infirmier libéral à Aix-en-Provence \| Cary (62) | 116 car. | 1 | auto | — | 415 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-4528ce96e568` | 200 | Celine CESAIRE-GEDEON - Infirmier libéral à Aix-en-Provence \| Cary (66) | 120 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-457b7e819253` | 200 | Lucile Pierini - Infirmier libéral à Aix-en-Provence \| Cary (59) | 113 car. | 1 | auto | — | 402 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 1041 |
| `/infirmier/profil-4fe45f6bd03e` | 200 | Mélanie Collier - Infirmier libéral à Aix-en-Provence \| Cary (60) | 114 car. | 1 | auto | — | 344 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 403 |
| `/infirmier/profil-5a9df1f98e41` | 200 | Nathalie Romain - Infirmier libéral à Aix-en-Provence \| Cary (60) | 114 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-6da77990c3bf` | 200 | Aurelie GUILLOUMY - Infirmier libéral à Aix-en-Provence \| Cary (62) | 116 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/chanonat-jade-` | 200 | Chanonat jade - Infirmier libéral à 52 Rue capitaine galinat 13005 Marseille \| Cary (83) | 29 car. | 1 | auto | — | 438 | 15 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 2102 |
| `/infirmier/cohen-deborah-oneandlab` | 200 | Deborah Cohen  - Infirmier libéral à 126 Rue du commandant rolland 13008 Marseille \| Cary (89) | 62 car. | 1 | auto | — | 444 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 413 |
| `/infirmier/douglas-abisror` | 200 | Douglas ABISROR - Infirmier libéral à Marseille \| Cary (54) | 140 car. | 1 | auto | — | 537 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 414 |
| `/infirmier/ilana-bleitrach` | 200 | Ilana Bleitrach - Infirmier libéral à Marseille \| Cary (54) | 140 car. | 1 | auto | — | 449 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 2013 |
| `/infirmier/gregory-intilla` | 200 | Gregory Intilla - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 410 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 414 |
| `/infirmier/hind-adjmi` | 200 | Hind Adjmi - Infirmier libéral à Martigues \| Cary (49) | 103 car. | 1 | auto | — | 418 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 416 |
| `/infirmier/joseph-zenou` | 200 | Joseph Zenou - Infirmier libéral à Marseille \| Cary (51) | 140 car. | 1 | auto | — | 636 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 705 |
| `/infirmier/laissus-pascale-oneandlab` | 200 | Pascale Laissus - Infirmier libéral à Marseille \| Cary (54) | 27 car. | 1 | auto | — | 423 | 16 | AggregateRating, BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 417 |
| `/infirmier/profil-ea370fb9550c` | 200 | Zohra Benhamou - Infirmier libéral à Thiais \| Cary (50) | 104 car. | 1 | auto | — | 414 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/laura-saada` | 200 | Laura Saada - Infirmier libéral à Marseille \| Cary (50) | 140 car. | 1 | auto | — | 540 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 414 |
| `/infirmier/denis-abitbol` | 200 | Denis Abitbol - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 425 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 750 |
| `/infirmier/profil-2bdfd69829ec` | 200 | Lugdivine SITBON - Infirmier libéral à Marseille \| Cary (55) | 109 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-210520b6815d` | 200 | Edwige Maurin - Infirmier libéral à Marseille \| Cary (52) | 106 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-15875f9fc056` | 200 | Mama Salimi - Infirmier libéral à Marseille \| Cary (50) | 104 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/marie-michelin` | 200 | Marie Michelin - Infirmier libéral à Marseille \| Cary (53) | 107 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/julia-berthelin-oneandlab` | 200 | Julia Berthelin - Infirmier libéral à Marseille \| Cary (54) | 108 car. | 1 | auto | — | 413 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |
| `/infirmier/profil-f8791c140864` | 200 | Pierrick Borde - Infirmier libéral \| Cary (41) | 83 car. | 1 | auto | — | 404 | 15 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 409 |
| `/infirmier/profil-be3fd0adc2bc` | 200 | Sonia Ghali - Infirmier libéral à Aix-en-Provence \| Cary (56) | 110 car. | 1 | auto | — | 397 | 16 | BreadcrumbList, FAQPage, MedicalBusiness, Person, WebPage | non | 410 |