export const PRICE_TIERS = [
    {
        id: 'ecer',
        key: 'ecer',
        label: 'Ecer',
        shortLabel: 'Ecer',
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-300',
        activeClass: 'bg-slate-900 text-white border-slate-900',
    },
    {
        id: 'retail',
        key: 'retail',
        label: 'Retail (10 - 60)',
        shortLabel: 'Retail',
        badgeClass: 'bg-sky-50 text-sky-700 border-sky-200',
        activeClass: 'bg-sky-600 text-white border-sky-600',
    },
    {
        id: 'strata',
        key: 'strata',
        label: 'Strata (> 60)',
        shortLabel: 'Strata',
        badgeClass: 'bg-blue-100 text-blue-800 border-blue-300',
        activeClass: 'bg-blue-700 text-white border-blue-700',
    },
    {
        id: 'reseller_1',
        key: 'reseller_1',
        label: 'Reseller 1 (< 100)',
        shortLabel: 'Reseller 1',
        badgeClass: 'bg-cyan-50 text-cyan-800 border-cyan-300',
        activeClass: 'bg-cyan-600 text-white border-cyan-600',
    },
    {
        id: 'reseller_2',
        key: 'reseller_2',
        label: 'Reseller 2 (> 100)',
        shortLabel: 'Reseller 2',
        badgeClass: 'bg-indigo-50 text-indigo-800 border-indigo-300',
        activeClass: 'bg-indigo-600 text-white border-indigo-600',
    },
    {
        id: 'reseller_3',
        key: 'reseller_3',
        label: 'Reseller 3 (> 400)',
        shortLabel: 'Reseller 3',
        badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-300',
        activeClass: 'bg-emerald-600 text-white border-emerald-600',
    },
    {
        id: 'reseller_4',
        key: 'reseller_4',
        label: 'Reseller 4',
        shortLabel: 'Reseller 4',
        badgeClass: 'bg-teal-50 text-teal-800 border-teal-300',
        activeClass: 'bg-teal-600 text-white border-teal-600',
    },
];

const TIER_MAP = Object.fromEntries(PRICE_TIERS.map(t => [t.id, t]));

export const normalizeTierCode = (tier) => {
    if (!tier) return 'ecer';
    if (tier === 'eceran' || tier === 'umum') return 'ecer';
    if (tier === 'tukang') return 'reseller_1';
    if (tier === 'kontraktor') return 'strata';
    if (tier === 'grosir') return 'reseller_2';
    return TIER_MAP[tier] ? tier : 'ecer';
};

export const getTierLabel = (tier) => {
    const code = normalizeTierCode(tier);
    return TIER_MAP[code]?.label || 'Ecer';
};

export const getTierShortLabel = (tier) => {
    const code = normalizeTierCode(tier);
    return TIER_MAP[code]?.shortLabel || 'Ecer';
};

export const getTierBadgeClass = (tier) => {
    const code = normalizeTierCode(tier);
    return TIER_MAP[code]?.badgeClass || 'bg-slate-100 text-slate-700 border-slate-300';
};

export const getUnitPriceByTier = (unit, tier = 'ecer') => {
    if (!unit) return 0;
    const code = normalizeTierCode(tier);
    if (unit.prices_by_tier && unit.prices_by_tier[code] !== undefined) {
        return Number(unit.prices_by_tier[code] || 0);
    }
    if (code === 'reseller_1') return Number(unit.price_technician || unit.price_retail || 0);
    if (code === 'strata') return Number(unit.price_contractor || unit.price_retail || 0);
    if (code === 'reseller_2' || code === 'reseller_3' || code === 'reseller_4') return Number(unit.price_wholesale || unit.price_retail || 0);
    return Number(unit.price_retail || 0);
};

export const defaultPricesByTier = (unit = null) => ({
    ecer: unit ? getUnitPriceByTier(unit, 'ecer') : 0,
    retail: unit ? getUnitPriceByTier(unit, 'retail') : 0,
    strata: unit ? getUnitPriceByTier(unit, 'strata') : 0,
    reseller_1: unit ? getUnitPriceByTier(unit, 'reseller_1') : 0,
    reseller_2: unit ? getUnitPriceByTier(unit, 'reseller_2') : 0,
    reseller_3: unit ? getUnitPriceByTier(unit, 'reseller_3') : 0,
    reseller_4: unit ? getUnitPriceByTier(unit, 'reseller_4') : 0,
});

