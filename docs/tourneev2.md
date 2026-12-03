# Tournée infirmier V2

Liste allégée : **14 fonctionnalités, environ 34 jours** de développement, soit 4 mois à raison de 8 jours par mois.

Règle : **aucune API payante**. Le moteur de routes est hébergé chez nous, le fond de carte est gratuit (OpenFreeMap) et les notifications passent par push, dans l'app et par e-mail (pas de SMS payants). Aucune adresse ni aucun nom de patient n'est envoyé à un service tiers.

Mise à jour : 3 décembre 2026.

---

## Les 14 fonctionnalités

| # | Fonctionnalité | Durée |
|---|---|---|
| 1 | Vrais temps de route | 4 j |
| 2 | Ordre optimal avec heures imposées | 4 j |
| 3 | Recalcul en direct | 1,5 j |
| 4 | Carte de la tournée | 3 j |
| 5 | Choix de l'application GPS | 1 j |
| 6 | Statuts « sur place » et « reporté » | 1,5 j |
| 7 | Fiche d'accès au domicile | 2 j |
| 8 | Transmissions | 1 j |
| 9 | Km, temps et exports | 2,5 j |
| 10 | Rappels de fin de tournée | 1,5 j |
| 11 | Échéances d'ordonnance | 1,5 j |
| 12 | Rappel la veille et réponses du patient | 2 j |
| 13 | Mode hors ligne | 3 j |
| 14 | Tests et déploiement | 5 j |
| | **Total** | **≈ 34 j** |

---

### 1. Vrais temps de route (4 j)
Temps et kilomètres réels entre les passages, calculés par un moteur de routes hébergé chez nous (Valhalla, données OpenStreetMap).
- Chaque passage affiche « 12 min · 4,3 km » depuis le précédent ; le résumé du jour affiche les km et le temps de route réels.
- Si le moteur ne répond pas, retour automatique à l'estimation actuelle (vol d'oiseau), sans erreur pour l'utilisateur.
- **Prérequis serveur** : le serveur actuel a 1 Go de mémoire, le moteur en demande 1 à 2. Il faut soit ajouter de la mémoire d'échange (gratuit), soit passer à une machine plus grande.

### 2. Ordre optimal avec heures imposées (4 j)
La tournée est réordonnée en respectant les heures imposées et les créneaux (matin, midi, après-midi, soir).
- Les passages placés à la main restent à leur place.
- Heure d'arrivée estimée sur chaque ligne, badge orange si une heure imposée risque d'être dépassée.

### 3. Recalcul en direct (1,5 j)
Boutons **« J'ai du retard »** (+10, +20, +30 min) et **« Urgence à insérer »**.
- Les heures prévues des passages suivants sont recalculées ; seuls les patients dont l'heure bouge de plus de 15 min sont prévenus (push, dans l'app ou e-mail).

### 4. Carte de la tournée (3 j)
Vue **liste ou carte** sur mobile et web : points numérotés dans l'ordre, couleur selon l'état, tracé de l'itinéraire, position de l'infirmier.
- Toucher un point ouvre la fiche du passage.

### 5. Choix de l'application GPS (1 j)
Réglage **Waze, Google Maps ou Plans**, enregistré et utilisé partout où l'on lance la navigation (mobile et web).

### 6. Statuts « sur place » et « reporté » (1,5 j)
Boutons **En route, Sur place, Fait, Reporter, Rouvrir**.
- « Reporter » demande un motif (patient absent, hospitalisé, refus, autre).
- Statut partagé avec le binôme.

### 7. Fiche d'accès au domicile (2 j)
Digicode, étage, boîte à clés, consignes, par patient.
- Données chiffrées, visibles **seulement par l'infirmier et ses binômes**, chaque consultation est journalisée.
- Affichée en haut de la fiche du passage.

### 8. Transmissions (1 j)
Note de transmission **en texte** dans la fiche du passage, visible par le binôme (mobile et web).

### 9. Km, temps et exports (2,5 j)
Récapitulatif **du jour, de la semaine et du mois** : km, temps de route, temps sur place, nombre de passages.
- Export **PDF et CSV**.

### 10. Rappels de fin de tournée (1,5 j)
- Résumé du matin : nombre de passages, premier passage.
- Rappel 10 min avant une heure imposée.
- Clôture de la journée : liste de ce qui reste (soins non cochés, passages sans statut).

### 11. Échéances d'ordonnance (1,5 j)
Alerte **7 jours et 2 jours** avant la fin d'une ordonnance, avec un bouton **« Demander le renouvellement »** (message au prescripteur via la messagerie Cary ou par e-mail).

### 12. Rappel la veille et réponses du patient (2 j)
La veille, le patient reçoit un rappel avec trois boutons : **« OK »**, **« Je serai absent »**, **« Autre horaire »**.
- « Je serai absent » met à jour la tournée de l'infirmier.
- Vérifier que la notification au patient part réellement lors d'un changement d'heure.

### 13. Mode hors ligne (3 j)
Tournée du jour et fiches des passages consultables **en lecture seule** sans réseau.
- Bandeau « Hors ligne » ; mise à jour automatique au retour du réseau.

### 14. Tests et déploiement (5 j)
- Tests automatiques serveur, mobile et web pour chaque fonctionnalité, scénario de bout en bout sur l'émulateur.
- Recette par une infirmière sur une journée de test.
- Mise en ligne du serveur et du site, installation du moteur de routes, puis build et envoi aux stores.
