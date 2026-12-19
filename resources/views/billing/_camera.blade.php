<div x-data="cameraScanner()"
     @open-camera.window="open()"
     @scan-result.window="result($event.detail)">

    <div class="cam-overlay" x-show="isOpen" x-cloak>
        <div class="cam-bar">
            <strong>Barcode scan</strong>
            <button type="button" class="btn btn-light btn-sm" @click="close()">Done</button>
        </div>

        <div class="cam-view">
            <video x-ref="video" playsinline muted autoplay></video>
            <div class="cam-frame"></div>
        </div>

        <div class="cam-status" :class="ok ? 'ok' : 'bad'" x-text="status"></div>
        <div class="cam-sum" x-text="summary"></div>
    </div>
</div>

<script>
    function cameraScanner() {
        return {
            isOpen: false,
            ok: true,
            busy: false,
            status: '',
            summary: '',
            controls: null,
            lastCode: '',
            lastAt: 0,
            closeTimer: null,

            async open() {
                clearTimeout(this.closeTimer);

                this.isOpen = true;
                this.ok = true;
                this.busy = false;
                this.summary = '';
                this.lastCode = '';
                this.lastAt = 0;

                if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.ok = false;
                    this.status = 'Camera ke liye HTTPS chahiye (ya PC par localhost). Is address par camera nahi khul sakta.';
                    return;
                }

                this.status = 'Camera shuru ho raha hai...';
                await this.$nextTick();

                try {
                    const mod = await window.loadScanner();
                    this.controls = await mod.startScanner(this.$refs.video, (code) => this.onCode(code));
                    this.status = 'Barcode camera ke saamne rakho';
                } catch (e) {
                    this.ok = false;
                    if (e && e.name === 'NotAllowedError') {
                        this.status = 'Camera ki permission nahi mili. Browser ki address bar me camera allow karo.';
                    } else if (e && e.name === 'NotFoundError') {
                        this.status = 'Camera nahi mila.';
                    } else {
                        this.status = 'Camera shuru nahi hua. Page refresh karke dobara try karo.';
                    }
                }
            },

            onCode(code) {
                // pichla code abhi process ho raha hai, naya mat lo
                if (this.busy) return;

                const now = Date.now();

                // same barcode 2 second tak dobara nahi
                if (code === this.lastCode && now - this.lastAt < 2000) {
                    return;
                }

                this.lastCode = code;
                this.lastAt = now;
                this.busy = true;

                if (navigator.vibrate) {
                    navigator.vibrate(60);
                }

                window.dispatchEvent(new CustomEvent('barcode-scanned', { detail: code }));
            },

            result(r) {
                this.ok = !!r.ok;
                this.status = (r.ok ? '✓ ' : '✗ ') + r.text;
                this.summary = 'Bill: ' + r.count + ' items · ₹' + r.total;

                if (r.added) {
                    // product add ho gaya: result thodi der dikhao, phir camera band
                    // (busy true hi rehta hai, taaki wahi barcode dobara add na ho)
                    this.closeTimer = setTimeout(() => this.close(), 700);
                } else {
                    // nahi mila: camera khula rahe, dobara scan kar sako
                    this.busy = false;
                }
            },

            close() {
                clearTimeout(this.closeTimer);

                if (this.controls) {
                    try { this.controls.stop(); } catch (e) { /* ignore */ }
                    this.controls = null;
                }

                this.isOpen = false;
            },
        };
    }
</script>