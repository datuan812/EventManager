export async function writeCustomer(
    url: string,
    method: string,
    payload: object,
): Promise<void> {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));
    if (!cookie)
        throw new Error('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(
                cookie.slice('XSRF-TOKEN='.length),
            ),
        },
        body: JSON.stringify(payload),
    });
    if (!response.ok) {
        const result = (await response.json()) as { message?: string };
        throw new Error(result.message ?? 'Không thể lưu thay đổi.');
    }
}
