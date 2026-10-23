import { ref } from 'vue';

/**
 * The optional cookie categories a visitor can switch on. Strictly necessary
 * cookies are not listed: they are always on and never asked about.
 */
export type ConsentCategory = 'analytics' | 'marketing' | 'functional';

export type ConsentChoices = Record<ConsentCategory, boolean>;

type StoredConsent = ConsentChoices & { version: number; savedAt: number };

/** The tracker IDs app.blade.php writes into the page, when configured. */
type TrackerConfig = { gaMeasurementId?: string; apolloAppId?: string };

declare global {
    interface Window {
        corepathTrackers?: TrackerConfig;
        dataLayer?: unknown[];
        gtag?: (...args: unknown[]) => void;
        trackingFunctions?: { onLoad: (options: { appId: string }) => void };
    }
}

const COOKIE_NAME = 'cookie_consent';

/**
 * Bump whenever a category is added or a new tracker joins an existing one:
 * every visitor is asked again, since what they agreed to has changed.
 */
const CONSENT_VERSION = 1;

/** Consent is asked for again after twelve months. */
const MAX_AGE_SECONDS = 60 * 60 * 24 * 365;

export const NO_OPTIONAL_COOKIES: ConsentChoices = {
    analytics: false,
    marketing: false,
    functional: false,
};

export const ALL_COOKIES: ConsentChoices = {
    analytics: true,
    marketing: true,
    functional: true,
};

/** The visitor's current choices, or null while they have not made one. */
export const consent = ref<ConsentChoices | null>(readConsent());

/** Whether the Customize panel is open; the footer link opens it too. */
export const preferencesOpen = ref(false);

const loaded = new Set<ConsentCategory>();

function readConsent(): ConsentChoices | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const raw = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith(`${COOKIE_NAME}=`))
        ?.slice(COOKIE_NAME.length + 1);

    if (!raw) {
        return null;
    }

    try {
        const stored = JSON.parse(decodeURIComponent(raw)) as StoredConsent;

        if (stored.version !== CONSENT_VERSION) {
            return null;
        }

        return {
            analytics: stored.analytics === true,
            marketing: stored.marketing === true,
            functional: stored.functional === true,
        };
    } catch {
        return null;
    }
}

function writeConsent(choices: ConsentChoices): void {
    const stored: StoredConsent = {
        ...choices,
        version: CONSENT_VERSION,
        savedAt: Date.now(),
    };
    const secure = location.protocol === 'https:' ? '; Secure' : '';

    document.cookie = `${COOKIE_NAME}=${encodeURIComponent(JSON.stringify(stored))}; path=/; max-age=${MAX_AGE_SECONDS}; SameSite=Lax${secure}`;
}

function trackers(): TrackerConfig {
    return window.corepathTrackers ?? {};
}

/**
 * Google Analytics under consent mode: storage starts denied and is granted
 * only for the categories the visitor accepted, before gtag.js ever loads.
 */
function loadGoogleAnalytics(
    measurementId: string,
    choices: ConsentChoices,
): void {
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() {
        // gtag.js reads the arguments object itself, not an array.
        // eslint-disable-next-line prefer-rest-params
        window.dataLayer!.push(arguments);
    };

    window.gtag('consent', 'default', {
        analytics_storage: 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
    });
    window.gtag('consent', 'update', {
        analytics_storage: 'granted',
        ad_storage: choices.marketing ? 'granted' : 'denied',
        ad_user_data: choices.marketing ? 'granted' : 'denied',
        ad_personalization: choices.marketing ? 'granted' : 'denied',
    });
    window.gtag('js', new Date());
    window.gtag('config', measurementId);

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
    document.head.appendChild(script);
}

function loadApollo(appId: string): void {
    const script = document.createElement('script');
    script.async = true;
    script.defer = true;
    script.src = `https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache=${Math.random().toString(36).substring(7)}`;
    script.onload = () => window.trackingFunctions?.onLoad({ appId });
    document.head.appendChild(script);
}

/**
 * Starts every tracker the visitor has agreed to that is not already running.
 * Nothing optional loads before this is called with a yes.
 */
function startTrackers(choices: ConsentChoices): void {
    const { gaMeasurementId, apolloAppId } = trackers();

    if (choices.analytics && gaMeasurementId && !loaded.has('analytics')) {
        loaded.add('analytics');
        loadGoogleAnalytics(gaMeasurementId, choices);
    }

    if (choices.marketing && apolloAppId && !loaded.has('marketing')) {
        loaded.add('marketing');
        loadApollo(apolloAppId);
    }
}

/**
 * Removes the cookies Google Analytics leaves behind. They are set on the
 * bare domain as well as the host, so both are cleared.
 */
function clearAnalyticsCookies(): void {
    const host = location.hostname;
    const domains = [
        '',
        `; domain=${host}`,
        `; domain=.${host.replace(/^www\./, '')}`,
    ];

    document.cookie
        .split('; ')
        .map((cookie) => cookie.split('=')[0])
        .filter(
            (name) =>
                name === '_ga' || name.startsWith('_ga_') || name === '_gid',
        )
        .forEach((name) => {
            domains.forEach((domain) => {
                document.cookie = `${name}=; path=/; max-age=0${domain}`;
            });
        });
}

/**
 * Records the visitor's choices and acts on them. A tracker that is already
 * running cannot be stopped in place, so withdrawing consent for one clears its
 * cookies and reloads the page without it.
 */
export function saveConsent(choices: ConsentChoices): void {
    const withdrawn = [...loaded].some((category) => !choices[category]);

    writeConsent(choices);
    consent.value = choices;
    preferencesOpen.value = false;

    if (withdrawn) {
        if (!choices.analytics) {
            clearAnalyticsCookies();
        }

        location.reload();

        return;
    }

    startTrackers(choices);
}

/** Starts whatever a returning visitor already agreed to, on page load. */
export function initializeCookieConsent(): void {
    if (consent.value) {
        startTrackers(consent.value);
    }
}
