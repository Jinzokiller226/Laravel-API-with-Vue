export type { ApiResponse, PaginatedResponse } from './patientinfo';

export type AppointmentStatus =
  | 'scheduled'
  | 'confirmed'
  | 'completed'
  | 'cancelled'
  | 'no_show';

export interface Appointment {
  id: number;
  branch_id: number | null;
  branch_name?: string | null;
  patient_id: number | null;
  patient_name?: string | null;
  doctor_id: number | null;
  doctor_name?: string | null;
  appointment_number: string;
  appointment_date: string; // YYYY-MM-DD
  start_time: string; // HH:mm
  end_time: string; // HH:mm
  appointment_type: string;
  status: AppointmentStatus;
  notes: string;
  created_by: number | null;
}

export interface AppointmentPayload {
  branch_id: number | null;
  patient_id: number | null;
  doctor_id: number | null;
  appointment_number?: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  appointment_type: string;
  status: AppointmentStatus;
  notes?: string;
  created_by?: number | null;
}

export interface AppointmentFilters {
  search?: string;
  status?: AppointmentStatus | '';
  branch_id?: number | string | '';
  doctor_id?: number | string | '';
  patient_id?: number | string | '';
  month?: number;
  year?: number;
  start_date?: string;
  end_date?: string;
  per_page?: number;
  page?: number;
}
