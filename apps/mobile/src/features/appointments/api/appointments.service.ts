import { appointmentsPendingOffersQuery } from '@oneandlab/shared-api';
import type { Appointment, AppointmentListFilters } from '@oneandlab/shared-types';
import { api, apiRequest } from '@/api/client';

export function buildAppointmentsQuery(filters: AppointmentListFilters): string {
  const qs = new URLSearchParams();
  if (filters.status) qs.set('status', String(filters.status));
  if (filters.type) qs.set('type', filters.type);
  if (filters.page) qs.set('page', String(filters.page));
  if (filters.limit) qs.set('limit', String(filters.limit));
  if (filters.patient_id) qs.set('patient_id', filters.patient_id);
  if (filters.nurse_tab) qs.set('nurse_tab', filters.nurse_tab);
  if (filters.nurse_segment) qs.set('nurse_segment', filters.nurse_segment);
  if (filters.date_from) qs.set('date_from', filters.date_from);
  if (filters.date_to) qs.set('date_to', filters.date_to);
  if (filters.assigned_only) qs.set('assigned_only', '1');
  if (filters.preleveur_segment) qs.set('preleveur_segment', filters.preleveur_segment);
  if (filters.patient_period) qs.set('patient_period', filters.patient_period);
  if (filters.q?.trim()) qs.set('q', filters.q.trim());
  if (filters.cursor != null) qs.set('cursor', String(filters.cursor));
  return `/appointments?${qs.toString()}`;
}

export async function fetchAppointments(filters: AppointmentListFilters) {
  return api.get<Appointment[]>(buildAppointmentsQuery(filters));
}

export type AppointmentsPagination = {
  page: number;
  limit: number;
  total: number;
  pages: number;
  has_more: boolean;
  /** Recherche (`q`) : position de reprise pour la page suivante. */
  next_cursor?: number;
};

export async function fetchAppointmentsPaginated(
  filters: AppointmentListFilters,
): Promise<{ appointments: Appointment[]; pagination: AppointmentsPagination }> {
  const res = await api.get<Appointment[]>(buildAppointmentsQuery(filters));
  if (!res.success || !Array.isArray(res.data)) {
    throw new Error(res.error ?? 'Erreur chargement RDV');
  }
  const p = res.pagination as
    | {
        page?: number;
        limit?: number;
        total?: number;
        pages?: number;
        total_pages?: number;
        has_more?: boolean;
        next_cursor?: number;
      }
    | undefined;
  const page = p?.page ?? filters.page ?? 1;
  const limit = p?.limit ?? filters.limit ?? 20;
  const total = p?.total ?? res.data?.length ?? 0;
  const pages = p?.pages ?? p?.total_pages ?? (limit > 0 ? Math.ceil(total / limit) : 1);
  const has_more = p?.has_more ?? page < pages;
  return {
    appointments: res.data ?? [],
    pagination: { page, limit, total, pages, has_more, next_cursor: p?.next_cursor },
  };
}

/** Calendar windows must include all pages: the server caps a page at 50 visits. */
export async function fetchCalendarAppointments(filters: AppointmentListFilters): Promise<Appointment[]> {
  const appointments: Appointment[] = [];
  const ids = new Set<string>();
  for (let page = 1; ; page++) {
    const result = await fetchAppointmentsPaginated({ ...filters, page, limit: 50 });
    const before = appointments.length;
    for (const appointment of result.appointments) {
      if (!ids.has(appointment.id)) { ids.add(appointment.id); appointments.push(appointment); }
    }
    if (!result.pagination.has_more && result.pagination.pages <= page) return appointments;
    if (appointments.length === before) throw new Error('Le calendrier complet n’a pas pu être chargé. Réessayez.');
  }
}

export async function fetchPendingOffers(role: string) {
  return api.get<Appointment[]>(appointmentsPendingOffersQuery(role));
}

/** `shareToken` : lien partagé (WhatsApp) — donne l'accès à la demande et l'ajoute aux offres de l'infirmier. */
export async function fetchAppointment(id: string, opts?: { includeBatch?: boolean; shareToken?: string | null }) {
  const params = new URLSearchParams();
  if (opts?.includeBatch) params.set('include', 'batch');
  if (opts?.shareToken) params.set('share_token', opts.shareToken);
  const q = params.toString();
  return api.get<Appointment>(`/appointments/${id}${q ? `?${q}` : ''}`);
}

export async function updateAppointment(id: string, body: Record<string, unknown>) {
  return api.put<Appointment>(`/appointments/${id}`, body);
}

export async function snoozeOfferAppointment(appointmentId: string, minutes?: number) {
  const body = minutes != null ? { minutes } : {};
  return api.post<{ modal_snoozed_until?: string; modal_ack_at?: string }>(
    `/appointments/${appointmentId}/offer/snooze`,
    body,
  );
}

export async function createAppointment(body: Record<string, unknown>) {
  return apiRequest<Appointment>('/appointments', { method: 'POST', body, timeout: 90_000 });
}

export async function fetchCategories(type?: string) {
  const q = type ? `?type=${type}` : '';
  return api.get<unknown[]>(`/categories${q}`);
}
