export interface Users{
    id: number;
    name: string;
    email: string;
    is_active: string;
    role_id?: number | null;
    branch_id?: number | null;
    branch_name?: string | null;
    role_name?: string | null;
    created_by: number;
}

export interface UsersPayload{
   
    name: string;
    email: string;
    is_active: string;
    role_id: number | null;
    branch_id: number | null;
    created_by: number;
}

export interface ApiResponse<T> {
    data: T;
    
}

export interface PaginatedResponse<T> {
    data: T[];
   links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}