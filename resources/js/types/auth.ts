export type User = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'staff' | string;
};

export type Auth = {
    user: User | null;
};
