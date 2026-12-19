<x-app-layout>
    <x-slot name="header">Billing</x-slot>

    <div class="has-bill-bar" x-data="billing(@js($cfg))" x-init="$nextTick(() => focusScan())" @click.window="refocus($event)"
        @barcode-scanned.window="onCamCode($event.detail)">

        <div class="alert alert-success" x-show="saved" x-cloak>
            <span x-text="saved"></span>
            <a :href="savedUrl" target="_blank" style="margin-left:10px;font-weight:600;">View / Print</a>
        </div>
        <div class="alert alert-danger" x-show="errMsg" x-cloak x-text="errMsg"></div>
        
        <div class="bill-bar" x-show="items.length" x-cloak>
            <div>
                <div class="bar-total" x-text="'₹' + fmt(totals.total)"></div>
                <div class="bar-sub" x-text="items.length + (items.length === 1 ? ' item' : ' items')"></div>
            </div>
            <button type="button" class="btn"
                :disabled="!items.length || stockIssue || discIssue || billDisc.bad || saving"
                @click="save()">
                <span x-text="saving ? 'Saving...' : 'Save bill'"></span>
            </button>
        </div>

        <div class="bill-grid">

            {{-- LEFT: scan + cart --}}
            <div>
                <div class="card" style="margin-bottom:14px;">
                    <div class="card-body">
                        <button type="button" class="btn cam-btn" @click="$dispatch('open-camera')">
                            Camera se scan karo
                        </button>
                        <div class="scan-wrap">
                            <label class="label" for="scan">Barcode scan karo ya product naam likho</label>
                            <input class="input" id="scan" type="text" x-ref="scan" x-model="code"
                                autocomplete="off" placeholder="Scan / search..."
                                style="font-size:16px;padding:10px 12px;" @keydown.enter.prevent="scan()"
                                @input="typeahead()">

                            <div class="suggest" x-show="suggestions.length" x-cloak>
                                <template x-for="s in suggestions" :key="s.id">
                                    <button type="button" @click="code = ''; add(s)">
                                        <span style="display:flex;align-items:center;gap:8px;">
                                            <template x-if="s.image">
                                                <img :src="s.image" class="thumb"
                                                    style="width:32px;height:32px;" alt="">
                                            </template>
                                            <template x-if="!s.image">
                                                <span class="thumb thumb-empty" style="width:32px;height:32px;"
                                                    x-text="s.name.charAt(0).toUpperCase()"></span>
                                            </template>
                                            <span x-text="s.name"></span>
                                        </span>
                                        <span style="color:var(--c-muted);"
                                            x-text="'₹' + fmt(s.price) + ' · stock ' + s.stock"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="error" x-show="msg" x-text="msg" x-cloak
                            style="margin-top:8px;font-size:13px;"></div>

                    </div>
                </div>

                <div class="card">
                    <div class="tbl-wrap">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="num">Price</th>
                                    <th style="width:120px;">Qty</th>
                                    <th style="width:190px;">Discount</th>
                                    <th class="num" x-show="gstOn">GST %</th>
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
                                                    <img :src="it.image" class="thumb"
                                                        style="width:36px;height:36px;" alt="">
                                                </template>
                                                <template x-if="!it.image">
                                                    <span class="thumb thumb-empty" style="width:36px;height:36px;"
                                                        x-text="it.name.charAt(0).toUpperCase()"></span>
                                                </template>
                                                <span x-text="it.name"></span>
                                            </div>
                                            <div class="error" x-show="num(it.qty) > it.stock" x-cloak>
                                                Stock kam hai: sirf <span x-text="it.stock"></span> <span
                                                    x-text="it.unit"></span> available
                                            </div>
                                        </td>
                                        <td class="num" x-text="'₹' + fmt(it.price)"></td>
                                        <td>
                                            <input class="input qty-input" type="number" step="0.001" min="0.001"
                                                x-model.number="it.qty" @blur="if (!(num(it.qty) > 0)) it.qty = 1"
                                                @keydown.enter.prevent="focusScan()">
                                            <span style="color:var(--c-muted);font-size:12px;" x-text="it.unit"></span>
                                        </td>
                                        <td>
                                            <div style="display:flex;gap:4px;">
                                                <select class="select" style="width:62px;padding:5px 4px;"
                                                    x-model="it.dtype">
                                                    <option value="percent">%</option>
                                                    <option value="amount">₹</option>
                                                </select>
                                                <input class="input" type="number" step="0.01" min="0"
                                                    style="width:90px;padding:5px 8px;" placeholder="0"
                                                    x-model.number="it.dval" @keydown.enter.prevent="focusScan()">
                                            </div>
                                            <div class="error" x-show="discBad(it)" x-cloak>Discount zyada hai</div>
                                        </td>
                                        <td class="num" x-show="gstOn" x-text="it.gst_rate"></td>
                                        <td class="num" x-text="'₹' + fmt(lineTaxable(it))"></td>
                                        <td><button type="button" class="btn btn-light btn-sm" @click="remove(i)"
                                                aria-label="Remove">&times;</button></td>
                                    </tr>
                                </template>
                                <tr x-show="items.length === 0">
                                    <td :colspan="gstOn ? 7 : 6"
                                        style="text-align:center;color:var(--c-muted);padding:28px;">
                                        Barcode scan karo ya product naam search karo.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- RIGHT: customer + totals --}}
            <div>
                <div class="card" style="margin-bottom:14px;">
                    <div class="card-head">Customer</div>
                    <div class="card-body">
                        <div class="field">
                            <select class="select" x-model="customerId">
                                <option value="">Walk-in customer</option>
                                <template x-for="c in customers" :key="c.id">
                                    <option :value="String(c.id)"
                                        x-text="c.name + (c.phone ? ' (' + c.phone + ')' : '')"></option>
                                </template>
                            </select>
                        </div>
                        <div style="font-size:12px;color:var(--c-muted);" x-show="customer" x-cloak>
                            <span x-text="customer && customer.state ? customer.state : 'State nahi diya'"></span>
                            <span x-show="customer && customer.gstin"> · GSTIN: <span
                                    x-text="customer && customer.gstin"></span></span>
                        </div>

                        <div class="field" style="margin:12px 0 0;">
                            <label class="label" for="pay">Payment</label>
                            <select class="select" id="pay" x-model="payment">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">Bill summary</div>
                    <div class="card-body">

                        <div class="field" style="margin-bottom:12px;">
                            <label class="label">Bill discount</label>
                            <div style="display:flex;gap:6px;">
                                <select class="select" style="width:70px;" x-model="billDiscType">
                                    <option value="percent">%</option>
                                    <option value="amount">₹</option>
                                </select>
                                <input class="input" type="number" step="0.01" min="0" placeholder="0"
                                    x-model.number="billDiscVal">
                            </div>
                            <div class="error" x-show="billDisc.bad" x-cloak>Bill discount bill ki amount se zyada
                                hai</div>
                        </div>

                        <div class="sum-row"><span>Items</span><span x-text="items.length"></span></div>
                        <div class="sum-row" x-show="totals.itemDiscount > 0"><span>Item discount</span><span
                                x-text="'− ₹' + fmt(totals.itemDiscount)"></span></div>
                        <div class="sum-row" x-show="totals.billDiscount > 0"><span>Bill discount</span><span
                                x-text="'− ₹' + fmt(totals.billDiscount)"></span></div>
                        <div class="sum-row"><span>Taxable amount</span><span
                                x-text="'₹' + fmt(totals.taxable)"></span></div>

                        <template x-if="gstOn && !isIgst">
                            <div>
                                <div class="sum-row"><span>CGST</span><span x-text="'₹' + fmt(totals.cgst)"></span>
                                </div>
                                <div class="sum-row"><span>SGST</span><span x-text="'₹' + fmt(totals.sgst)"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="gstOn && isIgst">
                            <div class="sum-row"><span>IGST</span><span x-text="'₹' + fmt(totals.igst)"></span></div>
                        </template>

                        <div class="sum-row" x-show="totals.roundOff !== 0">
                            <span>Round off</span><span x-text="fmt(totals.roundOff)"></span>
                        </div>
                        <div class="sum-row sum-total"><span>Total</span><span
                                x-text="'₹' + fmt(totals.total)"></span></div>

                        <div style="font-size:12px;color:var(--c-muted);margin-top:8px;" x-text="taxNote"></div>

                        <div class="alert alert-danger" style="margin:12px 0 0;" x-show="stockIssue" x-cloak>
                            Kuch items ki qty stock se zyada hai.
                        </div>
                        <div class="alert alert-danger" style="margin:12px 0 0;" x-show="discIssue" x-cloak>
                            Kisi item ka discount uski amount se zyada hai.
                        </div>

                        <button type="button" class="btn" style="width:100%;margin-top:14px;"
                            :disabled="!items.length || stockIssue || discIssue || billDisc.bad || saving"
                            @click="save()">
                            <span x-text="saving ? 'Saving...' : 'Save bill'"></span>
                        </button>
                        <button type="button" class="btn btn-light" style="width:100%;margin-top:8px;"
                            @click="clearAll()" x-show="items.length" x-cloak>
                            Clear bill
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('billing._camera')
    <script>
        function billing(cfg) {
            const r2 = (v) => Math.round((Number(v) + Number.EPSILON) * 100) / 100;

            return {
                gstOn: cfg.gstOn,
                businessState: cfg.businessState,
                customers: cfg.customers,
                customerId: '',
                payment: 'cash',
                items: [],
                code: '',
                msg: '',
                suggestions: [],
                timer: null,
                saving: false,
                saved: '',
                savedUrl: '#',
                errMsg: '',
                billDiscType: 'percent',
                billDiscVal: '',

                num(v) {
                    return Number(v) || 0;
                },

                focusScan() {
                    // phone par keyboard na khule, isliye sirf mouse wale device par focus
                    if (!window.matchMedia('(pointer: fine)').matches) return;
                    const el = this.$refs.scan;
                    if (el) el.focus();
                },

                async addByCode(q) {
                    try {
                        const data = await this.lookup(q);

                        if (data.items.length === 0) {
                            return {
                                ok: false,
                                added: false,
                                text: 'Product nahi mila: ' + q
                            };
                        }

                        if (data.exact || data.items.length === 1) {
                            const p = data.items[0];
                            this.add(p);

                            const it = this.items.find(i => i.id === p.id);
                            const low = it && this.num(it.qty) > it.stock;

                            return {
                                ok: !low,
                                added: true,
                                text: p.name + (low ? ' (stock kam hai)' : '')
                            };
                        }

                        return {
                            ok: false,
                            added: false,
                            text: 'Ek se zyada products mile, naam se search karo.'
                        };
                    } catch (e) {
                        return {
                            ok: false,
                            added: false,
                            text: 'Server se connect nahi hua.'
                        };
                    }
                },

                async onCamCode(code) {
                    const r = await this.addByCode(String(code).trim());

                    window.dispatchEvent(new CustomEvent('scan-result', {
                        detail: {
                            ok: r.ok,
                            added: r.added,
                            text: r.text,
                            count: this.items.length,
                            total: this.fmt(this.totals.total),
                        },
                    }));
                },

                fmt(v) {
                    return Number(v).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                refocus(e) {
                    if (e.target.closest('input, select, textarea, button, a, label')) return;
                    this.focusScan();
                },

                get customer() {
                    return this.customers.find(c => String(c.id) === String(this.customerId)) || null;
                },

                get isIgst() {
                    return this.gstOn && !!this.customer && !!this.customer.state &&
                        !!this.businessState && this.customer.state !== this.businessState;
                },

                get taxNote() {
                    if (!this.gstOn) return 'Business GST registered nahi hai, isliye tax nahi lagega.';
                    return this.isIgst ? 'Dusre state ka customer: IGST lagega.' :
                        'Same state / walk-in: CGST + SGST lagega.';
                },

                get stockIssue() {
                    return this.items.some(it => this.num(it.qty) > it.stock);
                },

                lineGross(it) {
                    return r2(this.num(it.qty) * it.price);
                },

                lineDisc(it) {
                    const v = this.num(it.dval);
                    if (v <= 0) return 0;
                    return it.dtype === 'percent' ? r2(this.lineGross(it) * v / 100) : r2(v);
                },

                discBad(it) {
                    if (it.dtype === 'percent' && this.num(it.dval) > 100) return true;
                    return this.lineDisc(it) > this.lineGross(it);
                },

                get discIssue() {
                    return this.items.some(it => this.discBad(it));
                },

                lineTaxable(it) {
                    return r2(this.lineGross(it) - this.lineDisc(it));
                },

                // bill discount: items par baanta hua (paise me, largest remainder)
                get billDisc() {
                    const bases = this.items.map(it => Math.round(this.lineTaxable(it) * 100));
                    const B = bases.reduce((a, b) => a + b, 0);
                    const v = this.num(this.billDiscVal);
                    const none = {
                        amount: 0,
                        shares: bases.map(() => 0),
                        bad: false
                    };

                    if (v <= 0) return none;
                    if (B <= 0) return {
                        ...none,
                        bad: true
                    };
                    if (this.billDiscType === 'percent' && v > 100) return {
                        ...none,
                        bad: true
                    };

                    const D = this.billDiscType === 'percent' ? Math.round(B * v / 100) : Math.round(v * 100);
                    if (D > B) return {
                        ...none,
                        bad: true
                    };

                    const shares = bases.map(b => Math.floor(D * b / B));
                    const rem = D - shares.reduce((a, b) => a + b, 0);
                    const order = bases
                        .map((b, i) => ({
                            i: i,
                            f: (D * b) % B
                        }))
                        .sort((x, y) => (y.f - x.f) || (x.i - y.i));

                    for (let k = 0; k < rem; k++) shares[order[k].i]++;

                    return {
                        amount: D,
                        shares: shares,
                        bad: false
                    };
                },

                get totals() {
                    const bd = this.billDisc;
                    let taxable = 0,
                        cgst = 0,
                        sgst = 0,
                        igst = 0,
                        itemDisc = 0;

                    this.items.forEach((it, i) => {
                        const tp = Math.round(this.lineTaxable(it) * 100) - bd.shares[i];
                        taxable += tp;
                        itemDisc += Math.round(this.lineDisc(it) * 100);

                        if (this.gstOn && it.gst_rate > 0) {
                            const tax = Math.round(tp * it.gst_rate / 100);
                            if (this.isIgst) {
                                igst += tax;
                            } else {
                                const half = Math.round(tax / 2);
                                cgst += half;
                                sgst += tax - half;
                            }
                        }
                    });

                    const raw = taxable + cgst + sgst + igst;
                    const total = Math.round(raw / 100) * 100;
                    const c = (v) => v / 100;

                    return {
                        taxable: c(taxable),
                        cgst: c(cgst),
                        sgst: c(sgst),
                        igst: c(igst),
                        itemDiscount: c(itemDisc),
                        billDiscount: c(bd.amount),
                        total: c(total),
                        roundOff: c(total - raw),
                    };
                },

                async lookup(q) {
                    const res = await fetch(cfg.productsUrl + '?q=' + encodeURIComponent(q), {
                        headers: {
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('Server error');
                    return await res.json();
                },

                typeahead() {
                    clearTimeout(this.timer);
                    this.msg = '';
                    const q = this.code.trim();
                    if (q.length < 2) {
                        this.suggestions = [];
                        return;
                    }

                    this.timer = setTimeout(async () => {
                        try {
                            const data = await this.lookup(q);
                            if (this.code.trim() === q) this.suggestions = data.items;
                        } catch (e) {
                            /* ignore typeahead errors */
                        }
                    }, 250);
                },

                async scan() {
                    clearTimeout(this.timer);
                    const q = this.code.trim();
                    if (!q) return;

                    // box turant khali (DOM me bhi), agle scan ke digits purane se na judein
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
                        this.msg = 'Server se connect nahi hua. Dobara scan karo: ' + q;
                    }
                },

                add(p) {
                    const found = this.items.find(i => i.id === p.id);
                    if (found) {
                        found.qty = Math.round((this.num(found.qty) + 1) * 1000) / 1000;
                    } else {
                        this.items.push({
                            ...p,
                            qty: 1,
                            dtype: 'percent',
                            dval: ''
                        });
                    }

                    this.msg = '';
                    this.saved = '';
                    this.errMsg = '';
                    this.suggestions = [];
                    this.focusScan();
                },

                remove(i) {
                    this.items.splice(i, 1);
                    this.focusScan();
                },

                clearAll() {
                    if (!confirm('Poora bill clear karna hai?')) return;
                    this.items = [];
                    this.customerId = '';
                    this.billDiscType = 'percent';
                    this.billDiscVal = '';
                    this.focusScan();
                },

                async save() {
                    if (this.saving || !this.items.length) return;

                    this.saving = true;
                    this.errMsg = '';
                    this.saved = '';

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
                                items: this.items.map(i => ({
                                    product_id: i.id,
                                    qty: this.num(i.qty),
                                    discount_type: this.num(i.dval) > 0 ? i.dtype : null,
                                    discount_value: this.num(i.dval),
                                })),
                                bill_discount_type: this.num(this.billDiscVal) > 0 ? this.billDiscType :
                                    null,
                                bill_discount_value: this.num(this.billDiscVal),
                                customer_id: this.customerId || null,
                                payment_method: this.payment,
                            }),
                        });

                        const data = await res.json().catch(() => ({}));

                        if (res.ok) {
                            this.saved = 'Bill saved: ' + data.invoice_no + ' · Total ₹' + this.fmt(data.total);
                            this.savedUrl = data.url;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            this.items = [];
                            this.customerId = '';
                            this.payment = 'cash';
                            this.billDiscType = 'percent';
                            this.billDiscVal = '';
                        } else if (res.status === 422) {
                            const errs = data.errors ? Object.values(data.errors).flat() : [];
                            this.errMsg = errs[0] || data.message || 'Bill save nahi hua.';
                        } else {
                            this.errMsg = 'Server error. Bill save nahi hua, dobara try karo.';
                        }
                    } catch (e) {
                        this.errMsg = 'Server se connect nahi hua. Bill save nahi hua.';
                    } finally {
                        this.saving = false;
                        this.focusScan();
                    }
                },
            };
        }
    </script>
</x-app-layout>
