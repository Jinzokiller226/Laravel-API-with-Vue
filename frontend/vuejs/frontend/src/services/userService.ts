import api from './api';
import type {ApiResponse, PaginatedResponse, Users, UsersPayload} from '../types/user';


export const usersService ={
    async getAll(page = 1, search =''): Promise<PaginatedResponse<Users>> {
        const response = await api.get<PaginatedResponse<Users>>(`/users`, {
            params: { page,
                ...(search ? {search} : {}),

             },
        });
        return response.data;
    },

    async getById(id: number): Promise<ApiResponse<Users>> {
        const response = await api.get<ApiResponse<Users>>(`/users/${id}`);
        return response.data;
    },

    async create(payload: UsersPayload): Promise<ApiResponse<Users>> {
        const response = await api.post<ApiResponse<Users>>(`/users`, payload);
        return response.data;
    },

    async update(id: number, payload: UsersPayload): Promise<ApiResponse<Users>> {
        // console.log('Updating user with ID:', id, 'and payload:', payload);
        const response = await api.put<ApiResponse<Users>>(`/users/${id}`, payload);    
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/users/${id}`);
    }
}