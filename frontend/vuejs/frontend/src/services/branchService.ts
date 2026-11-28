import api from './api';
import type {ApiResponse, PaginatedResponse, Branches, BranchesPayload} from '../types/branches';

export const branchesService ={
    async getAll(page = 1, search =''): Promise<PaginatedResponse<Branches>> {
        const response = await api.get<PaginatedResponse<Branches>>(`/branches`, {
            params: { page,
                ...(search ? {search} : {}),

             },
        });
        return response.data;
    },

    async getById(id: number): Promise<ApiResponse<Branches>> {
        const response = await api.get<ApiResponse<Branches>>(`/branches/${id}`);
        return response.data;
    },

    async create(payload: BranchesPayload): Promise<ApiResponse<Branches>> {
        const response = await api.post<ApiResponse<Branches>>(`/branches`, payload);
        return response.data;
    },

    async update(id: number, payload: BranchesPayload): Promise<ApiResponse<Branches>> {
        // console.log('Updating role with ID:', id, 'and payload:', payload);
        const response = await api.put<ApiResponse<Branches>>(`/branches/${id}`, payload);    
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/branches/${id}`);
    }
}