import * as Sentry from '@sentry/vue';
import type { App } from 'vue';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_SENTRY_DSN?: string;
        readonly VITE_SENTRY_ENVIRONMENT?: string;
        readonly VITE_SENTRY_TRACES_SAMPLE_RATE?: string;
    }
}

export function installSentry(app: App): void {
    const dsn = import.meta.env.VITE_SENTRY_DSN;
    if (!dsn) return;

    const tracesSampleRate = Number(import.meta.env.VITE_SENTRY_TRACES_SAMPLE_RATE ?? '0.1');

    Sentry.init({
        app,
        dsn,
        environment: import.meta.env.VITE_SENTRY_ENVIRONMENT ?? import.meta.env.MODE,
        tracesSampleRate: Number.isFinite(tracesSampleRate) ? tracesSampleRate : 0.1,
        attachProps: true,
        logErrors: true,
    });
}
