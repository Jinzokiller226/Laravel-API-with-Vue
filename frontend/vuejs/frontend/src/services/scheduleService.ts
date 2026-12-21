import api from './api';
import type {
  ApiResponse,
  PaginatedResponse,
  Schedule,
  ScheduleFilters,
  SchedulePayload,
} from '@/types/schedule';

export const scheduleService = {
  async getAll(filters: ScheduleFilters = {}): Promise<PaginatedResponse<Schedule>> {
    const params: Record<string, string | number> = {};

    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params[key] = value as string | number;
      }
    });

    const response = await api.get<PaginatedResponse<Schedule>>('/schedules', { params });
    return response.data;
  },

  async getById(id: number): Promise<ApiResponse<Schedule>> {
    const response = await api.get<ApiResponse<Schedule>>(`/schedules/${id}`);
    return response.data;
  },

  async create(payload: SchedulePayload): Promise<ApiResponse<Schedule>> {
    const response = await api.post<ApiResponse<Schedule>>('/schedules', payload);
    return response.data;
  },

  async update(
    id: number,
    payload: Partial<SchedulePayload>
  ): Promise<ApiResponse<Schedule>> {
    const response = await api.put<ApiResponse<Schedule>>(`/schedules/${id}`, payload);
    return response.data;
  },

  async delete(id: number): Promise<void> {
    await api.delete(`/schedules/${id}`);
  },
};
