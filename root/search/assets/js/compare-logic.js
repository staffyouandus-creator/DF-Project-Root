/* DealFinder Tool v4.1.18 — pure, testable comparison rules. */
(function (root, factory) {
  'use strict';
  const api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  if (root) root.DFCompareLogic = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const number = value => {
    if (value === null || value === undefined || value === '') return null;
    const parsed = Number(value);
    return Number.isFinite(parsed) && parsed >= 0 ? parsed : null;
  };

  function normalizeRows(rows) {
    return (Array.isArray(rows) ? rows : []).filter(row => row && typeof row.market === 'string' && row.market !== '').map(row => ({
      market: row.market,
      priceVerified: row.priceVerified === true,
      priceEur: row.priceVerified === true ? number(row.priceEur) : null,
      totalVerified: row.totalVerified === true,
      totalEur: row.totalVerified === true ? number(row.totalEur) : null,
      couponVerified: row.couponVerified === true,
      shippingVerified: row.shippingVerified === true
    })).map(row => {
      // A total can only be treated as verified when the caller explicitly
      // confirms both coupon state and delivery cost. A missing coupon is not
      // equivalent to a verified zero-value coupon.
      if (!row.priceVerified || row.priceEur === null || !row.totalVerified || !row.couponVerified || !row.shippingVerified || row.totalEur === null) {
        row.totalVerified = false;
        row.totalEur = null;
      }
      return row;
    });
  }

  function summarize(rows, sourceMarket) {
    const normalized = normalizeRows(rows);
    const priced = normalized.filter(row => row.priceVerified && row.priceEur !== null);
    const fullyDelivered = priced.filter(row => row.totalVerified && row.totalEur !== null);
    // Mirror the extension's conservative rule: rank on delivered totals only
    // when every market with a known price has a verified comparable total.
    const useTotal = priced.length >= 2 && priced.length === fullyDelivered.length;
    const mode = useTotal ? 'total' : (priced.length >= 2 ? 'price' : 'insufficient');
    const ranked = (useTotal ? fullyDelivered : priced).slice().sort((a, b) => {
      const left = useTotal ? a.totalEur : a.priceEur;
      const right = useTotal ? b.totalEur : b.priceEur;
      return left - right;
    });
    const leader = mode === 'insufficient' ? null : (ranked[0] || null);
    const source = normalized.find(row => row.market === sourceMarket && row.priceVerified && row.priceEur !== null) || null;
    const sourceValue = source && mode !== 'insufficient'
      ? (useTotal && source.totalVerified ? source.totalEur : (!useTotal ? source.priceEur : null))
      : null;
    const differences = Object.create(null);
    if (sourceValue !== null) {
      for (const row of ranked) {
        if (row.market === sourceMarket) continue;
        const value = useTotal ? row.totalEur : row.priceEur;
        if (number(value) === null) continue;
        const delta = value - sourceValue;
        differences[row.market] = Math.abs(delta) < 0.005 ? 0 : Math.round(delta * 100) / 100;
      }
    }
    return {
      mode,
      rankedMarkets: ranked.map(row => row.market),
      leaderMarket: leader ? leader.market : '',
      leaderValue: leader ? (useTotal ? leader.totalEur : leader.priceEur) : null,
      sourceValue,
      differences
    };
  }

  // Adapted from Best Price Finder 2.3.1: signed candidate-minus-source
  // with a whole-percentage secondary line. The summary enforces a single,
  // verified comparison basis before any difference is made available.
  function differenceDetail(summary, market) {
    if (!summary || !summary.differences || !Object.prototype.hasOwnProperty.call(summary.differences, market)) return null;
    const delta = summary.differences[market];
    if (!Number.isFinite(delta)) return null;
    const source = summary.sourceValue;
    const pct = Number.isFinite(source) && source > 0
      ? Math.round(Math.abs(delta / source) * 100)
      : null;
    return { valueEur: delta, percent: pct, basis: summary.mode, direction: delta < 0 ? 'cheaper' : delta > 0 ? 'dearer' : 'equal' };
  }

  function median(values) {
    const sorted = values.slice().sort((a, b) => a - b);
    const middle = Math.floor(sorted.length / 2);
    return sorted.length % 2 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
  }

  function assessPriceRange(rows, sourceMarket) {
    const normalized = normalizeRows(rows);
    const comparable = normalized.filter(row => row.priceVerified && row.priceEur !== null && row.totalVerified && row.totalEur !== null);
    const current = comparable.find(row => row.market === sourceMarket);
    // No judgement unless three current, complete totals include the source
    // marketplace. This is current cross-market context, not historical advice.
    if (!current || comparable.length < 3) return null;
    const totals = comparable.map(row => row.totalEur);
    const min = Math.min(...totals);
    const max = Math.max(...totals);
    const med = median(totals);
    const spread = max - min;
    const spreadPct = med > 0 ? (spread / med) * 100 : 0;
    let position = spread > 0 ? ((current.totalEur - min) / spread) * 100 : 50;
    position = Math.max(0, Math.min(100, position));
    let kind = position <= 20 ? 'good' : (position >= 80 ? 'high' : 'average');
    // Suppress artificial extremes when the observed difference is tiny.
    if (spread === 0 || spread < 2 || spreadPct < 3) {
      kind = 'average';
      position = 50;
    }
    return { kind, position, current: current.totalEur, min, max, median: med, spread, spreadPct, count: comparable.length };
  }

  // Current PRODUCT price distribution (not delivered totals, not historical
  // price advice). The caller must label both limitations visibly.
  function assessProductPriceRange(rows, sourceMarket) {
    const priceRows = normalizeRows(rows).filter(row => row.priceVerified && row.priceEur !== null);
    const current = priceRows.find(row => row.market === sourceMarket);
    if (!current || priceRows.length < 3) return null;
    const prices = priceRows.map(row => row.priceEur);
    const min = Math.min(...prices), max = Math.max(...prices), med = median(prices);
    const spread = max - min, pct = med > 0 ? spread / med * 100 : 0;
    const neutral = spread < 2 || pct < 3;
    const position = neutral ? 50 : Math.max(0,Math.min(100,(current.priceEur - min)/spread*100));
    return {
      kind: neutral?'average':position<=20?'good':position>=80?'high':'average',
      position, min, max, median:med, current:current.priceEur, count:priceRows.length,
      basis:'product_price_only'
    };
  }

  // Amazon Price Watch 1.6.10: current-source price position, not historical.
  // Prefer 3+ verified delivered totals (source included); otherwise 3+
  // current source/item prices. The fallback is expressly gross item price,
  // because Creators OffersV2 may not provide coupon/shipping information.
  // All offers reaching this function have already passed exact-ASIN or
  // verified international identity validation in the backend.
  function assessPriceWatchRange(rows, sourceMarket) {
    const normalized = normalizeRows(rows);
    const verified = normalized.filter(row => row.priceVerified && row.priceEur !== null);
    const delivered = verified.filter(row => row.totalVerified && row.totalEur !== null);
    const currentTotal = delivered.find(row => row.market === sourceMarket);
    let basis = 'total';
    let selected = delivered;
    let current = currentTotal;
    // Use a single basis across ALL priced marketplaces. Three complete
    // totals cannot be compared against an omitted fourth item-only price.
    if (!current || selected.length < 3 || delivered.length !== verified.length) {
      selected = verified;
      current = selected.find(row => row.market === sourceMarket);
      basis = 'item';
      if (!current || selected.length < 3) return null;
    }
    const measure = row => basis === 'total' ? row.totalEur : row.priceEur;
    const values = selected.map(measure).filter(value => Number.isFinite(value) && value >= 0).sort((a,b) => a-b);
    if (values.length < 3) return null;
    const minValueEur = values[0], maxValueEur = values[values.length-1];
    const sourceValueEur = measure(current);
    if (!Number.isFinite(sourceValueEur)) return null;
    const medianValueEur = median(values);
    const spreadEur = maxValueEur-minValueEur;
    const spreadPct = medianValueEur > 0 ? spreadEur / medianValueEur * 100 : 0;
    // Price Watch neutral threshold: < 2 EUR OR < 5% of the median.
    const aligned = spreadEur < 2 || spreadPct < 5;
    const rawPosition = spreadEur > 0 ? (sourceValueEur-minValueEur)/spreadEur*100 : 50;
    const position = aligned ? 50 : Math.max(0,Math.min(100,rawPosition));
    const status = position <= 20 ? 'good' : (position < 80 ? 'average' : 'high');
    return {
      status, kind: status, position, basis, sourceValueEur,
      minValueEur, maxValueEur, medianValueEur, spreadEur, spreadPct,
      sampleSize: values.length, aligned,
      // Real ECB FX is a reference rate, not an estimated market conversion.
      sourceEstimated: false
    };
  }

  return Object.freeze({ normalizeRows, summarize, differenceDetail, assessPriceRange, assessProductPriceRange, assessPriceWatchRange });
});
