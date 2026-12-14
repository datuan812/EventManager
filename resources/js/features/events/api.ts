export type EventRecord = {
    id: number;
    code: string;
    name: string;
    type: string | null;
    status: string;
    starts_at: string;
    ends_at: string;
    description: string | null;
    notes: string | null;
    customer_id?: number | null;
    customer_contact_id?: number | null;
    customer?: { id: number; name: string } | null;
    customer_contact?: { id: number; name: string } | null;
    creator?: { name: string } | null;
    created_at?: string;
    updated_at?: string;
    abilities?: Record<string, boolean>;
    locations?: {
        id: number;
        venue_id: number;
        venue: { id: number; name: string; address?: string | null };
    }[];
    managers?: {
        id: number;
        name: string;
        phone?: string | null;
        email?: string | null;
    }[];
};
export type Schedule = {
    id: number;
    event_id: number;
    event_location_id?: number | null;
    name: string;
    type: string | null;
    status: string;
    starts_at: string;
    ends_at: string;
    description: string | null;
    notes: string | null;
};
export const statuses: Record<string, string> = {
    DRAFT: 'Nháp',
    PLANNING: 'Lên kế hoạch',
    CONFIRMED: 'Đã xác nhận',
    PREPARING: 'Đang chuẩn bị',
    IN_PROGRESS: 'Đang diễn ra',
    COMPLETED: 'Hoàn thành',
    CANCELLED: 'Đã hủy',
};
export function formatTime(value: string): string {
    return new Intl.DateTimeFormat('vi-VN', {
        timeZone: 'Asia/Ho_Chi_Minh',
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}
export function localInput(value: string): string {
    const date = new Date(value);
    return new Date(date.getTime() + 7 * 3600000).toISOString().slice(0, 16);
}
export function isoTime(value: string): string {
    return new Date(value + ':00+07:00').toISOString();
}
export async function request<T>(
    url: string,
    method = 'GET',
    body?: object,
    signal?: AbortSignal,
): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' };
    if (body) {
        headers['Content-Type'] = 'application/json';
        const cookie = document.cookie
            .split('; ')
            .find((part) => part.startsWith('XSRF-TOKEN='));
        if (!cookie) throw new Error('Phiên làm việc không hợp lệ.');
        headers['X-XSRF-TOKEN'] = decodeURIComponent(cookie.slice(11));
    }
    const response = await fetch(url, {
        method,
        headers,
        body: body ? JSON.stringify(body) : undefined,
        signal,
    });
    if (!response.ok) {
        const result = (await response.json().catch(() => ({}))) as {
            message?: string;
            errors?: Record<string, string[]>;
        };
        throw Object.assign(
            new Error(result.message ?? 'Không thể thực hiện thao tác.'),
            { errors: result.errors ?? {} },
        );
    }
    return response.json() as Promise<T>;
}
