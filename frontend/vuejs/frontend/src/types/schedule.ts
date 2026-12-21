export type { ApiResponse, PaginatedResponse } from './PatientModule/patientinfo';

export type ScheduleStatus = 'available' | 'booked' | 'blocked' | 'cancelled';

export interface Schedule {
  id: number;
  doctor_id: number | null;
  doctor_name?: string | null;
  branch_id: number | null;
  branch_name?: string | null;
  schedule_date: string; // YYYY-MM-DD
  start_time: string; // HH:mm
  end_time: string; // HH:mm
  status: ScheduleStatus;
  notes: string;
  created_by: number | null;
}

export interface SchedulePayload {
  doctor_id: number | null;
  branch_id: number | null;
  schedule_date: string;
  start_time: string;
  end_time: string;
  status: ScheduleStatus;
  notes?: string;
  created_by?: number | null;
}

export interface ScheduleFilters {
  search?: string;
  status?: ScheduleStatus | '';
  doctor_id?: number | string | '';
  branch_id?: number | string | '';
  month?: number;
  year?: number;
  start_date?: string;
  end_date?: string;
  per_page?: number;
  page?: number;
}
