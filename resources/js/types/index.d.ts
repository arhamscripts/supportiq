import { Config } from 'ziggy-js';

/** Mirrors App\Enums\Role. */
export type Role = 'customer' | 'agent' | 'admin';

export interface User {
    id: number;
    name: string;
    email: string;
    role: Role;
    is_active: boolean;
    email_verified_at?: string;
    profile_photo_url: string | undefined;
    two_factor_confirmed_at: string | null;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    flash: {
        success: string | null;
        error: string | null;
    };
    ziggy: Config & { location: string };
};
