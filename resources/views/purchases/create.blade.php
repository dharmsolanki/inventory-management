<x-app-layout>
    <x-slot name="header">New Purchase</x-slot>

    <div x-data="purchase(@js($cfg))" x-init="$nextTick(() => $refs.scan.focus())">

        <div class="alert alert-danger" x-show="errMsg" x-cloak x-text="errMsg"></div>

        <div class="bill-grid">

            {{-- LEFT: add items --}}
            <div>
                <div class="card" style="margin-bottom:14px;">
                    <div class="card-body">
                        <div class="scan-wrap">
                            <label class="label" for="scan">Product naam likho ya barcode scan karo</label>
                            <input class="input" id="scan" type="text" x-ref="scan" x-model="code"
                                   autocomplete="off" placeholder="Search / scan..."
                                   style="font-size:16px;padding:10px 12px;"
                                   @keydown.enter.prevent="scan()"
                                   @input="typeahead()">

                            <div class="suggest" x-show="suggestions.length" x-cloak>
                                <template x-for="s in suggestions" :key="s.id">
                                    <button type="button" @click="code = ''; add(s)">
                                        <span style="display:flex;align-items:center;gap:8px;">
                                            <template x-if="s.image">
                                                <img :src="s.image" class="thumb" style="width:32px;height:32px;" alt="">
                                            </template>
                                            <template x-if="!s.image">
                                                <span class="thumb thumb-empty" style="width:32px;height:32px;" x-text="s.name.charAt(0).toUpperCase()"></span>
                                            </template>
                                            <span x-text="s.name"></span>
                                        </span>
                                        <span style="color:var(--c-muted);" x-text="'stock ' + s.stock"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="error" x-show="msg" x-text="msg" x-cloak style="margin-top:8px;font-size:13px;"></div>
                    </div>
                </div>

                <div class="card">
                    <div class="tbl-wrap">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th style="width:150px;">Qty</th>
                                    <th style="width:130px;">Rate (₹)</th>
                                    <th class="num">Amount</th>
                                    <th style="width:44px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(it, i) in items" :key="it.id">
                                    <tr>
                                        <td>
                                            <div style="display:flex;align-items:center;gap:8px;">
                                                <template x-if="it.image">
                                                    <img :src="it.image" class="thumb" style="width:36px;height:36px;" alt="">
                                                </template>
                                                <template x-if="!it.image">
                                                    <span class="thumb thumb-empty" style="width:36px;height:36px;" x-text="it.name.charAt(0).toUpperCase()"></span>
                                                </template>
                                                <span x-text="it.name"></span>
                                            </div>
                                        </td>
                                        <td>
                                            <input class="input qty-input" type="number" step="0.001" min="0.001"
                                                   x-model.number="it.qty"
                                                   @blur="if (!(num(it.qty) > 0)) it.qty = 1"
                                                   @keydown.enter.prevent="$refs.scan.focus()">
                                            <span style="color:var(--c-muted);font-size:12px;" x-text="it.unit"></span>
                                        </td>
                                        <td>
                                            <input class="input" type="number" step="0.01" min="0" placeholder="0.00"
                                                   style="width:110px;padding:5px 8px;"
                                                   x-model.number="it.rate"
                                                   @keydown.enter.prevent="$refs.scan.focus()">
                                        </td>
                                        <td class="num" x-text="'₹' + fmt(lineAmount(it))"></td>
                                        <td><button type="button" class="btn btn-light btn-sm" @click="remove(i)" aria-label="Remove">&times;</button></td>
                                    </tr>
                                </template>
                                <tr x-show="items.length === 0">
                                    <td colspan="5" style="text-align:center;color:var(--c-muted);padding:28px;">
                                        Jo maal aaya uska product search karo ya scan karo.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- RIGHT: details + total --}}
            <div>
                <div class="card" style="margin-bottom:14px;">
                    <div class="card-head">Purchase details</div>
                    <div class="card-body">
                        <div class="field">
                            <label class="label" for="pdate">Date *</label>
                            <input class="input" id="pdate" type="date" x-model="date" :max="cfg.today">
                        </div>
                        <div class="field">
                            <label class="label" for="supplier">Supplier (optional)</label>
                            <input class="input" id="supplier" type="text" maxlength="150" x-model="supplier">
                        </div>
                        <div class="field">
                            <label class="label" for="billno">Bill no (optional)</label>
                            <input class="input" id="billno" type="text" maxlength="50" x-model="billNo">
                        </div>
                        <div class="field" style="margin-bottom:0;">
                            <label class="label" for="pnotes">Note (optional)</label>
                            <input class="input" id="pnotes" type="text" maxlength="255" x-model="notes">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">Summary</div>
                    <div class="card-body">
                        <div class="sum-row"><span>Items</span><span x-text="items.length"></span></div>
                        <div class="sum-row sum-total"><span>Total</span><span x-text="'₹' + fmt(total)"></span></div>

                        <div class="alert alert-danger" style="margin:12px 0 0;" x-show="items.length && rateMissing" x-cloak>
                            Har item ka rate daalo (free ho to 0).
                        </div>

                        <button type="button" class="btn" style="width:100%;margin-top:14px;"
                                :disabled="!items.length || rateMissing || saving" @click="save()">
                            <span x-text="saving ? 'Saving...' : 'Save purchase'"></span>
                        </button>
                        <div style="color:var(--c-muted);font-size:12px;margin-top:8px;">
                            Save karte hi products ka stock badh jayega.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function purchase(cfg) {
            const r2 = (v) => Math.round((Number(v) + Number.EPSILON) * 100) / 100;

            return {
                cfg: cfg,
                items: [],
                date: cfg.today,
                supplier: '',
                billNo: '',
                notes: '',
                code: '',
                msg: '',
                errMsg: '',
                suggestions: [],
                saving: false,
                timer: null,

                num(v) { return Number(v) || 0; },

                fmt(v) {
                    return Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                lineAmount(it) {
                    return r2(this.num(it.qty) * this.num(it.rate));
                },

                get total() {
                    return r2(this.items.reduce((s, it) => s + this.lineAmount(it), 0));
                },

                get rateMissing() {
                    return this.items.some(it => it.rate === '' || it.rate === null || it.rate === undefined);
                },

                async lookup(q) {
                    const res = await fetch(cfg.productsUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('Server error');
                    return await res.json();
                },

                typeahead() {
                    clearTimeout(this.timer);
                    this.msg = '';
                    const q = this.code.trim();
                    if (q.length < 2) { this.suggestions = []; return; }

                    this.timer = setTimeout(async () => {
                        try {
                            const data = await this.lookup(q);
                            if (this.code.trim() === q) this.suggestions = data.items;
                        } catch (e) { /* ignore */ }
                    }, 250);
                },

                async scan() {
                    clearTimeout(this.timer);
                    const q = this.code.trim();
                    if (!q) return;

                    this.code = '';
                    this.$refs.scan.value = '';
                    this.suggestions = [];
                    this.msg = '';

                    try {
                        const data = await this.lookup(q);

                        if (data.items.length === 0) {
                            this.msg = 'Product nahi mila: ' + q;
                            return;
                        }

                        if (data.exact || data.items.length === 1) {
                            this.add(data.items[0]);
                        } else {
                            this.suggestions = data.items;
                        }
                    } catch (e) {
                        this.msg = 'Server se connect nahi hua. Dobara try karo: ' + q;
                    }
                },

                add(p) {
                    const found = this.items.find(i => i.id === p.id);
                    if (found) {
                        found.qty = Math.round((this.num(found.qty) + 1) * 1000) / 1000;
                    } else {
                        this.items.push({ id: p.id, name: p.name, unit: p.unit, image: p.image, qty: 1, rate: '' });
                    }

                    this.msg = '';
                    this.errMsg = '';
                    this.suggestions = [];
                    this.$refs.scan.focus();
                },

                remove(i) {
                    this.items.splice(i, 1);
                    this.$refs.scan.focus();
                },

                async save() {
                    if (this.saving || !this.items.length || this.rateMissing) return;

                    this.saving = true;
                    this.errMsg = '';

                    try {
                        const res = await fetch(cfg.storeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({
                                purchase_date: this.date,
                                supplier_name: this.supplier || null,
                                bill_no: this.billNo || null,
                                notes: this.notes || null,
                                items: this.items.map(i => ({
                                    product_id: i.id,
                                    qty: this.num(i.qty),
                                    rate: this.num(i.rate),
                                })),
                            }),
                        });

                        const data = await res.json().catch(() => ({}));

                        if (res.ok) {
                            window.location.href = data.url;
                            return;
                        }

                        if (res.status === 422) {
                            const errs = data.errors ? Object.values(data.errors).flat() : [];
                            this.errMsg = errs[0] || data.message || 'Purchase save nahi hui.';
                        } else {
                            this.errMsg = 'Server error. Purchase save nahi hui, dobara try karo.';
                        }
                    } catch (e) {
                        this.errMsg = 'Server se connect nahi hua. Purchase save nahi hui.';
                    }

                    this.saving = false;
                },
            };
        }
    </script>
</x-app-layout>