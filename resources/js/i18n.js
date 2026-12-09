import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Small translation layer for the Inertia pages.
 *
 * The server shares the active locale, the text direction and the whole
 * translation tree (lang/{locale}/app.php) as Inertia props, so the browser
 * never needs a second request and the PHP and Vue sides read the same keys.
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

    const locale = computed(() => page.props.locale ?? 'en');
    const dir = computed(() => page.props.direction ?? (locale.value === 'ar' ? 'rtl' : 'ltr'));
    const messages = computed(() => page.props.translations ?? {});

    const t = (key, replace = {}) => translate(messages.value, locale.value, key, replace);
    const tp = (key, count, replace = {}) =>
        translate(messages.value, locale.value, key, replace, count);

    const n = (value, options) => formatNumber(value, locale.value, options);
    const money = (cents, currency = 'EGP', options) => formatMoney(cents, locale.value, currency, options);
    const date = (value, options) => formatDate(value, locale.value, options);
    const percent = (ratio, digits = 0) => formatPercent(ratio, locale.value, digits);

    return { t, tp, n, money, date, percent, locale, dir };
}
