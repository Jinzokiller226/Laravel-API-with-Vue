export interface Doctors{
    id: number;
    doctor_name: string;
    doctor_email: string;
    doctor_phone: string;
    branch_id: number;
    branch_desc: string;
    is_active: string;
    created_by: number;
}

export interface DoctorsPayload{
   
    doctor_name: string;
    doctor_email: string;
    doctor_phone: string;
    branch_id: number;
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