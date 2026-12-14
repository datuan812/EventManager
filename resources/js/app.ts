import { createInertiaApp } from '@inertiajs/vue3';
import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';
import PrimeVue from 'primevue/config';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import BlankLayout from '@/layouts/BlankLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const eventTheme = definePreset(Aura, {
    semantic: {
        surface: {
            0: '#ffffff',
            50: '#f8fafc',
            100: '#f1f5f9',
            200: '#e2e8f0',
            300: '#cbd5e1',
            400: '#94a3b8',
            500: '#64748b',
            600: '#475569',
            700: '#334155',
            800: '#1e293b',
            900: '#0f172a',
            950: '#020617',
        },
        text: {
            color: 'var(--foreground)',
            mutedColor: 'var(--muted-foreground)',
        },
        content: {
            background: 'var(--surface)',
            hoverBackground: 'var(--surface-hover)',
            borderColor: 'var(--border)',
            color: 'var(--foreground)',
        },
        overlay: {
            select: {
                background: 'var(--surface)',
                borderColor: 'var(--border)',
                color: 'var(--foreground)',
            },
            popover: {
                background: 'var(--surface)',
                borderColor: 'var(--border)',
                color: 'var(--foreground)',
            },
            modal: {
                background: 'var(--surface)',
                borderColor: 'var(--border)',
                color: 'var(--foreground)',
            },
        },
        primary: {
            50: '#eff6ff',
            100: '#dbeafe',
            200: '#bfdbfe',
            300: '#93c5fd',
            400: '#60a5fa',
            500: '#3b82f6',
            600: '#2563eb',
            700: '#1d4ed8',
            800: '#1e40af',
            900: '#1e3a8a',
            950: '#172554',
        },
        colorScheme: {
            light: {
                primary: {
                    color: '{primary.800}',
                    hoverColor: '{primary.700}',
                    activeColor: '{primary.900}',
                    contrastColor: '#ffffff',
                },
            },
            dark: {
                primary: {
                    color: '#38bdf8',
                    hoverColor: '#7dd3fc',
                    activeColor: '#0ea5e9',
                    contrastColor: '#020617',
                },
            },
        },
    },
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('errors/'):
                return BlankLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
            case name.startsWith('teams/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(PrimeVue, {
            theme: {
                preset: eventTheme,
                options: { darkModeSelector: '.dark' },
            },
        });
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#1e40af',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
