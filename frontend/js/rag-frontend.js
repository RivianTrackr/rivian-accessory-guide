/**
 * Rivian Accessory Guide — Frontend JS
 * Minimal progressive enhancement.
 *
 * @package Rivian_Accessory_Guide
 */

/**
 * Ensure all external card links have proper rel attributes.
 */
export function initCardLinks() {
    const cards = document.querySelectorAll('.rag-card[target="_blank"]');
    cards.forEach((card) => {
        if (!card.getAttribute('rel') || !card.getAttribute('rel').includes('noopener')) {
            card.setAttribute('rel', 'noopener noreferrer');
        }
    });
}

/**
 * Lowercase, letters and digits only, single spaces. Keep in step with
 * RAG_Search::normalize() in PHP.
 */
export function normalize(text) {
    return String(text || '')
        .toLowerCase()
        .replace(/[^\p{L}\p{N}]+/gu, ' ')
        .trim();
}

/**
 * Query words, with a plural "s" dropped from words over three letters so
 * "flaps" also finds "flap". Keep in step with RAG_Search::words().
 */
export function queryWords(query) {
    return normalize(query)
        .split(' ')
        .filter(Boolean)
        .map((word) => (word.length > 3 && word.endsWith('s') ? word.slice(0, -1) : word));
}

/**
 * Wire up the search field, the filter pills (vehicle / category), the sort
 * menu and the live result count.
 *
 * Each pill row is a `.rag-filter-bar` marked with `data-filter`
 * ("vehicle" | "category"); pills carry their value in `data-value`
 * ("all" clears that row). Search and filters combine with AND logic:
 *
 *   - Search: every word appears in the card's `data-search` text (name,
 *     store, category and vehicles).
 *   - Vehicle: matches when "all", the card lists the vehicle, or the card has
 *     no vehicles (universal).
 *   - Category: matches when "all" or the card's `data-category` list holds
 *     the selection ("uncategorized" for cards with no category).
 *
 * The state lives in the page address (?q=, ?vehicle=, ?category=, ?sort=)
 * so a filtered view can be linked and shared. All cards sit in one
 * `.rag-cards` grid; sorting reorders it in place.
 */
