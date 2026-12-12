import { computed, reactive } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';

/**
 * Small translation layer for the Inertia pages.
 *
 * The server shares every language it supports, keyed by locale
 * (`translations.en`, `translations.ar`), plus the active `locale` and the
 * text `direction`. Switching language is therefore pure client state: the
 * reactive `locale` below changes and the whole tree re-renders in the same
 * tick, with no visit and no page refresh. The session is updated in the
 * background so the next full page load starts in the same language.
 *
 *   const { t, tp, money, date } = useI18n();
 *   t('nav.pitches')                        -> "Pitches" / "الملاعب"
 *   t('home.open_hours', { from, to })      -> "Open 16:00–23:00"
 *   tp('home.results', pitches.length)      -> "3 pitches available" / "3 ملاعب متاحة"
 *   money(30000)                            -> "EGP 300" / "300 ج.م."
 *
 * Numbers and dates go through Intl with the Arabic (Egypt) locale pinned to
 * Latin digits, which is how Egyptian sites show prices and clock times.
 */

export const SUPPORTED_LOCALES = ['en', 'ar'];

/** The active language, shared by every component on the page. */
const state = reactive({ locale: 'en' });

/**
 * A page that loads while the switch request is still in flight carries the
 * old locale in its props. Ignore the server for that moment instead of
 * flipping the UI back under the user.
 */
const SYNC_GUARD_MS = 5000;
let syncGuardUntil = 0;

const formatterCache = new Map();

function cached(key, factory) {
    if (!formatterCache.has(key)) {
        formatterCache.set(key, factory());
    }
    return formatterCache.get(key);
}

export function intlLocale(locale) {
    return locale === 'ar' ? 'ar-EG-u-nu-latn' : 'en-GB';
}

export function isSupported(locale) {
    return SUPPORTED_LOCALES.includes(locale);
}

export function directionOf(locale) {
    return locale === 'ar' ? 'rtl' : 'ltr';
}

export function activeLocale() {
    return state.locale;
}

/**
 * Mirror the locale onto <html>, which is what the stylesheet keys on
 * ([dir='rtl'] rules for direction, spacing, letter-spacing and the Arabic
 * font metrics). The Blade layout sets the same attributes on first paint.
 */
export function applyDocumentLocale(locale) {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    const dir = directionOf(locale);

    if (root.getAttribute('lang') !== locale) {
        root.setAttribute('lang', locale);
    }

    if (root.getAttribute('dir') !== dir) {
        root.setAttribute('dir', dir);
    }

    if (root.dataset.locale !== locale) {
        root.dataset.locale = locale;
    }
}

function persistLocale(url) {
    return axios.post(url, {}, { headers: { Accept: 'application/json' } });
}

/**
 * Switch the interface language.
 *
 * Everything visible changes immediately. With `persistUrl` the choice is
 * also written to the session in the background; if that request fails the
 * UI falls back to the language the server still has, rather than showing one
 * language and reloading into another.
 */
export function setLocale(locale, { persistUrl = null } = {}) {
    if (!isSupported(locale)) {
        return;
    }

    const previous = state.locale;

    state.locale = locale;
    applyDocumentLocale(locale);

    if (!persistUrl) {
        return;
    }

    syncGuardUntil = Date.now() + SYNC_GUARD_MS;

    persistLocale(persistUrl).catch(() => {
        syncGuardUntil = 0;
        state.locale = previous;
        applyDocumentLocale(previous);
    });
}

/** Re-sync with the locale the server rendered, after an Inertia visit. */
export function syncLocaleFromServer(locale) {
    if (!isSupported(locale)) {
        return;
    }

    if (Date.now() < syncGuardUntil && locale !== state.locale) {
        return;
    }

    setLocale(locale);
}

function lookup(tree, key) {
    return key.split('.').reduce((node, part) => {
        if (node && typeof node === 'object' && part in node) {
            return node[part];
        }
        return undefined;
    }, tree);
}

export function pluralCategory(locale, count) {
    try {
        return cached(`pr:${locale}`, () => new Intl.PluralRules(intlLocale(locale))).select(count);
    } catch {
        return count === 1 ? 'one' : 'other';
    }
}

export function translate(messages, locale, key, replace = {}, count = null) {
    let line;

    if (count !== null && count !== undefined) {
        const category = pluralCategory(locale, count);
        line = lookup(messages, `${key}.${category}`) ?? lookup(messages, `${key}.other`) ?? lookup(messages, key);
    } else {
        line = lookup(messages, key);
    }

    if (typeof line !== 'string') {
        // Missing key: show it plainly rather than an empty gap.
        return key;
    }

    const values = count !== null && count !== undefined ? { ...replace, count } : replace;

    return line.replace(/:([a-z_]+)/gi, (match, name) =>
        Object.prototype.hasOwnProperty.call(values, name) ? String(values[name]) : match,
    );
}

export function formatNumber(value, locale = 'en', options = {}) {
    const key = `n:${locale}:${JSON.stringify(options)}`;
    return cached(key, () => new Intl.NumberFormat(intlLocale(locale), options)).format(value ?? 0);
}

/** Money arrives as integer minor units (piastres); never as a float. */
export function formatMoney(cents, locale = 'en', currency = 'EGP', options = {}) {
    const amount = Number(cents ?? 0) / 100;
    const fractionDigits =
        options.fractionDigits ?? (Number.isInteger(amount) ? 0 : 2);

    const key = `m:${locale}:${currency}:${fractionDigits}`;

    return cached(
        key,
        () =>
            new Intl.NumberFormat(intlLocale(locale), {
                style: 'currency',
                currency,
                minimumFractionDigits: fractionDigits,
                maximumFractionDigits: fractionDigits,
            }),
    ).format(amount);
}

export function formatDate(value, locale = 'en', options = { dateStyle: 'medium' }) {
    if (!value) return '';
    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) return String(value);

    const key = `d:${locale}:${JSON.stringify(options)}`;
    return cached(key, () => new Intl.DateTimeFormat(intlLocale(locale), options)).format(date);
}

export function formatPercent(ratio, locale = 'en', digits = 0) {
    const key = `p:${locale}:${digits}`;
    return cached(
        key,
        () =>
            new Intl.NumberFormat(intlLocale(locale), {
                style: 'percent',
                minimumFractionDigits: digits,
                maximumFractionDigits: digits,
            }),
    ).format(Number(ratio ?? 0));
}

export function useI18n() {
    const page = usePage();

    const locale = computed(() => state.locale);
    const dir = computed(() => directionOf(state.locale));

    // Both trees travel with every response, so a switch needs no request.
    // The flat fallback keeps an older single-locale payload readable.
    const messages = computed(() => {
        const trees = page.props.translations ?? {};

        if (trees[state.locale]) {
            return trees[state.locale];
        }

        return page.props.locale === state.locale ? trees : {};
    });

    const t = (key, replace = {}) => translate(messages.value, locale.value, key, replace);
    const tp = (key, count, replace = {}) =>
        translate(messages.value, locale.value, key, replace, count);

    const n = (value, options) => formatNumber(value, locale.value, options);
    const money = (cents, currency = 'EGP', options) => formatMoney(cents, locale.value, currency, options);
    const date = (value, options) => formatDate(value, locale.value, options);
    const percent = (ratio, digits = 0) => formatPercent(ratio, locale.value, digits);

    return { t, tp, n, money, date, percent, locale, dir };
}
