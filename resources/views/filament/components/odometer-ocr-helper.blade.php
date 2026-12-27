<div
    x-data="{
        scanning: null,
        statusMsg: '',
        async ensureTesseract() {
            if (window.Tesseract) return window.Tesseract;
            await new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
                s.onload = resolve;
                s.onerror = reject;
                document.head.appendChild(s);
            });
            return window.Tesseract;
        },
        async scanField(targetField, inputId) {
            const input = document.getElementById(inputId);
            if (!input || !input.files || !input.files[0]) {
                this.statusMsg = 'Select an odometer image first to run OCR.';
                return;
            }
            this.scanning = targetField;
            this.statusMsg = 'Running browser OCR (free, local)...';
            try {
                const Tesseract = await this.ensureTesseract();
                const { data: { text } } = await Tesseract.recognize(input.files[0], 'eng', {
                    tessedit_char_whitelist: '0123456789.,'
                });
                const matches = (text || '').match(/\d+(?:[.,]\d+)?/g) || [];
                const best = matches
                    .map(m => m.replace(',', '.'))
                    .sort((a, b) => b.length - a.length)[0];
                if (best) {
                    $wire.set('data.' + targetField, parseFloat(best));
                    this.statusMsg = 'OCR detected: ' + best + ' km (verify & edit if needed).';
                } else {
                    this.statusMsg = 'No readable digits detected — please enter KM manually.';
                }
            } catch (e) {
                this.statusMsg = 'OCR unavailable — please enter KM manually.';
            } finally {
                this.scanning = null;
            }
        }
    }"
    class="rounded-lg border border-gray-200 dark:border-gray-700 p-3 bg-gray-50 dark:bg-gray-900/40"
>
    <div class="flex flex-wrap items-center gap-3">
        <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200 cursor-pointer px-3 py-1.5 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-100">
            <input id="ocr-start-file" type="file" accept="image/*" class="hidden" @change="scanField('start_odometer', 'ocr-start-file')" />
            <span x-text="scanning === 'start_odometer' ? 'Scanning Start...' : 'OCR Read Start KM'"></span>
        </label>

        <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200 cursor-pointer px-3 py-1.5 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-100">
            <input id="ocr-end-file" type="file" accept="image/*" class="hidden" @change="scanField('end_odometer', 'ocr-end-file')" />
            <span x-text="scanning === 'end_odometer' ? 'Scanning End...' : 'OCR Read End KM'"></span>
        </label>

        <span x-show="statusMsg" x-text="statusMsg" class="text-xs text-gray-600 dark:text-gray-300"></span>
    </div>
</div>