export function initFilters() {
    const container = document.querySelector('.rag-container');
    if (!container) {
        return;
    }

    const grid = container.querySelector('.rag-cards');
    if (!grid) {
        return;
    }

    const bars = Array.from(container.querySelectorAll('.rag-filter-bar'));
    const sortSelect = container.querySelector('[data-sort]');
    const searchInput = container.querySelector('[data-search]');
    const emptyMsg = container.querySelector('.rag-filter-empty');
    const clearButton = container.querySelector('[data-clear]');
    const countNum = container.querySelector('.rag-count-num');
    const shopLines = Array.from(container.querySelectorAll('[data-shop-links]'));

    const DEFAULT_SORT = 'newest';
    const sortValues = sortSelect ? Array.from(sortSelect.options).map((o) => o.value) : [];
    const state = { q: '', vehicle: 'all', category: 'all', sort: DEFAULT_SORT };

    // Cards arrive newest first. "Featured" is the curated order in data-order;
    // every other sort starts from it, so ties keep the featured order.
    const position = (card) => parseInt(card.getAttribute('data-order'), 10) || 0;
    const featuredOrder = Array.from(grid.querySelectorAll('.rag-card')).sort((a, b) => position(a) - position(b));

    const list = (el, attr) => (el.getAttribute(attr) || '').split(/\s+/).filter(Boolean);

    const sortCards = (cards) => {
        const tier = (card) => parseInt(card.getAttribute('data-price'), 10) || 0;
        const name = (card) => (card.getAttribute('data-name') || '').toLowerCase();
        const added = (card) => parseInt(card.getAttribute('data-added'), 10) || 0;
        const sorted = cards.slice();
        switch (state.sort) {
            case 'newest':
                sorted.sort((a, b) => added(b) - added(a));
                break;
            case 'price-asc':
                // Untiered cards (0) sink to the bottom.
                sorted.sort((a, b) => (tier(a) || Infinity) - (tier(b) || Infinity));
                break;
            case 'price-desc':
                sorted.sort((a, b) => tier(b) - tier(a));
                break;
            case 'name-asc':
                sorted.sort((a, b) => name(a).localeCompare(name(b)));
                break;
            default:
                return cards; // Featured order.
        }
        return sorted;
    };

    const vehicleMatch = (el) => {
        const vehicles = list(el, 'data-vehicles');
        return state.vehicle === 'all' || vehicles.length === 0 || vehicles.includes(state.vehicle);
    };

    // Write the state into the address without adding history entries.
    const syncUrl = () => {
        if (!window.history || !window.history.replaceState) {
            return;
        }
        const url = new URL(window.location.href);
        const set = (key, value, fallback) => {
            if (value && value !== fallback) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        };
        set('q', state.q.trim(), '');
        set('vehicle', state.vehicle, 'all');
        set('category', state.category, 'all');
        set('sort', state.sort, DEFAULT_SORT);
        if (url.href !== window.location.href) {
            window.history.replaceState(window.history.state, '', url.href);
        }
    };

    const apply = () => {
        const words = queryWords(state.q);
        let visibleCount = 0;

        sortCards(featuredOrder).forEach((card) => {
            const text = card.getAttribute('data-search') || '';
            const searchMatch = words.every((word) => text.includes(word));
            const catMatch = state.category === 'all' || list(card, 'data-category').includes(state.category);
            const show = searchMatch && vehicleMatch(card) && catMatch;
            card.hidden = !show;
            if (show) {
                visibleCount += 1;
            }
            // Re-append in sorted order (no-ops when already in place).
            grid.appendChild(card);
        });

        // Store-wide links follow the vehicle filter only. A separator shows
        // before every visible link but the first.
        shopLines.forEach((line) => {
            let shown = 0;
            line.querySelectorAll('.rag-more-link').forEach((link) => {
                const show = vehicleMatch(link);
                link.hidden = !show;
                const sep = link.previousElementSibling;
                if (sep && sep.classList.contains('rag-more-sep')) {
                    sep.hidden = !show || shown === 0;
                }
                if (show) {
                    shown += 1;
                }
            });
            line.hidden = shown === 0;
        });

        if (emptyMsg) {
            emptyMsg.hidden = visibleCount !== 0;
        }
        if (countNum) {
            countNum.textContent = String(visibleCount);
        }
        syncUrl();
    };

    const setChip = (bar, value) => {
        const chips = Array.from(bar.querySelectorAll('.rag-filter-chip'));
        const target = chips.find((c) => c.getAttribute('data-value') === value);
        if (!target) {
            return false;
        }
        chips.forEach((c) => {
            const on = c === target;
            c.classList.toggle('is-active', on);
            c.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        return true;
    };

    // Start from the address: ?q=, ?vehicle=, ?category=, ?sort=.
    const params = new URLSearchParams(window.location.search);
    bars.forEach((bar) => {
        const type = bar.getAttribute('data-filter') || 'vehicle';
        const value = (params.get(type) || '').toLowerCase();
        if (value && setChip(bar, value)) {
            state[type] = value;
        }
    });
    const sortParam = params.get('sort');
    if (sortSelect) {
        if (sortParam && sortValues.includes(sortParam)) {
            sortSelect.value = sortParam;
        }
        state.sort = sortSelect.value || DEFAULT_SORT;
    }
    if (searchInput) {
        const q = params.get('q');
        if (q !== null) {
            searchInput.value = q;
        }
        state.q = searchInput.value || '';
    }

    bars.forEach((bar) => {
        const type = bar.getAttribute('data-filter') || 'vehicle';
        bar.querySelectorAll('.rag-filter-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                const value = chip.getAttribute('data-value') || 'all';
                setChip(bar, value);
                state[type] = value;
                apply();
            });
        });
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            state.sort = sortSelect.value || DEFAULT_SORT;
            apply();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            state.q = searchInput.value;
            apply();
        });
        searchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && searchInput.value) {
                searchInput.value = '';
                state.q = '';
                apply();
            }
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', () => {
            state.q = '';
            state.vehicle = 'all';
            state.category = 'all';
            if (searchInput) {
                searchInput.value = '';
            }
            bars.forEach((bar) => setChip(bar, 'all'));
            apply();
            if (searchInput) {
                searchInput.focus();
            }
        });
    }

    apply();
}

