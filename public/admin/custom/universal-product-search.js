/**
 * Micro POS - Universal Product Search Engine (Frontend Component)
 * Reusable across Purchase, Damage, Exchange, Transfer, Adjustment, POS
 */
class UniversalProductSearch {
    constructor(options = {}) {
        this.input = typeof options.input === 'string' ? document.querySelector(options.input) : options.input;
        this.container = typeof options.container === 'string' ? document.querySelector(options.container) : options.container;
        this.searchUrl = options.searchUrl || '/dashboard/products/search-engine';
        this.getBranchId = typeof options.getBranchId === 'function' ? options.getBranchId : () => null;
        this.getUseLastPrice = typeof options.getUseLastPrice === 'function' ? options.getUseLastPrice : () => false;
        this.onSelect = typeof options.onSelect === 'function' ? options.onSelect : () => {};
        this.onScanExact = typeof options.onScanExact === 'function' ? options.onScanExact : this.onSelect;
        this.debounceMs = options.debounceMs || 250;
        this.minChars = options.minChars !== undefined ? options.minChars : 1;
        this.autoClearOnSelect = options.autoClearOnSelect !== false;

        this.debounceTimer = null;
        this.currentResults = [];
        this.selectedIndex = -1;
        this.isScannerTyping = false;
        this.lastCharTimestamp = 0;
        this.charIntervals = [];

        if (this.input) {
            this.init();
        }
    }

    static init(options) {
        return new UniversalProductSearch(options);
    }

    init() {
        // Ensure container is created if not explicitly given
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'pos-universal-search-dropdown shadow-lg rounded border bg-white';
            this.container.style.cssText = 'display:none; position:absolute; z-index:1050; max-height:360px; overflow-y:auto; width:100%; left:0; top:calc(100% + 4px);';
            if (this.input.parentElement) {
                if (getComputedStyle(this.input.parentElement).position === 'static') {
                    this.input.parentElement.style.position = 'relative';
                }
                this.input.parentElement.appendChild(this.container);
            }
        }

