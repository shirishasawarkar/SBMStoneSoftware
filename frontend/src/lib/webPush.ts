/**
 * Client-side Web Push helper for SBM Stone.
 * Uses the standard Browser Push API + Service Worker (/sw.js).
 */

export interface PushStatus {
    supported: boolean;
    permission: NotificationPermission | 'unsupported';
    subscribed: boolean;
    endpoint: string | null;
}

function urlBase64ToUint8Array(base64String: string): Uint8Array {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

export function isWebPushSupported(): boolean {
    return (
        typeof window !== 'undefined' &&
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window
    );
}

export async function getWebPushStatus(): Promise<PushStatus> {
    if (!isWebPushSupported()) {
        return { supported: false, permission: 'unsupported', subscribed: false, endpoint: null };
    }
    const reg = await navigator.serviceWorker.register('/sw.js');
    const sub = await reg.pushManager.getSubscription();
    return {
        supported: true,
        permission: Notification.permission,
        subscribed: sub !== null,
        endpoint: sub ? sub.endpoint : null,
    };
}

export async function subscribeWebPush(apiBase: string, csrfToken: string): Promise<PushSubscription> {
    if (!isWebPushSupported()) {
        throw new Error('Web Push is not supported in this browser.');
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        throw new Error('Notification permission was denied.');
    }

    const configRes = await fetch(`${apiBase}/v1/notifications/push/config`, {
        credentials: 'include',
    });
    if (!configRes.ok) {
        throw new Error('Failed to fetch VAPID public key.');
    }
    const configJson = await configRes.json();
    const publicKey: string | undefined = configJson?.data?.public_key;
    if (!publicKey) {
        throw new Error('Missing VAPID public key from server.');
    }

    const reg = await navigator.serviceWorker.register('/sw.js');
    await navigator.serviceWorker.ready;

    const subscription = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(publicKey) as BufferSource,
    });

    const subJson = subscription.toJSON();
    const saveRes = await fetch(`${apiBase}/v1/notifications/push/subscribe`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({
            endpoint: subJson.endpoint,
            keys: subJson.keys,
        }),
    });

    if (!saveRes.ok) {
        throw new Error('Failed to save push subscription on server.');
    }

    return subscription;
}

export async function unsubscribeWebPush(apiBase: string, csrfToken: string): Promise<void> {
    if (!isWebPushSupported()) {
        return;
    }
    const reg = await navigator.serviceWorker.getRegistration('/sw.js');
    const sub = await reg?.pushManager.getSubscription();
    if (!sub) {
        return;
    }

    await fetch(`${apiBase}/v1/notifications/push/unsubscribe`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ endpoint: sub.endpoint }),
    });

    await sub.unsubscribe();
}

export async function sendTestWebPush(apiBase: string, csrfToken: string): Promise<{ sent: number; failed: number }> {
    const res = await fetch(`${apiBase}/v1/notifications/push/test`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({}),
    });
    if (!res.ok) {
        throw new Error('Failed to send test push notification.');
    }
    const json = await res.json();
    return json?.data ?? { sent: 0, failed: 0 };
}
