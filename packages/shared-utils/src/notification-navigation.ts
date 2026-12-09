/**
 * Routage notifications — intent partagé web / mobile (sans chemins plateforme).
 */

export type NotificationNavIntent =
  | { kind: 'none' }
  | { kind: 'results' }
  | { kind: 'reviews'; reviewId?: string; appointmentId?: string }
  | { kind: 'appointments_list' }
  | {
      kind: 'appointment';
      appointmentId: string;
      conversation?: boolean;
      messageId?: string;
      review?: boolean;
      careGallery?: boolean;
      carePhotoId?: string;
      /** Infirmier / labo / sous-compte : ouvrir la modale offre si éligible. */
      pendingModal?: boolean;
    }
  | {
      kind: 'pharmacy_order';
      orderId: string;
      messageId?: string;
      /** Vue du destinataire : officine (`received`) ou demandeur (`sent`) ; absent si inconnu. */
      side?: PharmacyOrderNotificationSide;
    }
  /** Infirmier / pro : fil des transmissions du dossier patient. */
  | { kind: 'patient_transmissions'; patientId: string }
  /** Infirmier : série de passages partagée par un confrère. */
  | { kind: 'passage_series'; seriesId: string; date?: string }
  /** Infirmier : tournée du jour indiqué (remplacement sur une période). */
  | { kind: 'nurse_tour'; date?: string }
  /**
   * Professionnel : fiche partagée ou demande d'avis (reçue, refusée, réponse, clôture).
   * `conversation` : nouveau message dans la discussion entre les deux professionnels.
   */
  | { kind: 'patient_share'; shareId: string; conversation?: boolean }
  /** Administrateur : inscriptions à valider (invité via un partage). */
  | { kind: 'admin_registrations' };

export type PharmacyOrderNotificationSide = 'received' | 'sent';

const TRANSMISSION_NOTIF_TYPES = new Set(['patient_transmission', 'patient_transmission_for_doctor']);

const PATIENT_SHARE_NOTIF_TYPES = new Set([
  'patient_share_received',
  'patient_share_declined',
  'patient_share_message',
  'opinion_request_received',
  'opinion_request_answered',
  'opinion_request_closed',
]);
/** Le partageur peut être préleveur ; seuls médecins / pros et infirmiers reçoivent un partage. */
const PATIENT_SHARE_ROLES = new Set(['nurse', 'pro', 'preleveur']);

const PHARMACY_RECEIVED_NOTIF_TYPES = new Set(['pharmacy_order_created', 'pharmacy_order_prescriptions_added']);

const PHARMACY_SENT_NOTIF_TYPES = new Set([
  'pharmacy_order_accepted',
  'pharmacy_order_refused',
  'pharmacy_order_complement_requested',
  'pharmacy_order_completed',
]);

/** `pharmacy_order_side` (backend) prime ; le type couvre les notifications envoyées avant son ajout. */
function pharmacyOrderSide(
  type: string,
  data: Record<string, unknown>,
): PharmacyOrderNotificationSide | undefined {
  if (data.pharmacy_order_side === 'received' || data.pharmacy_order_side === 'sent') {
    return data.pharmacy_order_side;
  }
  if (PHARMACY_RECEIVED_NOTIF_TYPES.has(type)) return 'received';
  if (PHARMACY_SENT_NOTIF_TYPES.has(type)) return 'sent';
  return undefined;
}

export type NotificationNavInput = {
  type?: string | null;
  appointment_id?: string | null;
  data?: unknown;
};

export function parseNotificationData(raw: unknown): Record<string, unknown> {
  if (!raw) return {};
  if (typeof raw === 'string') {
    try {
      const parsed = JSON.parse(raw) as Record<string, unknown>;
      return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
      return {};
    }
  }
  return typeof raw === 'object' ? (raw as Record<string, unknown>) : {};
}

export function getNotificationAppointmentId(
  notif: NotificationNavInput,
  data: Record<string, unknown>,
): string | null {
  const id = notif.appointment_id ?? data.appointment_id ?? data.appointmentId;
  return id != null && String(id).trim() !== '' ? String(id) : null;
}

function nonEmptyString(value: unknown): string | null {
  return value != null && String(value).trim() !== '' ? String(value).trim() : null;
}

function isoDay(value: unknown): string | null {
  const day = nonEmptyString(value)?.slice(0, 10) ?? null;
  return day && /^\d{4}-\d{2}-\d{2}$/.test(day) ? day : null;
}

function messageId(data: Record<string, unknown>): string | null {
  const id = data.message_id ?? data.messageId;
  return id != null && String(id).trim() !== '' ? String(id) : null;
}

/** true si la notification peut mener à une page ou une action (hors « marquer lu »). */
export function notificationIsNavigable(
  notif: NotificationNavInput,
  role: string | undefined,
): boolean {
  return resolveNotificationNavIntent(notif, role).kind !== 'none';
}

