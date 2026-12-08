/**
 * Liste RDV infirmier — Mes demandes (`/nurse/demandes`) et Mes rendez-vous (`/nurse/appointments`)
 * passent par le même `AppointmentListPage` avec `basePath === '/nurse'`.
 *
 * Audit design (à garder alignés) :
 * - Grille : même nombre de colonnes aux mêmes breakpoints + même gap entre cartes.
 * - Carte : padding / gap alignés sur les cartes RDV patient (`px-4 py-2.5 sm:px-5 sm:py-3`, `gap-2`).
 * - Page : même rythme vertical toolbar → liste → pagination (évite « une page aérée, l’autre tassée »).
 */

/** Espacement entre les cartes (gouttière grille) */
export const NURSE_APPOINTMENT_LIST_GRID_GAP = 'gap-3';

/**
 * Grille des cartes RDV, identique pour tous les rôles : autant de colonnes de 17,5 rem minimum
 * que la largeur le permet (1 sur téléphone, 2 sur tablette, 3 ou 4 sur grand écran).
 */
export const NURSE_APPOINTMENT_LIST_GRID_COLS = 'grid-cols-[repeat(auto-fill,minmax(min(100%,17.5rem),1fr))]';

/** Bloc résultats (grille + pagination) : espacement interne */
export const NURSE_APPOINTMENT_LIST_RESULTS_STACK = 'space-y-8';

/** Racine page liste infirmier : espacement entre barre filtres et contenu */
export const NURSE_APPOINTMENT_LIST_PAGE_STACK = 'space-y-6';
