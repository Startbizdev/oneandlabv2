import { api } from '@/api/client';
import type {
  CreatePharmacyOrderPayload,
  PharmacyCatalogItem,
  PharmacyPublicProfile,
  PharmacyModuleUiFlags,
  PharmacyOrder,
  PharmacyOrderMessage,
  PharmacyOrderStatus,
} from '@oneandlab/shared-types';

export type PharmacyOrderMessagesResponse = {
  messages: PharmacyOrderMessage[];
  can_post: boolean;
};

export async function fetchPharmacyModuleFlags() {
  return api.get<PharmacyModuleUiFlags>('/pharmacy-module/config');
}

export async function fetchPharmacyCatalog(params: {
  postal_code?: string;
  fulfillment_mode?: string;
  patient_id?: string;
  /** Pharmacie du QR : renvoyée même si le code postal l'exclurait. */
  include_id?: string;
}) {
  const q = new URLSearchParams();
  if (params.postal_code?.trim()) q.set('postal_code', params.postal_code.trim());
  if (params.fulfillment_mode?.trim()) q.set('fulfillment_mode', params.fulfillment_mode.trim());
  if (params.patient_id?.trim()) q.set('patient_id', params.patient_id.trim());
  if (params.include_id?.trim()) q.set('include_id', params.include_id.trim());
  const suffix = q.toString() ? `?${q.toString()}` : '';
  return api.get<PharmacyCatalogItem[]>(`/pharmacies${suffix}`);
}

export async function fetchPharmacyPublicProfile(pharmacyId: string) {
  const res = await api.get<PharmacyPublicProfile>(`/pharmacies/${encodeURIComponent(pharmacyId)}`);
  if (!res.success || !res.data) throw new Error(res.error ?? 'Pharmacie introuvable');
  return res.data;
}

export async function fetchPharmacyFavoriteIds() {
  return api.get<{ pharmacy_ids: string[] }>('/pharmacy-favorites');
}

export async function addPharmacyFavorite(pharmacyId: string) {
  return api.put<unknown>(`/pharmacy-favorites/${encodeURIComponent(pharmacyId)}`);
}

export async function removePharmacyFavorite(pharmacyId: string) {
  return api.delete<unknown>(`/pharmacy-favorites/${encodeURIComponent(pharmacyId)}`);
}

export async function fetchPharmacyOrders(
  scope: 'sent' | 'received' | 'patient' = 'sent',
  segment?: 'active' | 'history',
) {
  const params = new URLSearchParams({ scope });
  if (segment) params.set('segment', segment);
  return api.get<PharmacyOrder[]>(`/pharmacy-orders?${params.toString()}`);
}

export type PatientFileOrdersPage = { orders: PharmacyOrder[]; page: number; pages: number; total: number };

/** Commandes d'un dossier patient vues depuis sa fiche (soignant ou pharmacie partie à la commande), récentes d'abord. */
export async function fetchPatientFilePharmacyOrders(
  patientId: string,
  page = 1,
  limit = 20,
): Promise<PatientFileOrdersPage> {
  const params = new URLSearchParams({
    scope: 'patient_file',
    patient_id: patientId,
    page: String(page),
    limit: String(limit),
  });
  const res = await api.get<PharmacyOrder[]>(`/pharmacy-orders?${params.toString()}`);
  if (!res.success || !Array.isArray(res.data)) {
    throw new Error(res.error ?? 'Commandes indisponibles');
  }
  const p = res.pagination as { page?: number; pages?: number; total?: number } | undefined;
  return { orders: res.data, page: p?.page ?? page, pages: p?.pages ?? 1, total: p?.total ?? res.data.length };
}

export async function fetchPharmacyOrder(orderId: string) {
  return api.get<PharmacyOrder>(`/pharmacy-orders/${encodeURIComponent(orderId)}`);
}

export async function createPharmacyOrder(payload: CreatePharmacyOrderPayload) {
  return api.post<PharmacyOrder>('/pharmacy-orders', payload);
}

export async function updatePharmacyOrderStatus(
  orderId: string,
  status: PharmacyOrderStatus,
  patch?: { pharmacy_note?: string | null; rejection_reason?: string | null },
) {
  return api.patch<PharmacyOrder>(`/pharmacy-orders/${encodeURIComponent(orderId)}`, {
    status,
    ...patch,
  });
}

export async function attachPharmacyOrderPrescriptions(orderId: string, documentIds: string[]) {
  return api.post<PharmacyOrder>(`/pharmacy-orders/${encodeURIComponent(orderId)}/prescriptions`, {
    document_ids: documentIds,
  });
}

export async function fetchPharmacyOrderMessages(orderId: string) {
  return api.get<PharmacyOrderMessagesResponse>(`/pharmacy-orders/${encodeURIComponent(orderId)}/messages`);
}

export async function postPharmacyOrderMessage(orderId: string, body: string) {
  return api.post<PharmacyOrderMessage>(`/pharmacy-orders/${encodeURIComponent(orderId)}/messages`, { body });
}