/**
 * One-click copy for affiliate promo codes.
 *
 * Each `.rag-affiliate-code` button carries its code in `data-code`. On click
 * the code is written to the clipboard (with a hidden-textarea fallback for
 * browsers without the async Clipboard API) and the button briefly flips to
 * a "Copied" state.
 */
export function initCopyCodes() {
    const buttons = document.querySelectorAll('.rag-affiliate-code[data-code]');
    if (!buttons.length) {
        return;
    }

    const fallbackCopy = (text) => {
        const el = document.createElement('textarea');
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'absolute';
        el.style.left = '-9999px';
        document.body.appendChild(el);
        el.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        document.body.removeChild(el);
        return ok;
    };

    const copy = (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).then(() => true, () => fallbackCopy(text));
        }
        return Promise.resolve(fallbackCopy(text));
    };

    buttons.forEach((button) => {
        const feedback = button.querySelector('.rag-affiliate-copied');
        let timer = null;

        button.addEventListener('click', () => {
            const code = button.getAttribute('data-code') || '';
            if (!code) {
                return;
            }
            copy(code).then((ok) => {
                button.classList.add(ok ? 'is-copied' : 'is-failed');
                if (feedback) {
                    feedback.textContent = ok ? 'Copied' : 'Copy failed';
                }
                button.setAttribute('aria-label', (ok ? 'Copied code ' : 'Could not copy code ') + code);
                if (timer) {
                    clearTimeout(timer);
                }
                timer = setTimeout(() => {
                    button.classList.remove('is-copied', 'is-failed');
                    if (feedback) {
                        feedback.textContent = '';
                    }
                    button.setAttribute('aria-label', 'Copy code ' + code);
                }, 1800);
            });
        });
    });
}

/**
 * Phone-only "Show all N partners" toggle for the affiliate panel.
 *
 * The list starts with `.is-collapsed`, which CSS turns into "first four
 * rows only" below 720px and ignores on wider screens.
 */
export function initAffiliateToggle() {
    document.querySelectorAll('.rag-affiliates-more').forEach((button) => {
        const list = button.parentElement ? button.parentElement.querySelector('.rag-affiliate-list') : null;
        if (!list) {
            return;
        }
        button.addEventListener('click', () => {
            const collapsed = list.classList.toggle('is-collapsed');
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            button.textContent = collapsed
                ? (button.getAttribute('data-show-all') || 'Show all')
                : (button.getAttribute('data-show-fewer') || 'Show fewer');
        });
    });
}

/**
 * "Show codes" button on the one-line affiliate panel above the grid. Opens
 * the full partner list in place on every screen size.
 */
export function initCompactAffiliates() {
    document.querySelectorAll('.rag-affiliates-toggle').forEach((button) => {
        const list = document.getElementById(button.getAttribute('aria-controls') || '');
        if (!list) {
            return;
        }
        const labels = button.querySelectorAll('[data-closed]');
        button.addEventListener('click', () => {
            const open = list.hidden;
            list.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            labels.forEach((el) => {
                el.textContent = el.getAttribute(open ? 'data-open' : 'data-closed') || '';
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCardLinks();
    initFilters();
    initCopyCodes();
    initAffiliateToggle();
    initCompactAffiliates();
});
