export type Customer = {
    id: number;
    code: string | null;
    name: string;
    type: 'INDIVIDUAL' | 'COMPANY' | null;
    company_name: string | null;
    contact_name: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    tax_number: string | null;
    website: string | null;
    notes: string | null;
    status: string;
};
export type Contact = {
    id: number;
    name: string;
    position: string | null;
    phone: string | null;
    email: string | null;
    notes: string | null;
    is_primary: boolean;
    status: string;
};
