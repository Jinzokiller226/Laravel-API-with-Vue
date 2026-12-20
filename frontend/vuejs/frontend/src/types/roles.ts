export interface Roles{
    id: number;
    name: string;
    branch_id:string;

    permission:string; 
     created_by: number;
}

export interface RolesPayload{
   
    name: string;
    branch_id:string;
    permission:string; 
    created_by:number;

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