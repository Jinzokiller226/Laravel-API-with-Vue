import api from '../api';
import type {ApiResponse, PaginatedResponse, PatientInfo, PatientInfoPayload} from '@/types/PatientModule/patientinfo';

export const patientInfoService ={
    async getAll(page = 1, search =''): Promise<PaginatedResponse<PatientInfo>> {
        const response = await api.get<PaginatedResponse<PatientInfo>>(`/patient-info`, {
            params: { page,
                ...(search ? {search} : {}),

             },
        });
        return response.data;
    },

    async getById(id: number): Promise<ApiResponse<PatientInfo>> {
        const response = await api.get<ApiResponse<PatientInfo>>(`/patient-info/${id}`);
        return response.data;
    },

    async create(payload: PatientInfoPayload): Promise<ApiResponse<PatientInfo>> {
        const response = await api.post<ApiResponse<PatientInfo>>(`/patient-info`, payload);
        return response.data;
    },

    async update(id: number, payload: PatientInfoPayload): Promise<ApiResponse<PatientInfo>> {
        // console.log('Updating patient info with ID:', id, 'and payload:', payload);
        const response = await api.put<ApiResponse<PatientInfo>>(`/patient-info/${id}`, payload);    
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/patient-info/${id}`);
    }
}