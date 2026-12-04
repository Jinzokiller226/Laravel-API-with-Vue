import api from './api';
import type {ApiResponse, PaginatedResponse, Doctors, DoctorsPayload} from '../types/doctors';

export const doctorsService ={
    async getAll(page = 1, search =''): Promise<PaginatedResponse<Doctors>> {
        const response = await api.get<PaginatedResponse<Doctors>>(`/doctors`, {
            params: { page,
                ...(search ? {search} : {}),

             },
        });
        return response.data;
    },

    async getById(id: number): Promise<ApiResponse<Doctors>> {
        const response = await api.get<ApiResponse<Doctors>>(`/doctors/${id}`);
        return response.data;
    },

    async create(payload: DoctorsPayload): Promise<ApiResponse<Doctors>> {
        const response = await api.post<ApiResponse<Doctors>>(`/doctors`, payload);
        return response.data;
    },

    async update(id: number, payload: DoctorsPayload): Promise<ApiResponse<Doctors>> {
        // console.log('Updating doctor with ID:', id, 'and payload:', payload);
        const response = await api.put<ApiResponse<Doctors>>(`/doctors/${id}`, payload);    
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/doctors/${id}`);
    }
}