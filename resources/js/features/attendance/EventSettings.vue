<script setup lang="ts">
import { onMounted, ref } from 'vue';
import QRCode from 'qrcode';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { formatTime, request } from '@/features/events/api';
import {
    show,
    update,
    qr,
} from '@/routes/management/events/attendance-settings';
import {
    list,
    revoke,
} from '@/routes/management/events/attendance-settings/qr';

const props = defineProps<{
    eventId: number;
    canUpdate: boolean;
    canQr: boolean;
    locations: { id: number; venue: { name: string } }[];
}>();
type Setting = {
    method: string;
    latitude: number | null;
    longitude: number | null;
    radius_meters: number | null;
    max_accuracy_meters: number | null;
    long_duration_seconds: number | null;
};
type Qr = {
    id: number;
    expires_at: string;
    revoked_at: string | null;
    created_at: string;
};
const settings = ref<Setting>({
    method: 'FREE',
    latitude: null,
    longitude: null,
    radius_meters: null,
    max_accuracy_meters: null,
    long_duration_seconds: null,
});
const codes = ref<Qr[]>([]);
const expires = ref('');
const location = ref<number | null>(null);
const image = ref('');
const token = ref('');
const error = ref('');
const loading = ref(true);
const busy = ref(false);
async function load() {
    loading.value = true;
    error.value = '';
    try {
        settings.value = await request<Setting>(show.url(props.eventId));
        if (props.canQr)
            codes.value = (
                await request<{ data: Qr[] }>(list.url(props.eventId))
            ).data;
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể tải cấu hình.';
    } finally {
        loading.value = false;
    }
}
async function save() {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await request(update.url(props.eventId), 'PUT', settings.value);
        toast.success('Đã lưu cấu hình.');
        await load();
    } catch (e) {
        error.value =
            e instanceof Error ? e.message : 'Không thể lưu cấu hình.';
    } finally {
        busy.value = false;
    }
}
function locate() {
    if (!navigator.geolocation) {
        error.value = 'Thiết bị không hỗ trợ vị trí.';
        return;
    }
    navigator.geolocation.getCurrentPosition(
        (p) => {
            settings.value.latitude = p.coords.latitude;
            settings.value.longitude = p.coords.longitude;
        },
        () => {
            error.value =
                'Không lấy được vị trí. Hãy kiểm tra quyền và kết nối an toàn.';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
}
async function createCode() {
    if (busy.value || !expires.value) return;
    busy.value = true;
    error.value = '';
    try {
        const result = await request<{ token: string }>(
            qr.url(props.eventId),
            'POST',
            {
                expires_at: new Date(expires.value + ':00+07:00').toISOString(),
                event_location_id: location.value,
            },
        );
        token.value = result.token;
        image.value = await QRCode.toDataURL(result.token, {
            width: 400,
            margin: 2,
        });
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể tạo mã.';
    } finally {
        busy.value = false;
    }
}
async function revokeCode(id: number) {
    if (busy.value || !window.confirm('Thu hồi mã xác minh này?')) return;
    busy.value = true;
    try {
        await request(revoke.url([props.eventId, id]), 'PATCH', {});
        await load();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Không thể thu hồi mã.';
    } finally {
        busy.value = false;
    }
}
onMounted(load);
</script>

<template>
    <section class="space-y-4">
        <h2 class="text-lg font-semibold">Cấu hình xác minh chấm công</h2>
        <p v-if="error" role="alert" class="text-destructive">
            {{ error }} <button class="underline" @click="load">Thử lại</button>
        </p>
        <div v-if="loading" class="h-20 animate-pulse rounded-lg bg-muted" />
        <template v-else>
            <label class="block"
                >Phương thức<select
                    v-model="settings.method"
                    :disabled="!canUpdate"
                    class="block w-full rounded-md border border-border bg-input p-2"
                >
                    <option value="FREE">Không giới hạn vị trí</option>
                    <option value="GPS">GPS</option>
                    <option value="QR_CODE">Mã QR</option>
                    <option value="GPS_AND_QR">GPS và mã QR</option>
                </select></label
            >
            <div
                v-if="['GPS', 'GPS_AND_QR'].includes(settings.method)"
                class="grid gap-3 sm:grid-cols-2"
            >
                <label
                    >Vĩ độ<input
                        v-model.number="settings.latitude"
                        :disabled="!canUpdate"
                        type="number"
                        step="any"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <label
                    >Kinh độ<input
                        v-model.number="settings.longitude"
                        :disabled="!canUpdate"
                        type="number"
                        step="any"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <label
                    >Bán kính (m)<input
                        v-model.number="settings.radius_meters"
                        :disabled="!canUpdate"
                        type="number"
                        min="1"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <label
                    >Độ chính xác tối đa (m)<input
                        v-model.number="settings.max_accuracy_meters"
                        :disabled="!canUpdate"
                        type="number"
                        min="1"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <button
                    v-if="canUpdate"
                    class="text-left text-primary underline"
                    @click="locate"
                >
                    Lấy vị trí hiện tại
                </button>
            </div>
            <label class="block"
                >Cảnh báo thời lượng dài (giây)<input
                    v-model.number="settings.long_duration_seconds"
                    :disabled="!canUpdate"
                    type="number"
                    min="1"
                    class="block w-full rounded-md border border-border bg-input p-2"
            /></label>
            <Button v-if="canUpdate" :disabled="busy" @click="save"
                >Lưu cấu hình</Button
            >
            <div
                v-if="
                    canQr && ['QR_CODE', 'GPS_AND_QR'].includes(settings.method)
                "
                class="space-y-3 border-t border-border pt-4"
            >
                <h3 class="font-semibold">Mã xác minh</h3>
                <label class="block"
                    >Hết hạn<input
                        v-model="expires"
                        type="datetime-local"
                        class="block w-full rounded-md border border-border bg-input p-2"
                /></label>
                <label class="block"
                    >Địa điểm<select
                        v-model="location"
                        class="block w-full rounded-md border border-border bg-input p-2"
                    >
                        <option :value="null">Toàn sự kiện</option>
                        <option
                            v-for="item in locations"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.venue.name }}
                        </option>
                    </select></label
                >
                <Button :disabled="busy || !expires" @click="createCode"
                    >Tạo mã</Button
                >
                <div v-if="image" class="space-y-2">
                    <p>
                        Mã chỉ hiển thị khi vừa tạo. Hãy lưu hoặc in trước khi
                        đóng trang.
                    </p>
                    <img
                        :src="image"
                        alt="Mã QR xác minh"
                        class="w-64 max-w-full"
                        @click="
                            (
                                $event.currentTarget as HTMLImageElement
                            ).requestFullscreen?.()
                        "
                    />
                    <p class="text-sm text-muted-foreground">
                        Chạm vào mã để xem toàn màn hình.
                    </p>
                    <p class="text-sm break-all">
                        Mã nhập thủ công: {{ token }}
                    </p>
                    <a
                        :href="image"
                        download="attendance-qr.png"
                        class="text-primary underline"
                        >Tải mã QR</a
                    >
                </div>
                <p v-for="code in codes" :key="code.id" class="text-sm">
                    Tạo {{ formatTime(code.created_at) }} · Hết hạn
                    {{ formatTime(code.expires_at) }} ·
                    {{
                        code.revoked_at
                            ? 'Đã thu hồi'
                            : new Date(code.expires_at).getTime() <= Date.now()
                              ? 'Hết hạn'
                              : 'Đang hoạt động'
                    }}
                    <button
                        v-if="!code.revoked_at"
                        class="text-primary underline"
                        :disabled="busy"
                        @click="revokeCode(code.id)"
                    >
                        Thu hồi
                    </button>
                </p>
            </div>
        </template>
    </section>
</template>
