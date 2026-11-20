# Cary (cary.bio) — Étude SEO / AEO / GEO : mots-clés, concurrents, réponses IA, liens

Date de collecte : 20 novembre 2026. Périmètre : France, langue française.

---

## 0. Méthode, sources et limites (à lire avant tout)

| Élément | Source utilisée | Statut |
|---|---|---|
| Requêtes réelles | Autocomplétion Google `suggestqueries.google.com` (client=firefox, hl=fr, gl=fr), **110 requêtes de départ** (3 lots) | Fait vérifié (réponses brutes de l'API au 20/11/2026) |
| Résultats de recherche (SERP) | **DuckDuckGo HTML, région fr-fr** (index majoritairement Bing), 20 requêtes, 10 premiers résultats | Fait vérifié **pour DuckDuckGo uniquement**. Ce n'est pas un classement Google : les positions Google peuvent être différentes. |
| SERP complémentaires | Outil de recherche web de l'agent (index US) | Signal secondaire. Peu fiable pour la France (beaucoup de PDF de labos, de Belgique et du Luxembourg) |
| « Autres questions posées » (PAA) Google | Page Google non exploitable sans navigateur (page JS / anti-robot) | **Non disponible.** Remplacé par les questions de l'autocomplétion et les FAQ des concurrents. |
| Volumes, KD, CPC, trafic, positions Google | Aucun outil payant (Semrush, Ahrefs, GSC…) | **Non disponible** partout dans ce rapport. Aucun chiffre n'est estimé. |
| Visibilité dans ChatGPT / Perplexity / Gemini / AI Overviews | Non testée (pas d'accès à ces interfaces dans cette session) | **Non testée.** |
| Backlinks | Recherches de mentions (DuckDuckGo, recherche web) | Liste partielle de ce qui est observable. Pas de profil de liens complet. |
| Pages concurrentes | Téléchargement HTML (curl) : title, meta, H1/H2, JSON-LD, sitemap | Fait vérifié. Doctolib, Pages Jaunes et Le Figaro Annuaire bloquent les robots (404 ou 403 avec un navigateur simulé) : leurs pages n'ont été vues que via leurs titres dans les SERP. |

Légende utilisée plus bas : **[F]** fait vérifié (URL), **[O]** chiffre annoncé par un tiers (outil, site, page nommés), **[H]** hypothèse ou recommandation.

---

## 1. État actuel de cary.bio (ce qui existe déjà)

Source : https://cary.bio/sitemap.xml (18 URL) et téléchargement des pages le 20/11/2026. [F]

| URL | Title | H1 | Données structurées (JSON-LD) |
|---|---|---|---|
| `/` | Prise de sang et soins infirmiers à domicile \| Cary | « Les soins viennent à vous. » | Organization, WebSite, WebPage, FAQPage |
| `/prise-de-sang-a-domicile` | Prise de sang à domicile : réserver un prélèvement \| Cary | « La prise de sang vient chez vous » | + BreadcrumbList, FAQPage |
| `/soins-infirmiers-a-domicile` | Soins infirmiers à domicile : réserver une visite \| Cary | « Les soins viennent à domicile » | + BreadcrumbList, FAQPage |
| `/infirmiers` (annuaire) | Infirmier à domicile en France : soins et prises de sang avec Cary | « Un infirmier. Près de chez vous. » | BreadcrumbList |
| `/laboratoires` (annuaire) | Prise de sang à domicile : annuaire des laboratoires partenaires Cary | « Un laboratoire. Près de chez vous. » | BreadcrumbList |
| `/infirmier/ville/{marseille, aix-en-provence, aubagne, martigues}` | Infirmier à domicile à {Ville} \| Cary | « Infirmier à domicile à {Ville} » | City, Place, MedicalBusiness, FAQPage |
| `/laboratoire/ville/{marseille, aix-en-provence}` | Prise de sang à domicile à {Ville}… | « Prise de sang à domicile à {Ville} » | idem |
| `/pour-les-patients`, `/pour-les-infirmiers`, `/pour-les-laboratoires`, `/pour-les-professionnels` | pages par public | — | FAQPage |
| `/infirmier/{slug}`, `/laboratoire/{slug}` (fiches) | ex. « Benjamin Marciano - Infirmier libéral à Marseille \| Cary » | nom | Person, MedicalBusiness, FAQPage — **absentes du sitemap** |

Ce qu'on constate [F] :
- Les pages piliers sont longues (2 000 à 5 500 mots environ), avec un title et un H1 propres, un canonical et des FAQ en JSON-LD. Le socle technique est bon.
- **Paris n'a aucune page** : `/infirmier/ville/paris` et `/laboratoire/ville/paris` renvoient un 404 « Aucun professionnel pour cette ville ». Le seul « Paris » visible sur le site est le texte d'exemple du champ de recherche des annuaires.
- Pas de page laboratoire pour Aubagne ni Martigues (404).
- Pas de blog, de guides, de page « À propos », de presse, d'avis ni de tarifs patient (`/blog`, `/guides`, `/a-propos`, `/presse`, `/avis`, `/tarifs`, `/faq` renvoient tous un 404).
- Le JSON-LD `Organization` n'a **pas de `sameAs`** (ni App Store, ni LinkedIn) et pas d'`AggregateRating`.
- **Avis incohérents** : le site affiche « 4,8/5 sur 51 avis » (accueil, `/pour-les-patients`…), alors que le brief parle de 40 avis. Il faut aligner ce chiffre partout : c'est une donnée que les moteurs et les IA peuvent citer.
- Des URL de compte apparaissent dans l'index DuckDuckGo/Bing : `https://cary.bio/login` et `https://cary.bio/nurse/register` (elles sont en `Disallow` dans le robots.txt, ce qui bloque l'exploration mais pas l'indexation de l'URL). [H] Ajouter `noindex` sur ces pages et lever le `Disallow` pour que la balise soit lue, ou accepter ce bruit.
- Certains slugs de fiches portent le suffixe technique `-oneandlab` ou un identifiant (`/laboratoire/profil-2f7b4299b794`). Ce n'est pas bloquant, mais c'est peu lisible.
- La casse du H1 est incorrecte sur « Aix-en-provence » (le P devrait être en majuscule).
- Les redirections des anciennes routes sont propres : `/infirmiers/marseille` et `/infirmiers/ville/marseille` font un 301 vers `/infirmier/ville/marseille`.

---

## 2. Mots-clés

### 2.1 Requêtes réelles récoltées (autocomplétion Google, extrait)

Source : `https://suggestqueries.google.com/complete/search?client=firefox&hl=fr&gl=fr&q=…`, le 20/11/2026. [F] Les suggestions montrent qu'une requête existe. **Elles ne donnent aucun volume.**

**Patient, transactionnel**
- prise de sang à domicile → *autour de moi, doctolib, prix, gratuit, laboratoire, paris, paris 13, argenteuil, montreuil, comment faire, synlab, marseille, colombes, aix en provence, aulnay sous bois*
- prise de sang à domicile paris → *paris 11, 12, 13, 14, 15, 16, 18, 19, 20*
- prise de sang à domicile prix → *prise de sang infirmière à domicile prix ; … sans ordonnance prix ; prise de sang a la maison prix*
- prise de sang à domicile ordonnance → *sans ordonnance ; sans ordonnance prix ; faut il une ordonnance*
- prise de sang à domicile combien → *combien ça coûte ; combien coûte une prise de sang à domicile par une infirmière ; combien gagne une infirmière pour une prise de sang à domicile*
- prise de sang a domicile dimanche ; prise de sang a domicile urgence ; prise de sang à jeun à domicile ; prise de sang à domicile remboursement
- prise de sang enfant à domicile ; prise de sang bébé à domicile ; prise de sang grossesse a domicile ; prise de sang a domicile personne agee
- infirmière à domicile prise de sang → *tarif infirmière à domicile prise de sang ; infirmière libérale à domicile prise de sang ; infirmière à domicile pour faire une prise de sang ; tarif infirmière à domicile avec ordonnance prise de sang*
- laboratoire prise de sang à domicile → *laboratoire biron… ; laboratoire prise de sang a domicile paris ; urgence analyse prise de sang a domicile* ; biogroup prélèvement à domicile
- prélèvement à domicile → *infirmier ; prélèvement sanguin à domicile ; laboratoire prélèvement à domicile ; infirmière prélèvement à domicile* ; bilan sanguin à domicile ; test sanguin à domicile
- infirmier à domicile → *autour de moi ; paris ; paris 12, 15, 17, 18 ; mérignac ; asnières ; aubervilliers*
- infirmier/infirmière à domicile marseille → *13001, 13003, 13004, 13008, 13009, 13010, 13011, 13012, 13013, 13014, 13015*
- infirmier à domicile aix en provence → *infirmière à domicile jas de bouffan aix en provence* ; infirmière à domicile aubagne ; infirmière à domicile martigues
- infirmier libéral aix en provence → *cabinet infirmier aix en provence ; … avis ; remplacement… ; cabinet infirmier beauregard / tivoli…*
- infirmier aubagne → *infirmière aubagne 13 collines (avis) ; cabinet infirmier aubagne ; infirmier liberal aubagne* ; infirmier martigues → *jonquière, ferrière, croix sainte, chateauneuf les martigues*
- infirmier à domicile prix → *soin infirmier à domicile prix ; toilette infirmière à domicile prix ; infirmier a domicile prix sans mutuelle* ; infirmière à domicile remboursement ; soins à domicile remboursement
- infirmière à domicile urgence ; urgence infirmier à domicile 7 7 ; infirmière à domicile dimanche ; infirmière à domicile le soir ; infirmier de garde (marseille, paris…)
- soins infirmiers à domicile → *prescription, tarifs, autour de moi, ordonnance, toilette, prise en charge, personnes âgées*
- pansement à domicile → *pansement vac / pico / picc line / midline / tpn à domicile ; changement de pansement à domicile prix* ; injection à domicile → *prix ; vaccination à domicile (personnes âgées, pharmacien) ; piqûre à domicile*
- laboratoire marseille prise de sang → *13001, 13004, 13005, 13006, 13008, 13009, 13014 ; ouvert dimanche ; ouvert actuellement* ; prise de sang aubagne ; prise de sang martigues
- doctolib infirmière domicile ; doctolib infirmier marseille ; medadom ordonnance prise de sang ; libheros (avis, pro…)

**Patient, informationnel (questions)**
- prise de sang à jeun → *et café ; peut on boire de l'eau ; 10h ou 12h ; combien de temps ; tabac ; ou pas*
- prise de sang sans ordonnance → *tarif ; possible ; tarif cerballiance ; tarif biogroup ; laboratoire ; remboursement ; fer ; eurofins*
- prise de sang prix → *sans ordonnance ; sans mutuelle ; sans carte vitale ; avec ordonnance ; laboratoire ; grossesse*
- résultats prise de sang → *combien de temps ; en ligne ; synlab ; biogroup ; inovie ; biopath* ; combien de temps pour avoir les résultats d'une prise de sang
- comment avoir / comment faire / comment obtenir une prise de sang à domicile ; qui peut faire une prise de sang à domicile ; peut on faire une prise de sang à domicile (sans ordonnance) ; une infirmière peut elle faire une prise de sang à domicile ; faut il une ordonnance pour une prise de sang à domicile ; faut il une ordonnance pour une infirmière a domicile
- combien coûte une infirmière à domicile → *pour une prise de sang ; le déplacement d'une infirmière à domicile ; le passage d'une infirmière ; un soin infirmier à domicile*
- comment trouver une infirmière à domicile ; trouver une infirmière à domicile paris

**Professionnels**
- logiciel infirmier libéral → *comparatif ; facturation ; logiciel cabinet infirmier ; comptabilité (gratuit, remplaçante)* ; application infirmier/infirmière libérale ; plateforme infirmier libéral
- remplacement infirmier libéral → *+ départements et villes* (Lyon, Morbihan, Vannes…) ; remplacement infirmier liberal aix en provence
- infirmier libéral → *salaire, salaire net, autour de moi, remplacement, formation, emploi* ; combien gagne un infirmier libéral (*par mois, par acte, pour une prise de sang*) ; comment s'installer infirmière libérale
- cotation prise de sang à domicile → *tarif prise de sang a domicile idel ; cotation idel prise de sang a domicile* ; cotation infirmier test pcr à domicile
- **Aucune suggestion** pour : « trouver patients infirmier libéral », « infirmier libéral nouveaux patients », « abonnement infirmier libéral », « tournée infirmier application », « préleveur à domicile laboratoire », « devenir préleveur à domicile », « prélèvement à domicile synlab/cerballiance », « sage femme prise de sang à domicile », « prise de sang à domicile samedi », « aubagne », « martigues ». [F] La demande y est donc trop faible pour que Google la suggère. Cela ne prouve pas qu'elle est nulle.

**Marque**
- « cary prise de sang » renvoie seulement « carie prise de sang ». « cary.bio » renvoie surtout des homonymes (Cary Grant, spectrophotomètres Cary 100 bio). **La marque n'a pas encore de demande propre visible dans l'autocomplétion.** [F]

### 2.2 Liste A — plus fort potentiel commercial

Justification qualitative : intention de réservation immédiate, zone où Cary a déjà de l'offre, existence confirmée par l'autocomplétion. Volumes et CPC : **non disponibles**.

| # | Mot-clé principal | Variantes confirmées | Page cary.bio actuelle | Pourquoi |
|---|---|---|---|---|
| A1 | prise de sang à domicile marseille | + arrondissements (via « laboratoire prise de sang marseille 130xx ») | `/laboratoire/ville/marseille` | Intention de réservation pure, sur le cœur de zone |
| A2 | infirmier / infirmière à domicile marseille | 13001 à 13015 (10 suggestions) | `/infirmier/ville/marseille` | Demande la plus déclinée par arrondissement dans l'autocomplétion |
| A3 | prise de sang à domicile aix en provence | — | `/laboratoire/ville/aix-en-provence` | Suggestion présente. La SERP est occupée par Casa Lab, Doctolib et Soinvite |
| A4 | infirmière à domicile aix en provence / aubagne / martigues | jas de bouffan ; 13 collines ; jonquière… | `/infirmier/ville/…` | Zones déjà couvertes par Cary |
| A5 | prise de sang à domicile (tête) + « autour de moi » | prix, laboratoire, comment faire | `/prise-de-sang-a-domicile` | Requête nationale, très concurrentielle. « autour de moi » indique une recherche géolocalisée (Google Business) |
| A6 | infirmière à domicile prise de sang / pour faire une prise de sang | tarif…, avec ordonnance | `/prise-de-sang-a-domicile` (partiel) | Recoupe exactement le modèle infirmier + labo de Cary |
| A7 | prise de sang à domicile paris (+ arrondissements) | paris 11 à 20 | **aucune (404)** | Forte déclinaison dans l'autocomplétion. Ne vaut que si l'offre parisienne est réelle [H] |
| A8 (B2B) | logiciel / application infirmier libéral, plateforme infirmier libéral | comparatif, facturation | `/pour-les-infirmiers` | Intention d'achat logiciel. Cary n'est pas un logiciel de facturation : il faut viser le créneau « recevoir des demandes / tournée » |
| A9 (B2B) | prélèvement à domicile laboratoire / laboratoire prise de sang à domicile | biogroup prélèvement à domicile | `/pour-les-laboratoires` | La SERP est remplie par des labos qui parlent aux patients. La partie B2B (outil pour labos) y est vide |

### 2.3 Liste B — opportunités les plus atteignables

Critère : la SERP observée sur DuckDuckGo contient des **petits sites (cabinets locaux, blogs)**, ou bien la requête est très longue traîne et locale. [H] C'est le signe qu'une page bien construite de Cary peut s'y placer.

| # | Requête | Observation SERP (DuckDuckGo fr-fr) [F] | Page cible |
|---|---|---|---|
| B1 | prise de sang à domicile marseille | Positions 6, 7 et 10 tenues par des sites de cabinets infirmiers (ilaneskinazi.fr, infirmieres-marseille.fr, infirmiere-marseille-salhi.fr) | Renforcer `/laboratoire/ville/marseille` |
| B2 | infirmière à domicile martigues / aubagne | Doctolib, Pages Jaunes, Medicalib, Bottin, petits annuaires (medicaly, cotasafe, santeannuaire) et un cabinet local (soins13collines.fr n°1 à Aubagne) | Renforcer `/infirmier/ville/aubagne` et `/martigues` |
| B3 | prise de sang à domicile aubagne / martigues | Pas d'autocomplétion. Casa Lab a une page Aubagne | Créer `/laboratoire/ville/aubagne` et `/martigues` si l'offre labo existe |
| B4 | prise de sang à jeun à domicile | infirmiers.fr, cabinet-infirmier-mauguio.com, Journal des Femmes, domiris.be | Nouveau guide « à jeun » |
| B5 | faut il une ordonnance pour une prise de sang à domicile / sans ordonnance | Doctissimo, Qare, Medicalib, Doctolib, prise-de-sang.fr, Synlab, Visitadom | Nouveau guide « ordonnance » |
| B6 | prise de sang à domicile remboursement | Casa Lab n°1, Medicalib, Visitadom, prise-de-sang.fr, comparateurs d'assurances | Nouveau guide « prix et remboursement » |
| B7 | infirmier à domicile dimanche marseille / urgence | Sites de cabinets locaux (marseilleinfirmier.fr, daniel-darque-infirmier.fr) | Bloc « week-end » sur la page ville, ou page dédiée si le service le permet |
| B8 | prise de sang à domicile personne âgée / enfant / grossesse | Casa Lab a un article pour chacun de ces publics | Guides par public |
| B9 | infirmière à domicile + arrondissement marseillais (13008, 13013…) | Non mesuré par arrondissement | Pages arrondissement, seulement s'il y a assez d'infirmiers Cary dans le secteur |
| B10 | « cary prise de sang à domicile » (marque) | cary.bio est 1er et 2e, l'App Store 9e | Déjà gagné. À consolider par les signaux d'entité |

### 2.4 Liste C — potentiel de trafic à long terme (contenu informationnel)

Trafic probablement élevé mais intention peu commerciale [H]. Ces contenus servent l'autorité du site et les citations par les IA.

| Thème | Requêtes confirmées | Qui répond aujourd'hui (DuckDuckGo) |
|---|---|---|
| Être à jeun | prise de sang à jeun (+ café, eau, combien de temps, 10h ou 12h, tabac) | Qare, Doctissimo, blood-analysis.com, cabinets infirmiers |
| Résultats | résultats prise de sang combien de temps ; en ligne | Labos (Synlab, Biogroup, Inovie…), blog Casa Lab (`/blog/delai-resultats-analyses-sang`) |
| Prix | prise de sang prix sans ordonnance / sans mutuelle / sans carte vitale | reassurez-moi.fr, selectra, lelynx, goodassur, Doctissimo |
| Coût de l'infirmière | combien coûte une infirmière à domicile / le déplacement / un soin | Soinvite (`/blog/tarifs-soins-infirmiers-domicile-2026`), libheros (simulateur de coût) |
| Actes infirmiers | pansement (vac, picc line, midline), injection, vaccination à domicile | Soinvite (15 actes × 201 villes), libheros (28 pages d'actes) |
| Pro : revenus et cotation | combien gagne une infirmière libérale (par acte, pour une prise de sang) ; cotation prise de sang à domicile | La Ruche (CBA), maisondesinfirmiers.fr, Opaline |
| Pro : installation | comment s'installer infirmière libérale | La Ruche, Shine, Indy |

---

## 3. SERP observées (DuckDuckGo fr-fr, 20/11/2026, 10 premiers résultats) [F]

> Rappel : ce n'est pas Google. **Sur aucune de ces requêtes génériques, cary.bio n'apparaît dans les 10 premiers résultats.** Il n'apparaît que sur les requêtes de marque.

| Requête | Résultats 1 à 10 (domaines) |
|---|---|
| prise de sang à domicile | medicalib.fr (blog), cerballiance.fr, doctolib.fr (guide), synlab.fr, visitadom.fr (blog), biron.com (Suisse), biomed.eurofins.com, doctolib.fr (liste), libheros.fr, biolaris.fr |
| prise de sang à domicile marseille | soinvite.fr, casa-lab.fr (Marseille 7e), doctolib.fr, annuaire.lefigaro.fr ×2, ilaneskinazi.fr, infirmieres-marseille.fr, cerballiance.fr, pagesjaunes.fr, infirmiere-marseille-salhi.fr |
| prise de sang à domicile aix en provence | casa-lab.fr, doctolib.fr, soinvite.fr, infirmieraixenprovence.fr, casa-lab.fr (quartier), annuaire.lefigaro.fr, infirmieraixenprovence.fr, doctolib.fr, pagesjaunes.fr, laboratoires.cerballiance.fr |
| prise de sang à domicile paris | doctolib.fr, cerballiance.fr, synlab.fr, casa-lab.fr, prelevadom.fr, annuaire.lefigaro.fr, synlab.fr, infirmiers-barthelemy-paris.fr, doctolib.fr, soinvite.fr |
| infirmier à domicile marseille | doctolib.fr, pagesjaunes.fr, marseilleinfirmier.fr, soinvite.fr, pagesjaunes.fr, infirmiere-liberale-marseille.fr, mes-commerces.marseille.fr, marseilleinfirmier.fr, infirmiere-a-marseille.fr, ikar-sante.fr |
| infirmière à domicile aix en provence | pagesjaunes.fr, doctolib.fr, soinvite.fr, infirmieraixenprovence.fr, bottin.fr, medicalib.fr, pagesjaunes.fr, 118712.fr, aixinfirmieres.fr, annuaire.lefigaro.fr |
| infirmier à domicile aubagne | soins13collines.fr, pagesjaunes.fr, doctolib.fr ×2, soinvite.fr, pagesjaunes.fr, soinsdom13.fr, medicalib.fr, santeannuaire.fr, cotasafe.fr |
| infirmière à domicile martigues | doctolib.fr, pagesjaunes.fr, bottin.fr, medicalib.fr, doctolib.fr, medicaly.fr, pagesjaunes.fr, autour-de-moi.com, action-sociale.org, cabinet.tel |
| infirmier à domicile paris | doctolib.fr, medicalib.fr, pagesjaunes.fr ×2, infirmiere-paris.fr, doctolib.fr, soinvite.fr, annuaire.lefigaro.fr, cabinet-infirmier-rapp.fr, annuaire.lefigaro.fr |
| prise de sang à domicile prix | medicalib.fr, visitadom.fr, reassurez-moi.fr, opaline-sante.fr, pole-sante-estuaire.fr, doctissimo.fr, cerballiance.fr, doctolib.fr, pharmacie-rambuteau.com, maisondesinfirmiers.fr |
| prise de sang à domicile remboursement | casa-lab.fr, medicalib.fr, visitadom.fr, prise-de-sang.fr, reassurez-moi.fr, doctolib.fr, femmeactuelle.fr, cerballiance.fr, prelevadom.fr, aproposdassurance.fr |
| prise de sang à domicile sans ordonnance | doctissimo.fr, qare.fr, medicalib.fr, doctolib.fr, prise-de-sang.fr, synlab.fr ×2, visitadom.fr, cerballiance.fr, opaline-sante.fr |
| prise de sang à jeun à domicile | infirmiers.fr, journaldesfemmes.fr, cabinet-infirmier-mauguio.com, domiris.be, blood-analysis.com, medicalib.fr, biolaris.fr, doctissimo.fr, cabinet-renaissance.fr, qare.fr |
| prélèvement à domicile laboratoire | cerballiance.fr, ouilab.com, casa-lab.fr, doctolib.fr, synlab.fr, eurofins, labo-barla.eu, casa-lab.fr, ouilab.com, synlab bioliance |
| logiciel infirmier libéral | agatheyou.fr, vega-logiciel.fr, laruche.cbainfo.fr, medere.fr, carecare.fr, albus.fr, appines.fr, cegedim-sante.com, ozzen.fr, laruche.cbainfo.fr (top 10 applis) |
| plateforme mise en relation infirmier libéral patients | connect-idel.fr, infirmiers.com, laruche.cbainfo.fr, uneinfirmiere.com, laruche (annuaires et plateformes), inzee.care, opaline-sante.fr, opaline (alternative à Inzee), inzee.care, ideline.org |
| remplacement infirmier libéral marseille | jooble, indeed ×2, annonces-medicales.com, jooble, connect-idel.fr, stethonet.org, annonces-medicales.com, idelrempla.fr, infirmea.fr |
| infirmier à domicile dimanche marseille | marseilleinfirmier.fr, doctolib.fr, mes-commerces.marseille.fr, pagesjaunes.fr, daniel-darque-infirmier.fr, pagesjaunes.fr, cabinet-infirmiers-marseille.fr, soinvite.fr, medicalib.fr, nathaliedamour.fr |
| cary prise de sang à domicile (marque) | **cary.bio (1, 2)**, cerballiance, doctolib, medicalib, cerballiance FAQ, help.care.me, doctolib, **App Store (9)**, eurofins |
| cary.bio (marque) | **cary.bio**, **cary.bio/login**, **App Store FR**, Wikipédia Cary Grant ×2, **mwm.ai (fiche app)**, App Store SE, Drew Carey, **/pour-les-patients**, **/prise-de-sang-a-domicile** |

Ce qu'on retient [F] :
1. Il y a **deux types de SERP**. Les requêtes locales sont tenues par des annuaires et agrégateurs (Doctolib, Soinvite, Pages Jaunes, Le Figaro Annuaire, Medicalib, Casa Lab) et par des sites de cabinets. Les requêtes « prix / remboursement / ordonnance / à jeun » sont tenues par des guides (Medicalib, Visitadom, Casa Lab, Doctissimo, Qare, comparateurs d'assurances).
2. **Casa Lab est le concurrent le plus direct** : même promesse (prélèvement à domicile, préleveur + labo partenaire, app), présent sur Marseille, Aix, Aubagne et Paris, avec des pages par quartier.
3. Les labos (Cerballiance, Synlab, Eurofins, OuiLab) ont une seule page nationale « prélèvement à domicile » qui ranke sur les requêtes génériques, mais aucune page ville.

---

## 4. Analyse des concurrents

### 4.1 Tableau de synthèse

| Concurrent | Architecture (vérifiée) | Pages qui rankent | Données structurées (HTML) | Avis | Points faibles exploitables |
|---|---|---|---|---|---|
| **Casa Lab** (casa-lab.fr) | Sitemap de **2 789 URL**, dont **2 757** sous `/prise-de-sang-a-domicile/{ville}/{quartier}` (16 arrondissements de Marseille, 9 quartiers d'Aix, Aubagne, 25 URL Paris) ; 19 articles de blog ; pages préleveurs (IDEL, technicien), laboratoires, entreprises, presse [F] | Pages ville et quartier (Marseille 7e n°2, Aix n°1), blog remboursement n°1 | Service, Offer (prix 25), FAQPage, BreadcrumbList, City, AdministrativeArea, SoftwareApplication, Organization | Aucune note affichée sur la page Aix [F] | Pages quartier générées automatiquement, environ 885 mots, toutes sur le même gabarit (FAQ identiques, ville changée) ; pas d'avis ; « 25 € en journée » sans détail soir/week-end [F] ; aucune fiche de professionnel |
| **Doctolib** (doctolib.fr) | Pages ville `/prise-de-sang-et-prelevement-a-domicile/{ville}`, `/infirmier-a-domicile/{ville}`, `/prise-de-sang/{ville}`, guides `/sante/…` (vues dans la SERP ; le contenu est bloqué aux robots) | Présent sur presque toutes les requêtes locales ; guide « prise de sang à domicile » | Guide : MedicalWebPage, FAQPage, Person, BreadcrumbList, datePublished 2025-09-10 [F] | Non visible (contenu bloqué) | Pas de mise en relation automatique (le patient choisit lui-même un cabinet) ; pages liste peu textuelles (non vérifiable ici) [H] |
| **Soinvite** (soinvite.fr) | Annuaire de masse : **77 435 URL** dans le sitemap, dont 66 172 fiches `/infirmier/…`, 7 859 `/ville/…`, 3 016 `/soins/{acte}/{ville}` (**15 actes × 201 villes**), 51 arrondissements, 17 articles de blog, 3 guides [F] | Ville (n°1 « prise de sang à domicile marseille »), ville infirmière | FAQPage, ItemList, MedicalBusiness, BreadcrumbList | Non | Annuaire construit à partir de données publiques (« 2648 IDEL, dont 1359 joignables par téléphone ») : pas de réservation ni de confirmation. Pages courtes (environ 740 mots) et texte en partie sans accents (« prises de sang a Marseille ») [F] |
| **Libheros** (libheros.fr) | **132 940 URL ville** (33 235 villes × 4 métiers : infirmier, IPA, kiné, sage-femme), 28 pages d'actes `/soins/…`, simulateur de coût, partenariats (Elsan, Malakoff Humanis, Novartis) [F] | `/soins/prise-de-sang` (n°9 sur la tête) ; pages ville | Organization, WebPage (**pas de FAQPage**, pas de LocalBusiness) [F] | Pas de note visible [F] | Pages ville très courtes (environ 760 mots) ; pages acte sans déclinaison par ville ; simulateur peu lisible (2 € / 6 € / 9 € sans contexte) [F] |
| **Medicalib** (medicalib.fr) | Pages ville `/infirmiere-domicile/{ville}/`, blog santé | Blog « prise de sang à domicile » n°1 sur la tête et sur « prix » ; pages ville Aix, Aubagne, Martigues, Paris | BlogPosting, Person (auteur), Service, City | Non vérifié | Page ville générique (« 7J/7 » en émojis dans la meta) ; pas de dimension laboratoire |
| **Laboratoires** : Cerballiance, Synlab, Eurofins Biomnis, OuiLab, Biogroup | Une page nationale « prélèvement à domicile » ; fiches de sites de prélèvement | Tête de requête, « sans ordonnance », « laboratoire » | Cerballiance et Eurofins : **aucun JSON-LD** sur la page domicile ; Synlab et OuiLab : WebPage, Breadcrumb [F] | — | Parcours non intégré (« contactez votre laboratoire », appel ou formulaire) ; page Cerballiance de 5,6 Mo et environ 480 mots [F]. Ce sont aussi des **partenaires potentiels** : Biogroup, Cerballiance, Inovie et OuiLab apparaissent déjà dans l'annuaire Cary |
| **Annuaires** : Pages Jaunes, Le Figaro Annuaire, Bottin, 118712, mes-commerces.marseille.fr | Pages {activité} × {ville / arrondissement} + fiches | Présents sur toutes les requêtes locales | Non vérifiable (403 pour les robots) | Avis PJ | Pas de réservation de soin ; listes sans tri par disponibilité. **Ce sont aussi des sources de citations locales (NAP)** |
| **Prelevadom** (prelevadom.fr) | 8 URL, Île-de-France seulement [F] | Paris (n°5), remboursement (n°9) | MedicalBusiness, **AggregateRating**, MedicalTest, FAQPage [F] | Note en JSON-LD | Application JS : le HTML initial affiche « Chargement interrompu » et environ 9 mots, sans canonical [F]. Visibilité fragile |
| **Visitadom** (blog) | Blog de guides | « prix », « remboursement », tête de requête | BlogPosting, Person | — | Pas de service local en PACA (non vérifié) |
| **Inzee.care** (B2B infirmiers) | Plateforme patient ↔ IDEL, financée par les URPS (« 40 000 infirmiers inscrits », annoncé par le site) [O : inzee.care] | « plateforme mise en relation infirmier » | Organization uniquement | — | Gratuit pour l'IDEL, donc concurrent direct de l'abonnement Cary. Cary doit se différencier (labos, préleveurs, ordonnances pros, application de tournée) |
| **Logiciels IDEL** : Agathe You, Vega, Albus, Ozzen, CareCare, Cegedim | Pages produit et comparatifs (La Ruche/CBA, Médéré, Hackceleration, La Fabrique du Net) | « logiciel infirmier libéral » | — | — | Ces logiciels font de la facturation SESAM-Vitale, Cary non. Il ne faut pas chercher à ranker sur « logiciel de facturation », mais sur « application tournée / recevoir des demandes » [H] |

### 4.2 Analyse d'écart : pages et intentions couvertes par les concurrents, absentes de cary.bio

| Intention | Qui la couvre (exemple d'URL) | cary.bio | Priorité [H] |
|---|---|---|---|
| Ville **Paris** (labo et infirmier) | casa-lab.fr/prise-de-sang-a-domicile/paris ; doctolib ; soinvite.fr/ville/paris ; prelevadom.fr | **404** | Haute si l'offre parisienne est réelle, sinon ne pas créer |
| Labo **Aubagne / Martigues** | casa-lab.fr/prise-de-sang-a-domicile/aubagne | **404** | Moyenne |
| **Arrondissements** de Marseille | casa-lab (16), soinvite (`/arrondissement/…`), PJ, Le Figaro | Absent | Moyenne, avec une condition d'offre réelle par arrondissement |
| **Guide prix et remboursement** | casa-lab.fr/blog/prise-de-sang-a-domicile-remboursement ; medicalib ; visitadom ; prelevadom.fr/remboursement | Seulement une section dans `/prise-de-sang-a-domicile` | **Haute** |
| **Ordonnance / sans ordonnance** | qare, doctissimo, prise-de-sang.fr, synlab | Section seulement | **Haute** |
| **À jeun** | casa-lab.fr/blog/prise-de-sang-a-jeun-combien-de-temps ; qare ; infirmiers.fr | Section seulement | Haute |
| **Délai des résultats** | casa-lab.fr/blog/delai-resultats-analyses-sang | Section seulement | Moyenne |
| **Par public** (personne âgée, enfant, grossesse) | casa-lab (3 articles) | Absent | Moyenne |
| **Pages par acte infirmier** (pansement, injection, vaccination, perfusion…) | libheros (28), soinvite (15 × 201 villes) | Une seule page `/soins-infirmiers-a-domicile` | Moyenne à haute (3 à 5 actes réellement proposés) |
| **Week-end / dimanche / urgence** | soinvite.fr/guides/infirmiere-a-domicile-week-end-jours-feries ; cabinets locaux | Absent | Selon ce que le service permet vraiment |
| **Simulateur ou grille de coût patient** | libheros.fr/patients/cout-soins-a-domicile | Absent | Moyenne |
| **Fiches professionnels dans le sitemap** | soinvite (66 k fiches) | Fiches existantes mais **absentes du sitemap** | **Haute, gain rapide** |
| **Recrutement préleveurs / IDEL** | casa-lab.fr/preleveurs, /preleveurs/idel | `/pour-les-infirmiers` seulement | Moyenne |
| **Presse / à propos** | casa-lab.fr/presse, /a-propos ; libheros /a-propos/presse-et-medias | Absent | Haute (pour l'entité et les liens) |
| **Contenus B2B IDEL** (cotation, revenus, installation, tournée) | La Ruche, Médéré, maisondesinfirmiers.fr | Absent | Moyenne (acquisition d'abonnés) |

---

## 5. AEO / GEO

### 5.1 Questions posées avant de réserver, et qui y répond aujourd'hui

| Question (confirmée par l'autocomplétion) | Qui répond dans les SERP observées | Ce que disent les sources (à vérifier avant publication) |
|---|---|---|
| Combien coûte une prise de sang à domicile ? | Medicalib, Visitadom, reassurez-moi, Opaline, Casa Lab | [O : synthèse de la recherche web citant reassurez-moi.fr / goodassur.com] « 19,50 € à 27,50 € », soit le prix au labo + IFD 2,50 € ; [O : casa-lab.fr] « 25 € en journée » de frais Casa Lab ; [O : libheros.fr] prise de sang « 8,5 € » (tarif de référence) |
| Est-ce remboursé par la Sécu ? | Casa Lab, Medicalib, Visitadom, prise-de-sang.fr, Prelevadom | [O : libheros.fr FAQ] « au moins 60 % », 100 % pour ALD, grossesse à partir de 6 mois, dépistage VIH/VHC ; le déplacement n'est remboursé que si l'ordonnance mentionne le domicile (plusieurs sources tierces) |
| Faut-il une ordonnance ? Avec quelle mention ? | Visitadom (« la mention qui change tout »), Qare, Doctissimo, forum ameli | [O] prélèvement possible sans ordonnance mais non remboursé ; pour le domicile, la mention « à domicile » conditionne la prise en charge du déplacement (forum-assures.ameli.fr/questions/1688002…) |
| Faut-il être à jeun ? Combien d'heures ? Eau, café ? | Qare, Doctissimo, Casa Lab, cabinets IDEL | Non vérifié dans cette étude. La réponse dépend des analyses prescrites |
| Quel délai pour les résultats ? | Labos, Casa Lab | Non vérifié. Les résultats arrivent par le laboratoire, pas par la plateforme |
| Qui peut faire la prise de sang à domicile ? | Casa Lab, Visitadom, Medicalib | [O : casa-lab.fr] IDEL ou technicien de laboratoire habilité ; les techniciens interviennent seulement sur ordonnance |
| Est-ce possible le dimanche, et à quel prix ? | Soinvite (guide week-end), comparateurs | [O : synthèse de la recherche web, source comparateur] majoration dimanche et jour férié « + 22,60 € ». **Non recoupé avec ameli** : à vérifier |
| Délai d'intervention ? | Casa Lab (« pas d'attente de 48 h »), Prelevadom (« dès le lendemain »), libheros (« réponse en quelques minutes ») | Affirmations marketing des concurrents [O] |

**Ce que Cary répond aujourd'hui** [F] : la FAQ en JSON-LD de l'accueil dit « La prise en charge dépend de votre prescription, des soins et de votre situation… Demandez au professionnel de vous préciser les frais éventuels ». C'est **prudent mais pas citable** : un moteur de réponse cherche un chiffre, une règle et une source. Les concurrents donnent des montants, des pourcentages et des conditions.

### 5.2 Ce qu'il faut pour être la réponse citée [H]

1. **Une page par question**, dont le premier paragraphe répond en 40 à 60 mots avec un chiffre ou une règle claire. Exemple : « La prise de sang à domicile est remboursée comme au laboratoire si elle est prescrite ; les frais de déplacement ne le sont que si l'ordonnance précise "à domicile". »
2. **Des sources primaires citées en bas de page** : ameli.fr (NGAP, tarifs conventionnels infirmiers), Légifrance, service-public.fr. Ajouter une date de mise à jour visible et `dateModified` dans le JSON-LD.
3. **Une relecture par un professionnel de santé nommé**, avec son accord (IDEL ou biologiste partenaire) : `reviewedBy` ou `Person` avec `jobTitle`. Doctolib, Medicalib et Visitadom ont déjà un auteur `Person`.
4. **Les données propres à Cary**, que personne d'autre ne peut publier : délai médian de confirmation, part des demandes du week-end acceptées, nombre d'infirmiers et de labos actifs par ville. À publier seulement si elles sont mesurées. Ces chiffres sont ce qui fait citer une source par les IA.
5. **Des tableaux** (prix au labo / à domicile / week-end, ce qui est remboursé, ce qui ne l'est pas) : ce format est facile à extraire pour les moteurs de réponse.
6. **Des définitions courtes** pour IFD, AMI, BSI, préleveur et IDEL.
7. **Un FAQPage cohérent** avec le texte visible. Google n'affiche plus de résultats enrichis FAQ pour la plupart des sites, mais le balisage reste lisible par les moteurs.

### 5.3 Signaux d'entité de Cary observables publiquement

| Signal | Constat | Source |
|---|---|---|
| Fiche App Store | Existe : « Cary.bio », catégorie Médecine, **4,6/5 sur 11 notes**, version 1.5.9 du 12 novembre, lien vers cary.bio. Le **vendeur affiché est une personne physique**, pas une société (nom non reproduit ici) | [F] https://apps.apple.com/fr/app/id6778805884 |
| Google Play | Aucune fiche trouvée par recherche, aucun lien Play sur cary.bio | [F] |
| Agrégateurs d'apps | mwm.ai reprend la fiche | [F] https://mwm.ai/apps/carybio/6778805884 |
| LinkedIn | Une page entreprise `cary-bio` existe (publication indexée avec #soinsàdomicile) ; la page elle-même renvoie un 403 aux robots | [F] https://fr.linkedin.com/posts/cary-bio_cary-soins%C3%A0domicile-infirmiers-activity-7474503338370465792-leMW |
| Wikidata | **Aucune entité** (recherches « cary.bio » et P856 = https://cary.bio : 0 résultat) | [F] API wikidata.org |
| Google Business Profile | **Non vérifiable** sans navigateur Google. Aucune fiche Cary vue dans les SERP DuckDuckGo locales | Non disponible |
| Presse | **Aucune mention trouvée** (recherches web et DuckDuckGo sur « cary.bio » : seulement l'App Store et mwm.ai) | [F] |
| Annuaires santé / startups | Aucune mention trouvée | [F] |
| Homonymie | « Cary » renvoie à Cary Grant, à la ville de Cary (Caroline du Nord) et aux spectrophotomètres « Cary 100 Bio ». « cary prise de sang » est corrigé en « carie » | [F] autocomplétion |
| Schema Organization sur cary.bio | Nom, logo, email ; **pas de `sameAs`**, pas d'adresse, pas de `legalName` | [F] |
| Avis | 4,8/5 sur 51 avis affiché sur le site (40 selon le brief), sans source externe | [F] et incohérence |

**Visibilité dans ChatGPT, Perplexity, Gemini et les AI Overviews : non testée dans cette étude.** [H] Comme l'entité est faible (pas de Wikidata, pas de presse, homonymes forts), il est peu probable que Cary soit cité aujourd'hui. Il faut le tester à la main avec un protocole fixe (mêmes 20 questions chaque mois, en notant les sources citées).

Actions entité [H] :
- `Organization` : ajouter `sameAs` (App Store, LinkedIn), `legalName`, `address` (siège), `foundingDate`, `areaServed` (communes couvertes).
- Faire publier la fiche App Store sous le **nom de la société** (compte développeur organisation) : c'est un signal de confiance pour un service de santé.
- Créer une page `/a-propos` (société, mission, zones, partenaires labos, conformité HDS, contact presse) et une page `/presse`.
- Créer une entité Wikidata seulement quand il existera au moins deux sources indépendantes (presse) : sans cela, l'entité risque d'être supprimée.
- Créer et vérifier un **Google Business Profile** de type service sans adresse publique, avec la zone desservie, si l'activité y est éligible. À vérifier dans les règles Google pour une plateforme.
- Publier l'application sur Google Play si elle existe sur Android, et la lier au site.
- Choisir un seul nom (« Cary » ou « Cary.bio ») et le rendre cohérent entre le site, l'App Store et LinkedIn.

---

## 6. Backlinks

### 6.1 Ce qui est observable (sans outil payant) [F]
- apps.apple.com (fiches FR, SE, NL) → cary.bio
- mwm.ai (fiche d'application)
- LinkedIn (page `cary-bio`, publications)
- **Aucun autre lien ni aucune mention trouvés** (presse, annuaires, partenaires). Nombre de domaines référents : **non disponible**.

### 6.2 Sources de liens réalistes et légitimes [H]

| Source | Type | Pourquoi c'est légitime | Effort |
|---|---|---|---|
| **Laboratoires partenaires** (Biogroup, Cerballiance, Inovie/Labosud, LABIO, OuiLab, présents dans l'annuaire Cary) | Lien depuis leur page « prélèvement à domicile » ou la fiche du site local | Relation métier réelle ; c'est déjà ce qui ranke sur « prélèvement à domicile laboratoire » | Moyen |
| **Infirmiers inscrits** (site du cabinet, Doctolib, fiche Google) | Badge « Réservez-moi aussi sur Cary » qui pointe vers leur fiche `/infirmier/{slug}` | Cela correspond à l'usage réel ; il faut un widget simple | Faible |
| **URPS Infirmiers PACA**, **Ordre national des infirmiers** (conseil départemental 13), syndicats (FNI, Sniil, Convergence infirmière) | Annonces, partenariats, événements | Ces instances financent déjà Inzee.care : il faut une proposition de valeur distincte | Élevé |
| **CPTS** des Bouches-du-Rhône, maisons de santé, **DAC / PTA** (dispositifs d'appui à la coordination) | Page « ressources soins à domicile » | Orientation des patients | Moyen |
| **CCAS** (Marseille, Aix, Aubagne, Martigues), **SSIAD**, plateformes d'aidants (France Alzheimer 13, maisons des aînés, Pour les personnes âgées / CNSA en tant que ressource) | Liens « ressources » pour aidants | Public cible direct (personnes âgées, aidants) | Moyen |
| **Presse locale** : La Provence, Made in Marseille, GoMet', Marsactu, France 3 PACA, France Bleu Provence | Article sur un lancement ou une donnée (ex. « délai moyen d'une prise de sang à domicile à Marseille ») | Gomet et Made in Marseille couvrent les startups santé locales (vu dans les résultats) | Moyen |
| **Écosystème startup** : French Tech Aix-Marseille, Eurobiomed, Provence Promotion, incubateurs (Belle de Mai, Impulse…) | Pages membres et portefeuilles | Liens d'annuaires de qualité | Faible |
| **Presse pro IDEL** : infirmiers.com, La Ruche (CBA), Actusoins | Tribunes, présence dans « top applications IDEL » et « annuaires et plateformes IDEL » | La Ruche ranke déjà sur ces requêtes | Moyen |
| **Annuaires santé et locaux (NAP)** : Pages Jaunes, Le Figaro Annuaire, 118712, mes-commerces.marseille.fr, Bottin | Fiches entreprise | Cohérence de l'entité ; liens surtout nofollow | Faible |
| **Universités / IFSI** (stages, recrutement préleveurs) | Offres de partenariat | Lien thématique | Moyen |
| **Mutuelles et assisteurs** (modèle libheros : Malakoff Humanis, Elsan) | Partenariat de service | Fort levier, cycle de vente long | Élevé |

À éviter : achat de liens, PBN, communiqués de presse en masse sur des sites de communiqués, fausses fiches ou faux avis.

---

## 7. Pages à créer ou à renforcer

Vérification préalable faite le 20/11/2026 : toutes les URL « à créer » ci-dessous renvoient aujourd'hui un **404** sur cary.bio, ou n'existent pas dans le sitemap ni dans `frontend/pages`.

Règle commune [H] : ne publier une page ville ou arrondissement que si Cary y a une **offre réelle** (au moins quelques professionnels actifs). Sinon, c'est une page vide que Google traite comme du contenu de faible valeur.

### 7.1 Renforcer l'existant (gains rapides)

| Page | Action |
|---|---|
| sitemap.xml | Ajouter les fiches `/infirmier/{slug}` et `/laboratoire/{slug}` |
| `/laboratoire/ville/marseille` | Mettre le titre au format « Prise de sang à domicile à Marseille : préleveur ou infirmier \| Cary ». Ajouter un bloc arrondissements (liens vers les futures pages), un tableau prix et remboursement avec sources, un bloc « délai constaté » (si mesuré), des liens vers `/infirmier/ville/marseille` et les guides |
| `/infirmier/ville/{ville}` | Garder les cartes des infirmiers en haut. Ajouter un bloc « actes proposés » (liens vers les pages actes), un bloc « quartiers desservis » et un bloc week-end si c'est réel. Corriger la casse « Aix-en-Provence » |
| `/prise-de-sang-a-domicile` | Remplacer les réponses vagues sur le remboursement par des règles chiffrées et sourcées, et ajouter des liens vers les 4 guides (§7.2) |
| Accueil et toutes les pages | Aligner le nombre d'avis (51 ou 40) ; ajouter `sameAs` dans `Organization` ; ajouter un lien App Store dans le footer (déjà présent) et Google Play s'il existe |
| `/login`, `/nurse/register` | `noindex` (voir §1) |

### 7.2 Pages à créer (fiches détaillées)

#### P1. Guide prix et remboursement
- **Mot-clé cible** : prise de sang à domicile prix
- **Secondaires** : prise de sang à domicile remboursement ; combien coûte une prise de sang à domicile par une infirmière ; tarif infirmière à domicile prise de sang ; prise de sang prix sans mutuelle / sans carte vitale
- **Intention** : informationnelle avant réservation
- **URL** : `/prise-de-sang-a-domicile/prix-remboursement`
- **Title** : Prise de sang à domicile : prix et remboursement Sécu (2026) | Cary
- **H1** : Prise de sang à domicile : combien ça coûte et qu'est-ce qui est remboursé ?
- **Plan** : réponse courte (40 à 60 mots) → tableau des coûts (prélèvement, analyses, déplacement, majorations de nuit, dimanche et jour férié), avec sources ameli → ce que rembourse l'Assurance Maladie (taux, cas à 100 %) → rôle de la mutuelle et du tiers payant → sans ordonnance : ce qui change → frais propres à Cary (s'il y en a, à dire clairement) → FAQ → sources et date de mise à jour
- **Liens internes** : `/prise-de-sang-a-domicile`, `/laboratoire/ville/marseille`, `/laboratoire/ville/aix-en-provence`, P2, P3
- **Conversion** : bouton « Réserver une prise de sang » (`/rendez-vous/nouveau`) après le tableau et en bas de page

#### P2. Guide ordonnance
- **Mot-clé cible** : faut il une ordonnance pour une prise de sang à domicile
- **Secondaires** : prise de sang à domicile sans ordonnance (+ prix) ; prise de sang à domicile ordonnance ; mention « à domicile » ; medadom ordonnance prise de sang
- **Intention** : informationnelle, juste avant la réservation
- **URL** : `/prise-de-sang-a-domicile/ordonnance`
- **Title** : Ordonnance pour une prise de sang à domicile : mention, validité, sans ordonnance | Cary
- **H1** : Faut-il une ordonnance pour une prise de sang à domicile ?
- **Plan** : réponse courte → la mention à faire écrire (exemple d'ordonnance anonymisée) → validité → sans ordonnance : possible, non remboursé, limites → comment joindre l'ordonnance sur Cary (capture d'écran) → rôle du médecin et du pro partenaire (lien `/pour-les-professionnels`) → FAQ → sources
- **Liens internes** : P1, `/prise-de-sang-a-domicile`, `/pour-les-professionnels`
- **Conversion** : réservation avec ajout de l'ordonnance

#### P3. Guide « à jeun »
- **Mot-clé cible** : prise de sang à jeun à domicile
- **Secondaires** : prise de sang à jeun combien de temps ; peut-on boire de l'eau / un café ; 10h ou 12h ; tabac
- **Intention** : informationnelle (trafic long terme, liste C)
- **URL** : `/prise-de-sang-a-domicile/a-jeun`
- **Title** : Prise de sang à jeun à domicile : combien d'heures, eau, café | Cary
- **H1** : Prise de sang à jeun : comment se préparer quand le préleveur vient chez vous
- **Plan** : réponse courte → tableau des analyses qui demandent d'être à jeun ou non (relu par un biologiste partenaire) → eau, café, tabac, médicaments → pourquoi réserver un créneau tôt le matin à domicile → FAQ → sources
- **Liens internes** : P1, P4, pages ville labo
- **Conversion** : « Réserver un créneau tôt le matin »

#### P4. Guide délai des résultats
- **Mot-clé cible** : résultats prise de sang combien de temps
- **Secondaires** : résultats prise de sang en ligne ; prise de sang à domicile délai résultats
- **URL** : `/prise-de-sang-a-domicile/resultats`
- **Title** : Résultats d'une prise de sang à domicile : délai et réception | Cary
- **H1** : Après une prise de sang à domicile, quand et comment recevez-vous vos résultats ?
- **Plan** : trajet des tubes → délais selon le type d'analyse (selon les labos partenaires) → réception (portail du labo, médecin) → ce que fait et ne fait pas Cary → FAQ
- **Conversion** : réservation

#### P5. Pages par public (3 pages)
- **URL** : `/prise-de-sang-a-domicile/personne-agee`, `/enfant`, `/grossesse`
- **Mots-clés** : prise de sang a domicile personne agee ; prise de sang enfant / bébé à domicile ; prise de sang grossesse a domicile
- **Title (exemple)** : Prise de sang à domicile pour une personne âgée : démarches pour l'aidant | Cary
- **H1 (exemple)** : Organiser une prise de sang à domicile pour un parent âgé
- **Plan** : situations → ordonnance → réserver pour un proche (compte aidant) → jour J → remboursement (ALD, grossesse) → FAQ
- **Liens internes** : P1, P2, pages ville, `/soins-infirmiers-a-domicile`
- **Conversion** : réservation pour un proche

#### P6. Pages actes infirmiers (3 à 5, uniquement les actes réellement proposés)
- **URL** : `/soins-infirmiers-a-domicile/pansement`, `/injection`, `/vaccination`, puis éventuellement `/perfusion` et `/ablation-fils-agrafes`
- **Mots-clés** : pansement à domicile (vac, picc line, changement de pansement prix) ; injection à domicile prix ; vaccination à domicile (personnes âgées) ; piqûre à domicile
- **Title (exemple)** : Pansement à domicile par un infirmier : prescription, prix, réservation | Cary
- **H1** : Pansement à domicile : un infirmier libéral près de chez vous
- **Plan** : quels pansements → ordonnance → prise en charge → déroulé → infirmiers disponibles (bloc dynamique par ville) → FAQ
- **Liens internes** : `/soins-infirmiers-a-domicile`, `/infirmier/ville/*`, P1
- **Conversion** : réserver le soin
- [H] Dans un second temps seulement, et si l'offre le permet : pages croisées acte × ville (`/soins-infirmiers-a-domicile/pansement/marseille`), sur le modèle de Soinvite mais avec de vraies disponibilités.

#### P7. Pages ville manquantes
- `/laboratoire/ville/aubagne` et `/laboratoire/ville/martigues` : **Title** « Prise de sang à domicile à Aubagne | Cary », **H1** « Prise de sang à domicile à Aubagne ». Même gabarit que Marseille et Aix. Condition : au moins un labo ou préleveur couvre la zone.
- `/infirmier/ville/paris` et `/laboratoire/ville/paris` : **seulement si l'offre parisienne est réelle**. Sinon, ne rien publier : l'implantation « Paris » n'est pas visible publiquement aujourd'hui.
- **Arrondissements de Marseille** (`/infirmier/ville/marseille/13008`, etc.) : commencer par ceux présents dans l'autocomplétion (13003, 13008, 13010, 13013, 13014, 13015). Title : « Infirmière à domicile Marseille 13008 | Cary ». Contenu : infirmiers Cary qui couvrent ce secteur, quartiers, accès, FAQ locale. Condition d'offre réelle.

#### P8. Week-end et urgences
- **Mot-clé** : prise de sang à domicile dimanche ; infirmière à domicile dimanche / urgence / le soir
- **URL** : `/prise-de-sang-a-domicile/week-end` (ou une section des pages ville)
- **Title** : Prise de sang et infirmier à domicile le week-end : disponibilités et majorations | Cary
- **H1** : Prise de sang ou soin à domicile le samedi, le dimanche ou un jour férié
- **Condition** : décrire ce que le service fait réellement. Bien indiquer que ce n'est **pas** un service d'urgence (renvoyer vers le 15 ou le 112).
- **Conversion** : réserver un créneau du week-end

#### P9. À propos et presse (entité)
- **URL** : `/a-propos`, `/presse`
- **Title** : À propos de Cary : la plateforme de soins et prélèvements à domicile | Cary
- **H1** : Qui est Cary
- **Plan** : mission, société (raison sociale, siège), zones couvertes, nombre de professionnels et labos (chiffres réels), conformité (HDS, RGPD), partenaires, contact presse, kit média, liens App Store et LinkedIn
- **JSON-LD** : `AboutPage` + `Organization` complet (`sameAs`, `legalName`, `address`, `areaServed`)
- **Conversion** : confiance, avec un lien vers la réservation et vers les pages par public

#### P10. B2B infirmiers
- **Mot-clé cible** : plateforme infirmier libéral / application infirmière libérale (recevoir des demandes de soins)
- **Secondaires** : trouver des patients infirmier libéral (sans autocomplétion, donc demande faible) ; tournée infirmier application ; inzee care alternative (intention vue dans la SERP : opaline-sante.fr ranke sur « alternative à Inzee Care »)
- **URL** : `/pour-les-infirmiers/recevoir-des-demandes-de-soins` (la page `/pour-les-infirmiers` reste le pilier)
- **Title** : Infirmière libérale : recevoir des demandes de soins près de chez vous | Cary
- **H1** : Développer sa patientèle d'infirmière libérale sans démarchage
- **Plan** : problème → fonctionnement (zone, accepter ou refuser) → prises de sang pour les labos → ordonnances via les pros → tarifs (Découverte gratuit, Pro à 29 €/mois, d'après la page actuelle) → comparaison honnête avec un annuaire, un logiciel de facturation et une plateforme gratuite → témoignages réels → FAQ
- **Liens internes** : `/pour-les-infirmiers`, `/infirmier/ville/*`, `/nurse/register`
- **Conversion** : inscription (essai de 30 jours / pack Découverte)
- Contenus annexes possibles : « cotation prise de sang à domicile IDEL » et « combien gagne une infirmière libérale pour une prise de sang ». Ces requêtes sont confirmées par l'autocomplétion et attirent des IDEL qualifiés vers la page d'inscription.

#### P11. B2B laboratoires
- **Mot-clé cible** : prélèvement à domicile laboratoire (côté organisation)
- **Secondaires** : organiser les tournées de préleveurs ; logiciel prélèvement à domicile laboratoire
- **URL** : `/pour-les-laboratoires/organiser-prelevements-a-domicile`
- **Title** : Laboratoire : organiser les prélèvements à domicile et les tournées de préleveurs | Cary
- **H1** : Organiser le prélèvement à domicile de votre laboratoire
- **Plan** : enjeux → flux demande → affectation → tournée → sous-comptes → indicateurs → tarifs (Starter à 49 €, Pro à 129 €, d'après la page actuelle) → FAQ
- **Conversion** : demande de démo ou inscription labo

### 7.3 Ordre de priorité proposé [H]

1. **Semaines 1 et 2** : sitemap avec les fiches ; `sameAs` et cohérence des avis ; `noindex` sur login et register ; enrichir `/prise-de-sang-a-domicile` ; P9 (À propos).
2. **Semaines 3 à 6** : P1, P2, P3 (guides relus par un pro) ; P7 Aubagne et Martigues labo, si l'offre existe.
3. **Mois 2 et 3** : P6 (3 actes), P5 (3 publics), P10, P11 ; démarches de liens (labos partenaires, badge pour les infirmiers, presse locale).
4. **Mois 3 et plus** : arrondissements de Marseille, Paris (si l'offre est réelle), P4, P8 ; suivi mensuel de la visibilité dans les IA (§5.3).

Indicateurs à suivre (à installer, non disponibles aujourd'hui) : Google Search Console (impressions et clics par page et par requête), conversions `/rendez-vous/nouveau` par page d'entrée, inscriptions IDEL et labo par page d'entrée.

---

## 8. Sources

**cary.bio** : https://cary.bio/sitemap.xml · https://cary.bio/robots.txt · https://cary.bio/ · https://cary.bio/prise-de-sang-a-domicile · https://cary.bio/infirmier/ville/marseille · https://cary.bio/laboratoire/ville/marseille · https://cary.bio/pour-les-infirmiers · https://cary.bio/pour-les-laboratoires · https://cary.bio/infirmier/benjamin-marciano · https://apps.apple.com/fr/app/id6778805884

**Concurrents** : https://casa-lab.fr/sitemap.xml · https://casa-lab.fr/prise-de-sang-a-domicile/aix-en-provence · https://casa-lab.fr/prise-de-sang-a-domicile/marseille/marseille-7e · https://casa-lab.fr/blog/prise-de-sang-a-domicile-remboursement · https://soinvite.fr/robots.txt (sitemaps 0 à 4) · https://soinvite.fr/soins/prises-de-sang/marseille · https://soinvite.fr/ville/marseille · https://www.libheros.fr/sitemap.xml · https://www.libheros.fr/soins/prise-de-sang · https://www.libheros.fr/infirmier/marseille · https://www.medicalib.fr/blog/prise-de-sang-a-domicile/ · https://www.medicalib.fr/infirmiere-domicile/aix-en-provence/ · https://www.doctolib.fr/sante/soins-infirmiers-a-domicile/prise-de-sang-domicile/ · https://www.cerballiance.fr/fr/services/prelevement-domicile · https://www.synlab.fr/patient/prelevement-a-domicile/ · https://www.biomed.eurofins.com/fr/espace-patient/prelevement-domicile/ · https://ouilab.com/patients/le-prelevement/prelevements-a-domicile/ · https://prelevadom.fr/ · https://visitadom.fr/blog/prise-de-sang-a-domicile/ · https://www.inzee.care/professionnels/infirmiers-liberaux-demande-soins/

**Tarifs et remboursement (tiers, à recouper avec ameli.fr)** : https://reassurez-moi.fr/guide/mutuelle-sante/prix-prise-de-sang · https://goodassur.com/mutuelle-sante/remboursement/prise-de-sang · https://forum-assures.ameli.fr/questions/1688002-prise-sang-domicile-prescription-medicale · https://www.qare.fr/sante/ordonnance/prise-de-sang-sans-ordonnance/ · https://laruche.cbainfo.fr/exercer-infirmiere-liberale/ma-facturation/cotation-prise-de-sang-saignee (la page tarifs d'ameli.fr a renvoyé un 403 pendant la collecte)

**Entité** : https://www.wikidata.org/w/api.php (wbsearchentities « cary.bio » : 0 résultat) · https://mwm.ai/apps/carybio/6778805884 · https://fr.linkedin.com/posts/cary-bio_cary-soins%C3%A0domicile-infirmiers-activity-7474503338370465792-leMW

**Données brutes** : réponses de l'autocomplétion et SERP DuckDuckGo conservées dans le dossier de travail de la session (non versionné).
