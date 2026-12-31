export type InstituteContact = {
    website: string;
    registration_status: string;
    phone: string;
    email: string;
    address: string;
    instagram: string;
    facebook: string;
};

export type ClassOffer = {
    format: 'group' | 'private';
    sessions_per_week: number;
    months: number;
    /** Rupiah per orang. */
    price: number;
};

export type ClassGroup = {
    code: string;
    hours: number | null;
    session_hours: number;
    offers: ClassOffer[];
};

export type NursingProgram = {
    assistant_salary: number;
    nurse_salary: number;
    leave_days: number;
};