        // Attach listeners
        this.input.addEventListener('keydown', (e) => this.handleKeyDown(e));
        this.input.addEventListener('input', (e) => this.handleInput(e));
        this.input.addEventListener('focus', () => {
            if (this.currentResults.length > 0 && this.input.value.trim().length >= this.minChars) {
                this.showDropdown();
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!this.input.contains(e.target) && !this.container.contains(e.target)) {
                this.hideDropdown();
            }
        });
    }

    handleInput(e) {
        const now = Date.now();
        if (this.lastCharTimestamp > 0) {
            const interval = now - this.lastCharTimestamp;
            this.charIntervals.push(interval);
            if (this.charIntervals.length > 5) {
                this.charIntervals.shift();
            }
            // Rapid keystroke scanner detection (< 45ms average)
            const avg = this.charIntervals.reduce((a, b) => a + b, 0) / this.charIntervals.length;
            this.isScannerTyping = avg < 45;
        }
        this.lastCharTimestamp = now;

        clearTimeout(this.debounceTimer);
        const query = this.input.value.trim();

        if (query.length < this.minChars) {
            this.hideDropdown();
            this.currentResults = [];
            return;
        }

        this.debounceTimer = setTimeout(() => {
            this.performSearch(query, false);
        }, this.debounceMs);
    }

    handleKeyDown(e) {
        // Enter key
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(this.debounceTimer);

            // If an item in dropdown is actively selected with arrow keys
            if (this.selectedIndex >= 0 && this.currentResults[this.selectedIndex]) {
                this.selectItem(this.currentResults[this.selectedIndex]);
                return;
            }

            const query = this.input.value.trim();
            if (query.length > 0) {
                // Immediate exact match search for barcode scanner
                this.performSearch(query, true);
            }
            return;
        }

        // Arrow Down
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (this.currentResults.length > 0) {
                this.selectedIndex = Math.min(this.selectedIndex + 1, this.currentResults.length - 1);
                this.updateHighlightedItem();
            }
            return;
        }

        // Arrow Up
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (this.currentResults.length > 0) {
                this.selectedIndex = Math.max(this.selectedIndex - 1, 0);
                this.updateHighlightedItem();
            }
            return;
        }

        // Escape
        if (e.key === 'Escape') {
            this.hideDropdown();
        }
    }

    async performSearch(query, isExact = false) {
        const branchId = this.getBranchId();
        const useLastPrice = this.getUseLastPrice();

        const params = new URLSearchParams({
            q: query,
            exact: isExact ? '1' : '0',
            use_last_price: useLastPrice ? '1' : '0'
        });

        if (branchId) {
            params.append('branch_id', branchId);
        }

        try {
            this.renderLoading();
            this.showDropdown();

            const url = `${this.searchUrl}?${params.toString()}`;
            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) {
                throw new Error(`Search request failed with status ${res.status}`);
            }

            const json = await res.json();
            const items = json.data || [];
            this.currentResults = items;
            this.selectedIndex = -1;

            // If exact match scanner scan and exactly 1 result returned
            if (isExact && items.length === 1) {
                this.onScanExact(items[0]);
                if (this.autoClearOnSelect) {
                    this.input.value = '';
                }
                this.hideDropdown();
                return;
            }

            this.renderResults(items, query);
        } catch (err) {
            console.error('UniversalProductSearch error:', err);
            this.renderError('Search failed. Please try again.');
        }
    }

    renderLoading() {
        this.container.innerHTML = `
            <div class="p-3 text-center text-muted small">
                <span class="spinner-border spinner-border-sm text-primary me-2" role="status"></span>
                Searching products...
            </div>
        `;
    }

    renderError(msg) {
        this.container.innerHTML = `
            <div class="p-3 text-center text-danger small">
                <i class="bi bi-exclamation-circle me-1"></i> ${msg}
            </div>
        `;
    }

    renderResults(items, query) {
        if (!items || items.length === 0) {
            this.container.innerHTML = `
                <div class="p-3 text-center text-muted small">
                    <i class="bi bi-search me-1"></i> No matching products found for "<strong>${this.escapeHtml(query)}</strong>"
                </div>
            `;
            return;
        }

        let html = '<div class="list-group list-group-flush">';
        items.forEach((item, idx) => {
            const stockDisplay = item.track_stock ? `${item.stock} ${item.unit}` : 'Unlimited';
            const stockBadgeClass = item.stock <= 0 ? 'bg-danger-subtle text-danger' : 'bg-light text-secondary border';
            const price = parseFloat(item.effective_price || item.cost_price || 0).toFixed(2);
            const salePrice = parseFloat(item.sale_price || 0).toFixed(2);

            html += `
                <a href="javascript:void(0)" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2 pos-search-item" data-index="${idx}">
                    <div class="d-flex align-items-center me-2 overflow-hidden">
                        <div class="pos-search-thumb rounded bg-light border me-2 d-flex align-items-center justify-content-center text-secondary" style="width:38px; height:38px; flex-shrink:0;">
                            ${item.image ? `<img src="${item.image}" alt="" style="width:100%; height:100%; object-fit:cover;" class="rounded">` : '<i class="bi bi-box-seam fs-6"></i>'}
                        </div>
                        <div class="text-truncate">
                            <div class="fw-semibold text-dark text-truncate small">${this.highlightMatch(item.name, query)}</div>
                            <div class="d-flex align-items-center gap-2 font-monospace text-muted" style="font-size:11px;">
                                <span><i class="bi bi-upc-scan me-1"></i>${this.highlightMatch(item.barcode, query)}</span>
                                ${item.sku && item.sku !== '—' ? `<span>| SKU: ${this.highlightMatch(item.sku, query)}</span>` : ''}
                                ${item.is_variation ? `<span class="badge bg-info-subtle text-info border">Var</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0 ms-2">
                        <div class="fw-bold text-primary small">৳ ${price}</div>
                        <div class="d-flex align-items-center justify-content-end gap-1 mt-1">
                            <span class="badge ${stockBadgeClass}" style="font-size:10px;">Stock: ${stockDisplay}</span>
                        </div>
                    </div>
                </a>
            `;
        });
        html += '</div>';

        this.container.innerHTML = html;

        // Attach click listeners to result rows
        const rows = this.container.querySelectorAll('.pos-search-item');
        rows.forEach((row) => {
            row.addEventListener('click', (e) => {
                e.preventDefault();
                const index = parseInt(row.getAttribute('data-index'), 10);
                if (this.currentResults[index]) {
                    this.selectItem(this.currentResults[index]);
                }
            });
        });
    }

    updateHighlightedItem() {
        const rows = this.container.querySelectorAll('.pos-search-item');
        rows.forEach((row, idx) => {
            if (idx === this.selectedIndex) {
                row.classList.add('active');
                row.scrollIntoView({ block: 'nearest' });
            } else {
                row.classList.remove('active');
            }
        });
    }

    selectItem(item) {
        this.onSelect(item);
        if (this.autoClearOnSelect) {
            this.input.value = '';
        }
        this.hideDropdown();
        this.selectedIndex = -1;
        this.input.focus();
    }

    showDropdown() {
        this.container.style.display = 'block';
    }

    hideDropdown() {
        this.container.style.display = 'none';
        this.selectedIndex = -1;
    }

    highlightMatch(text, query) {
        if (!text || !query) return this.escapeHtml(text || '');
        const escapedQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex = new RegExp(`(${escapedQuery})`, 'gi');
        return this.escapeHtml(text).replace(regex, '<span class="bg-warning-subtle text-dark fw-bold">$1</span>');
    }

    escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
}

window.UniversalProductSearch = UniversalProductSearch;
