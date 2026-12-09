import type { Href } from 'expo-router';
import type { PatientShareContent } from '@oneandlab/shared-constants';

export function patientShareHref(shareId: string): Href {
  return { pathname: '/profile/partages/[id]', params: { id: shareId } } as Href;
}

/** Discussion entre les deux professionnels d'un partage (messagerie existante, fil du partage). */
export function patientShareDiscussionHref(shareId: string): Href {
  return { pathname: '/profile/partages/[id]/discussion', params: { id: shareId } } as Href;
}

/**
 * Fiche partagée active, vue par son destinataire infirmier ou médecin : il arrive directement
 * sur la fiche du patient (dans « Mes patients »). Null sinon (partageur, demande d'avis, partage clos).
 */
export function sharedPatientFileId(content: PatientShareContent, role: string | undefined): string | null {
  if (role !== 'pro' && role !== 'nurse') return null;
  if (content.is_sharer || content.kind !== 'record' || content.share.state !== 'active') return null;
  return content.patient_dossier_id ?? null;
}
