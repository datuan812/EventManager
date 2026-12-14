export function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));
    if (!cookie)
        throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
    return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}

export async function writeEmployee(
    url: string,
    method: string,
    payload: object,
): Promise<void> {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(payload),
    });
    if (!response.ok) {
        const result = (await response.json()) as { message?: string };
        throw new Error(result.message ?? 'Không thể lưu thay đổi.');
    }
}
