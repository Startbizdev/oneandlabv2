import type { QueryClient } from '@tanstack/react-query';
import { queryKeys } from '@/lib/query-keys';

type HubPage = { items: { patient_id?: string | null }[] };
type HubPages = { pages: HubPage[]; pageParams: unknown[] };

/** Patients dont le partage vient d'être refusé : masqués de la liste jusqu'au prochain chargement serveur. */
const declinedPatientIds = new Set<string>();
let staffListDirty = false;

/**
 * Partage refusé : le patient quitte tout de suite la liste « Patients ».
 * La liste peut ne pas être en cache (fiche ouverte depuis une notification) ou rester montée
 * sous la fiche sans se recharger : on retire l'entrée du cache, on la masque, et la liste
 * se recharge à son prochain affichage (`consumeStaffListRefresh`).
 */
export function dropPatientFromStaffList(qc: QueryClient, patientId: string): void {
  declinedPatientIds.add(patientId);
  staffListDirty = true;
  qc.setQueriesData<HubPages>({ queryKey: [...queryKeys.patients.all, 'hub-search', 'pages'] }, (data) =>
    data
      ? { ...data, pages: data.pages.map((p) => ({ ...p, items: p.items.filter((i) => i.patient_id !== patientId) })) }
      : data,
  );
  void qc.invalidateQueries({ queryKey: queryKeys.patients.all, refetchType: 'all' });
}

/** Vrai une seule fois après un refus : la liste doit se recharger. */
export function consumeStaffListRefresh(): boolean {
  const dirty = staffListDirty;
  staffListDirty = false;
  return dirty;
}

/** Filtre les patients refusés tant que le serveur n'a pas renvoyé une liste à jour. */
export function isDeclinedPatient(patientId: string | null | undefined): boolean {
  return !!patientId && declinedPatientIds.has(patientId);
}

/** Liste rechargée depuis le serveur : plus rien à masquer. */
export function clearDeclinedPatients(): void {
  declinedPatientIds.clear();
}
