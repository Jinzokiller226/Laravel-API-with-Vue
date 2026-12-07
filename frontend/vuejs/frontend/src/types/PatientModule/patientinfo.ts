export interface PatientInfo{
    id: number;
    patient_name: string;
    patient_email: string;
    patient_contact: string;
    patient_address: string;
    branch_id: number;
    is_active: string;
    created_by: number;
}

export interface PatientInfoPayload{
   
    patient_name: string;
    patient_email: string;
    patient_contact: string;
    patient_address: string;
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