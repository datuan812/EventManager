<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import type { IScannerControls } from '@zxing/browser';
const emit = defineEmits<{ scanned: [value: string] }>();
const video = ref<HTMLVideoElement | null>(null);
const scanning = ref(false);
const error = ref('');
let controls: IScannerControls | undefined;
let generation = 0;
async function start() {
    if (scanning.value) return;
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        error.value =
            'Camera cần trình duyệt hỗ trợ và kết nối an toàn. Bạn có thể nhập mã thủ công.';
        return;
    }
    scanning.value = true;
    error.value = '';
    const current = ++generation;
    try {
        const { BrowserQRCodeReader } = await import('@zxing/browser');
        const reader = new BrowserQRCodeReader();
        const active = await reader.decodeFromVideoDevice(
            undefined,
            video.value!,
            (result) => {
                if (result) {
                    emit('scanned', result.getText());
                    stop();
                }
            },
        );
        if (current !== generation) active.stop();
        else controls = active;
    } catch {
        scanning.value = false;
        error.value =
            'Không mở được camera. Hãy kiểm tra quyền hoặc nhập mã thủ công.';
    }
}
function stop() {
    generation++;
    controls?.stop();
    controls = undefined;
    scanning.value = false;
}
onBeforeUnmount(stop);
</script>

<template>
    <div class="space-y-2">
        <button
            v-if="!scanning"
            type="button"
            class="text-primary underline"
            @click="start"
        >
            Quét mã QR bằng camera
        </button>
        <button
            v-else
            type="button"
            class="text-primary underline"
            @click="stop"
        >
            Đóng camera
        </button>
        <video
            v-show="scanning"
            ref="video"
            playsinline
            class="w-full max-w-sm rounded-lg"
        />
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
    </div>
</template>
