export interface Branches{
    id: number;
    branch_name: string;
    branch_desc: string;
    is_active: string;
    created_by: number;
}

export interface BranchesPayload{
   
    branch_name: string;
    branch_desc: string;
    is_active: string;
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