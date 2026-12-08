document.addEventListener('alpine:init', () => {
    Alpine.data('scheduleCountdown', (target, phase) => ({
        remaining: '',
        phase,
        timer: null,
        init() {
            const deadline = new Date(target).getTime();
            const update = () => {
                const difference = deadline - Date.now();
                if (difference <= 0) {
                    this.remaining = this.phase === 'opening' ? 'Pendaftaran sedang dibuka' : 'Pendaftaran telah ditutup';
                    window.clearInterval(this.timer);
                    return;
                }
                const days = Math.floor(difference / 86400000);
                const hours = Math.floor((difference % 86400000) / 3600000);
                const minutes = Math.floor((difference % 3600000) / 60000);
                this.remaining = `${days} hari ${hours} jam ${minutes} menit`;
            };
            update();
            this.timer = window.setInterval(update, 60000);
        },
        destroy() {
            window.clearInterval(this.timer);
        },
    }));

    Alpine.data('registrationWizard', (initialStep, savedAt, isRevision) => ({
        step: initialStep || 1,
        savedAt: savedAt || '',
        isRevision: Boolean(isRevision),
        saving: false,
        uploadProgress: {},
        previewUrls: {},
        errors: {},
        retryFiles: {},
        errorMessage: '',
        validateField(event) {
            const field = event.target;
            if (!field.name) return;
            let message = '';
            if (field.required && !field.value.trim()) message = 'Bagian ini wajib diisi.';
            else if (field.name === 'nisn' && !/^\d{10}$/.test(field.value)) message = 'NISN harus 10 angka. Cek di rapor atau kartu NISN.';
            else if (field.name === 'nik' && field.value && !/^\d{16}$/.test(field.value)) message = 'NIK harus 16 angka. Periksa kembali Kartu Keluarga.';
            this.errors[field.name] = message;
        },
        retryUpload(type) {
            this.uploadFile(type, this.retryFiles[type]);
        },
        async uploadFile(type, file) {
            if (!file) return;
            this.retryFiles[type] = file;
            if (file.type.startsWith('image/')) this.previewUrls[type] = URL.createObjectURL(file);
            this.uploadProgress[type] = 0;
            let upload = file;
            if (file.type.startsWith('image/') && file.size > 1700000) {
                try {
                    const bitmap = await createImageBitmap(file);
                    const canvas = document.createElement('canvas');
                    const scale = Math.min(1, 1800 / Math.max(bitmap.width, bitmap.height));
                    canvas.width = Math.round(bitmap.width * scale);
                    canvas.height = Math.round(bitmap.height * scale);
                    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                    const compressed = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.78));
                    if (compressed && compressed.size < file.size) upload = new File([compressed], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' });
                } catch (_) {
                    this.$dispatch('wizard-error', 'Foto tidak dapat diproses. Coba pilih berkas lain.');
                    return;
                }
            }
            if (upload.size > 2097152) {
                this.$dispatch('wizard-error', 'Ukuran berkas melebihi 2 MB. Kompres atau pilih berkas yang lebih kecil.');
                return;
            }
            const data = new FormData();
            data.append('type', type);
            data.append('file', upload);
            const request = new XMLHttpRequest();
            request.open('POST', this.$refs.registrationForm.dataset.uploadUrl);
            request.responseType = 'json';
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-CSRF-TOKEN', this.$refs.registrationForm.querySelector('[name="_token"]').value);
            request.upload.onprogress = event => {
                if (event.lengthComputable) this.uploadProgress[type] = Math.round(event.loaded / event.total * 100);
            };
            request.onload = () => {
                if (request.status >= 200 && request.status < 300) {
                    this.uploadProgress[type] = 100;
                    const returnUrl = new URL(window.location.href);
                    returnUrl.searchParams.set('step', '3');
                    window.location.assign(returnUrl.toString());
                } else {
                    const errors = request.response && request.response.errors;
                    const message = (errors && (errors.file?.[0] || errors.type?.[0]))
                        || (request.response && request.response.message)
                        || 'Unggah gagal. Periksa koneksi lalu pilih Coba lagi.';
                    this.$dispatch('wizard-error', message);
                    this.uploadProgress[type] = -1;
                }
            };
            request.onerror = () => {
                this.$dispatch('wizard-error', 'Koneksi terputus. Berkas belum tersimpan; tekan Coba lagi.');
                this.uploadProgress[type] = -1;
            };
            request.send(data);
        },
        async saveAndGo(next) {
            const form = this.$refs.registrationForm;
            const payload = new FormData();
            const activeStep = form.querySelector(`[data-step="${this.step}"]`);
            if (activeStep) {
                for (const input of activeStep.querySelectorAll('[required]')) {
                    if (!input.checkValidity()) {
                        this.validateField({ target: input });
                        input.focus();
                        return;
                    }
                }
            }
            payload.append('_token', form.querySelector('[name="_token"]').value);
            if (activeStep) {
                activeStep.querySelectorAll('input, select, textarea').forEach(input => {
                    if (input.type !== 'file' && input.name && (input.type !== 'checkbox' || input.checked)) payload.append(input.name, input.value);
                });
            }
            payload.set('step', this.step);
            this.saving = true;
            try {
                const response = await fetch(form.dataset.saveUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value, 'Accept': 'application/json' },
                    body: payload,
                });
                if (!response.ok) {
                    const body = await response.json();
                    const first = body.errors && Object.keys(body.errors)[0];
                    if (first) {
                        const input = form.querySelector(`[name="${first}"]`);
                        if (input) input.focus();
                        this.errors[first] = body.errors[first][0];
                        this.$dispatch('wizard-error', body.errors[first][0]);
                    }
                    return;
                }
                this.savedAt = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(new Date());
                this.step = next;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (_) {
                this.$dispatch('wizard-error', 'Koneksi terputus. Isian tetap ada; coba simpan lagi.');
            } finally {
                this.saving = false;
            }
        },
    }));
});
