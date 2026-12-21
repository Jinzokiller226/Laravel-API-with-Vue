import api from '../api';
import type {
  ApiResponse,
  Appointment,
  AppointmentFilters,
  AppointmentPayload,
  PaginatedResponse,
} from '@/types/PatientModule/appointment';

export const appointmentService = {
  async getAll(filters: AppointmentFilters = {}): Promise<PaginatedResponse<Appointment>> {
    const params: Record<string, string | number> = {};

    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params[key] = value as string | number;
      }
    });

    const response = await api.get<PaginatedResponse<Appointment>>('/appointments',{ params  } );
    console.log(response.data);
    
    return response.data;
  },

  async getById(id: number): Promise<ApiResponse<Appointment>> {
    const response = await api.get<ApiResponse<Appointment>>(`/appointments/${id}`);
    return response.data;
  },

  async create(payload: AppointmentPayload): Promise<ApiResponse<Appointment>> {
    const response = await api.post<ApiResponse<Appointment>>('/appointments', payload);
    return response.data;
  },

  async update(
    id: number,
    payload: Partial<AppointmentPayload>
  ): Promise<ApiResponse<Appointment>> {
    const response = await api.put<ApiResponse<Appointment>>(`/appointments/${id}`, payload);
    return response.data;
  },

  async delete(id: number): Promise<void> {
    await api.delete(`/appointments/${id}`);
  },
};