export function resolveNotificationNavIntent(
  notif: NotificationNavInput,
  role: string | undefined,
): NotificationNavIntent {
  const type = String(notif.type ?? '').trim();
  const data = parseNotificationData(notif.data);
  const aptId = getNotificationAppointmentId(notif, data);
  const conversationMessageId = messageId(data);

  if (
    type === 'share_link_appointment_taken' ||
    data.no_navigate === true ||
    data.no_navigate === 'true'
  ) {
    return { kind: 'none' };
  }

  if (PATIENT_SHARE_NOTIF_TYPES.has(type)) {
    const shareId = data.share_id != null ? String(data.share_id).trim() : '';
    if (!shareId || !PATIENT_SHARE_ROLES.has(String(role))) return { kind: 'none' };
    return type === 'patient_share_message'
      ? { kind: 'patient_share', shareId, conversation: true }
      : { kind: 'patient_share', shareId };
  }

  if (type === 'registration_invited_via_share') {
    return role === 'super_admin' ? { kind: 'admin_registrations' } : { kind: 'none' };
  }

  const pharmacyOrderId =
    data.pharmacy_order_id != null && String(data.pharmacy_order_id).trim() !== ''
      ? String(data.pharmacy_order_id)
      : null;
  if (
    pharmacyOrderId &&
    (type.startsWith('pharmacy_order_') || type === 'pharmacy_order_message')
  ) {
    if (role === 'nurse' || role === 'pro' || role === 'patient' || role === 'super_admin') {
      const side = pharmacyOrderSide(type, data);
      return {
        kind: 'pharmacy_order',
        orderId: pharmacyOrderId,
        ...(type === 'pharmacy_order_message' && conversationMessageId
          ? { messageId: conversationMessageId }
          : {}),
        ...(side ? { side } : {}),
      };
    }
    return { kind: 'none' };
  }

  if (type === 'nurse_collaboration_added') {
    if (role !== 'nurse') return { kind: 'none' };
    if (aptId) return { kind: 'appointment', appointmentId: aptId };
    const seriesId = nonEmptyString(data.passage_series_id);
    const date = isoDay(data.start_date);
    if (seriesId) return { kind: 'passage_series', seriesId, ...(date ? { date } : {}) };
    return { kind: 'nurse_tour', ...(date ? { date } : {}) };
  }

  if (TRANSMISSION_NOTIF_TYPES.has(type)) {
    const patientId = data.patient_id != null ? String(data.patient_id).trim() : '';
    return patientId && (role === 'nurse' || role === 'pro')
      ? { kind: 'patient_transmissions', patientId }
      : { kind: 'none' };
  }

  const isNewReview =
    type === 'new_review' ||
    type === 'new_review_on_pro_patient' ||
    Boolean(data.review_id);

  if (type === 'results_available' && (role === 'nurse' || role === 'pro')) {
    return { kind: 'results' };
  }

  if (
    aptId &&
    (type === 'care_gallery_photo' || type === 'care_gallery_comment') &&
    (role === 'pro' || role === 'nurse')
  ) {
    const photoId = data.photo_id != null ? String(data.photo_id).trim() : '';
    return {
      kind: 'appointment',
      appointmentId: aptId,
      careGallery: true,
      ...(photoId ? { carePhotoId: photoId } : {}),
    };
  }

  // Le patient est envoyé vers la galerie du rendez-vous plus bas ; les autres rôles n'ont pas de galerie.
  if ((type === 'care_gallery_photo' || type === 'care_gallery_comment') && role !== 'patient') {
    return { kind: 'none' };
  }

  if (isNewReview && role === 'pro' && aptId) {
    return { kind: 'appointment', appointmentId: aptId, review: true };
  }

  if (isNewReview && (role === 'nurse' || role === 'lab' || role === 'subaccount')) {
    const reviewId = data.review_id != null ? String(data.review_id) : undefined;
    return {
      kind: 'reviews',
      reviewId,
      appointmentId: aptId ?? undefined,
    };
  }

  if (aptId && type === 'conversation_message') {
    if (
      role === 'pro' ||
      role === 'nurse' ||
      role === 'lab' ||
      role === 'subaccount' ||
      role === 'preleveur' ||
      role === 'patient'
    ) {
      return {
        kind: 'appointment',
        appointmentId: aptId,
        conversation: true,
        ...(conversationMessageId ? { messageId: conversationMessageId } : {}),
      };
    }
    return { kind: 'none' };
  }

  if (aptId && type === 'appointment_request_sent') {
    if (role === 'pro' || role === 'nurse' || role === 'subaccount' || role === 'lab') {
      return { kind: 'appointment', appointmentId: aptId };
    }
    return { kind: 'none' };
  }

  if (role === 'patient') {
    if (type === 'results_ready' || type === 'results_available') {
      return { kind: 'results' };
    }
    if (aptId && (type === 'care_gallery_photo' || type === 'care_gallery_comment')) {
      const photoId = data.photo_id != null ? String(data.photo_id).trim() : '';
      return {
        kind: 'appointment',
        appointmentId: aptId,
        careGallery: true,
        ...(photoId ? { carePhotoId: photoId } : {}),
      };
    }
    if (aptId) {
      return { kind: 'appointment', appointmentId: aptId };
    }
    return { kind: 'none' };
  }

  if (
    aptId &&
    type === 'appointment_redispatched' &&
    role &&
    ['nurse', 'lab', 'subaccount'].includes(role)
  ) {
    return { kind: 'appointments_list' };
  }

  if (aptId && role === 'pro') {
    return { kind: 'appointment', appointmentId: aptId };
  }

  if (aptId && ['nurse', 'lab', 'subaccount'].includes(role ?? '')) {
    return { kind: 'appointment', appointmentId: aptId, pendingModal: true };
  }

  if (aptId && role === 'preleveur') {
    return { kind: 'appointment', appointmentId: aptId };
  }

  if (aptId && role === 'super_admin') {
    return { kind: 'appointment', appointmentId: aptId };
  }

  if (aptId) {
    return { kind: 'appointment', appointmentId: aptId };
  }

  return { kind: 'none' };
}
