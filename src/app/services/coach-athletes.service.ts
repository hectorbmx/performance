import { Injectable } from '@angular/core';
import { ApiService } from './api.service';

export interface CoachAthleteMembershipDTO {
  id: number;
  plan_name: string;
  price?: number;
  status: string;
  billing_status: string;
  starts_at: string | null;
  ends_at: string | null;
}

export interface CoachAthleteDTO {
  id: number;
  first_name: string;
  last_name: string | null;
  full_name: string;
  email: string | null;
  phone: string | null;
  avatar_url?: string | null;
  is_active: boolean;
  app_account: null | {
    id: number;
    email: string;
    is_active: boolean;
    activated_at: string | null;
  };
  active_membership: CoachAthleteMembershipDTO | null;
  future_membership: CoachAthleteMembershipDTO | null;
  latest_membership?: CoachAthleteMembershipDTO | null;
}

export interface CoachAthletePayload {
  first_name: string;
  last_name?: string | null;
  email?: string | null;
  phone?: string | null;
  is_active: boolean;
}

export interface CoachAthletePlanAssignmentPayload {
  coach_client_plan_id: number;
  reminder_days_before?: number | null;
  grace_days?: number | null;
}

export interface CoachAthletePaymentPayload {
  amount: number | null;
  discount: number | null;
  payment_method: string;
  payment_date: string;
  notes: string;
}

export interface CoachAthleteStoreResult {
  athlete: CoachAthleteDTO;
  message: string | null;
  setup_password_url: string | null;
}

export interface CoachAthleteTrainingDTO {
  assignment_id: number;
  status: string;
  status_label: string;
  scheduled_for: string | null;
  training: null | {
    id: number;
    title: string;
    duration_minutes: number | null;
    level: string;
    goal: string | null;
    type: string | null;
    sections_count: number;
  };
}

export interface CoachAthleteTrainingSummary {
  scheduled: number;
  completed: number;
}

export interface CoachAthleteTrainingRecordsDTO {
  assignment: {
    id: number;
    status: string;
    scheduled_for: string | null;
    completed_at: string | null;
  };
  training: { id: number; title: string };
  sections: Array<{
    id: number;
    name: string;
    result: { value: any; unit: string | null; notes: string | null; recorded_at: string | null } | null;
    lifting_blocks: Array<{
      exercise_name: string;
      rows: Array<{
        percentage: number | null;
        reps: number;
        sets: number;
        rest_seconds: number | null;
        set_statuses: Array<{
          actual_rest_seconds: number | null;
          set_number: number;
          status: string | null;
          actual_reps: number | null;
          failure_reason: string | null;
          notes: string | null;
        }>;
      }>;
    }>;
  }>;
}

@Injectable({ providedIn: 'root' })
export class CoachAthletesService {
  constructor(private api: ApiService) {}

  async index(params?: { q?: string }): Promise<CoachAthleteDTO[]> {
    const res = await this.api.get<any>('coach/clients', params);
    return res?.data?.data ?? res?.data ?? [];
  }

  async show(id: number): Promise<CoachAthleteDTO> {
    const res = await this.api.get<any>(`coach/clients/${id}`);
    return res.data;
  }

  async assignPlan(id: number, payload: CoachAthletePlanAssignmentPayload): Promise<CoachAthleteMembershipDTO> {
    const res = await this.api.post<any>(`coach/clients/${id}/memberships`, payload);
    return {
      id: res.data.id,
      plan_name: res.data.plan?.name ?? '',
      status: res.data.status,
      billing_status: res.data.billing_status,
      starts_at: res.data.starts_at ?? null,
      ends_at: res.data.ends_at ?? null,
    };
  }

  async trainings(id: number): Promise<CoachAthleteTrainingDTO[]> {
    return (await this.trainingsWithSummary(id)).items;
  }

  async recordPayment(clientId: number, membershipId: number, payload: CoachAthletePaymentPayload): Promise<string> {
    const res = await this.api.post<{ message: string }>(
      `coach/clients/${clientId}/memberships/${membershipId}/payments`,
      payload,
    );
    return res.message;
  }

  async trainingsWithSummary(id: number, page = 1, perPage = 25): Promise<{
    nextPage: number | null;
    items: CoachAthleteTrainingDTO[];
    summary: CoachAthleteTrainingSummary | null;
  }> {
    const res = await this.api.get<any>(`coach/clients/${id}/trainings`, { page, per_page: perPage });
    return {
      items: res?.data?.data ?? res?.data ?? [],
      summary: res?.summary ?? null,
      nextPage: page < Number(res?.data?.last_page) ? page + 1 : null,
    };
  }

  async trainingRecords(clientId: number, assignmentId: number): Promise<CoachAthleteTrainingRecordsDTO> {
    const res = await this.api.get<any>(`coach/clients/${clientId}/trainings/${assignmentId}/records`);
    return res.data;
  }

  async store(payload: CoachAthletePayload): Promise<CoachAthleteStoreResult> {
    const res = await this.api.post<any>('coach/clients', this.cleanPayload(payload));
    return {
      athlete: res.data,
      message: res.message ?? null,
      setup_password_url: res.setup_password_url ?? null,
    };
  }

  async update(id: number, payload: CoachAthletePayload): Promise<CoachAthleteDTO> {
    const res = await this.api.put<any>(`coach/clients/${id}`, this.cleanPayload(payload));
    return res.data;
  }

  private cleanPayload(payload: CoachAthletePayload): CoachAthletePayload {
    return {
      first_name: payload.first_name.trim(),
      last_name: payload.last_name?.trim() || null,
      email: payload.email?.trim() || null,
      phone: payload.phone?.trim() || null,
      is_active: payload.is_active,
    };
  }
}
