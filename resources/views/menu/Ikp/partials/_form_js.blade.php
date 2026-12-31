<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('ikpForm');
    const risikoCfg = @json($risikoConfigJson);
    const anakUrlTemplate = @json(route('ikp.master.anak', ['master' => '__MASTER__']));
    const icdUrl = @json(route('ikp.icd10'));
    const initialFaktorSub = @json(array_values(old('faktor_sub', $selectedPivots['faktor_sub'] ?? [])));
    const initialFaktorSubSub = @json(array_values(old('faktor_subsub', $selectedPivots['faktor_subsub'] ?? [])));

    function escHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function stripNumPrefix(str) {
        return String(str ?? '').replace(/^\s*([0-9]+\.|[a-zA-Z]+\.)\s+/, '');
    }

    // ------------------------------------------------------------------
    // 1. Helper Validasi Visual (tanda seru di ATAS editbox, clear live, auto-scroll)
    // ------------------------------------------------------------------
    function findFieldContainer(el) {
        return el.closest('[class*="col-"]') || el.parentElement;
    }

    function setFieldError(el, msg) {
        if (!el) return;
        el.classList.add('is-invalid');
        const container = findFieldContainer(el);
        if (!container) return;

        // Tambahkan ikon tanda seru di atas editbox (pada label)
        const label = container.querySelector('.ikp-field-label');
        if (label && !label.querySelector('.ikp-top-err-icon')) {
            const icon = document.createElement('span');
            icon.className = 'ikp-top-err-icon';
            icon.title = msg || 'Kolom wajib diisi';
            icon.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i>';
            label.appendChild(icon);
        }

        // Pesan error singkat di bawah editbox (jangan dobel jika sudah ada server feedback)
        if (msg) {
            let msgEl = container.querySelector('.ikp-client-msg');
            if (!msgEl) {
                msgEl = document.createElement('div');
                msgEl.className = 'ikp-client-msg';
                container.appendChild(msgEl);
            }
            msgEl.textContent = msg;
            msgEl.style.display = 'block';
        }
    }

    function clearFieldError(el) {
        if (!el) return;
        el.classList.remove('is-invalid', 'border-danger');
        const container = findFieldContainer(el);
        if (!container) return;

        const stillInvalid = container.querySelector('.is-invalid, .border-danger');
        if (!stillInvalid) {
            const topIcon = container.querySelector('.ikp-top-err-icon');
            if (topIcon) topIcon.remove();
            container.querySelectorAll('.invalid-feedback, .ikp-client-msg, .text-danger.small.mt-1').forEach(fb => {
                fb.style.display = 'none';
            });
        }

        maybeDismissTopAlert();
    }

    function dismissTopDangerAlerts() {
        document.querySelectorAll('.page-content .alert.alert-danger').forEach(al => {
            al.style.transition = 'opacity 0.25s ease';
            al.style.opacity = '0';
            setTimeout(() => al.remove(), 260);
        });
    }

    function maybeDismissTopAlert() {
        if (!formEl) return;
        const remaining = formEl.querySelectorAll('.is-invalid, .border-danger');
        if (remaining.length === 0) {
            dismissTopDangerAlerts();
        }
    }

    function focusAndScrollTo(el) {
        if (!el) return;
        const pane = el.closest('.tab-pane');
        const doFocus = () => {
            const container = findFieldContainer(el) || el;
            container.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const focusable = el.matches('input, select, textarea')
                ? el
                : el.querySelector('input:not([disabled]), select:not([disabled]), textarea:not([disabled])');
            if (focusable) {
                setTimeout(() => focusable.focus({ preventScroll: true }), 180);
            }
        };

        if (pane && pane.id && !pane.classList.contains('active')) {
            const tabBtn = document.querySelector(`[data-bs-target="#${pane.id}"]`);
            if (tabBtn && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                setTimeout(doFocus, 180);
                return;
            }
        }
        doFocus();
    }

    // Inisialisasi ikon tanda seru di atas editbox untuk error dari server (jika ada)
    if (formEl) {
        const serverInvalids = formEl.querySelectorAll('.is-invalid, .border-danger');
        serverInvalids.forEach(el => setFieldError(el, null));

        // Jangan biarkan peringatan error di atas menempel terus (auto-hilang 6 detik)
        if (document.querySelector('.page-content .alert.alert-danger')) {
            setTimeout(dismissTopDangerAlerts, 6000);
        }

        // Langsung arahkan & fokus ke kolom pertama yang error jika kembali dari validasi server
        if (serverInvalids.length > 0) {
            setTimeout(() => focusAndScrollTo(serverInvalids[0]), 120);
        }
    }

    // ------------------------------------------------------------------
    // 2. Normalisasi Input Umur (hilangkan leading zero / blokir non-angka)
    // ------------------------------------------------------------------
    const umurInputs = Array.from(document.querySelectorAll('.ikp-umur-input'));
    umurInputs.forEach(inp => {
        inp.addEventListener('focus', function () {
            if (this.value === '0') {
                this.select();
            }
        });
        inp.addEventListener('input', function () {
            let clean = this.value.replace(/[^\d]/g, '');
            if (clean.length > 1) {
                clean = clean.replace(/^0+/, '') || '0';
            }
            if (this.value !== clean) {
                this.value = clean;
            }
            if (umurInputs.some(u => u.value.trim() !== '')) {
                umurInputs.forEach(u => clearFieldError(u));
            }
        });
    });

    // ------------------------------------------------------------------
    // 3. Auto-clear merah langsung saat pengguna mengisi/memilih kolom
    // ------------------------------------------------------------------
    if (formEl) {
        formEl.addEventListener('input', function (e) {
            const t = e.target;
            if (!t) return;
            if (t.matches('input.form-control, textarea.form-control')) {
                if (t.value.trim() !== '') {
                    clearFieldError(t);
                }
            }
        });

        formEl.addEventListener('change', function (e) {
            const t = e.target;
            if (!t) return;

            if (t.matches('select.form-select, input[type="date"], input[type="time"], input[type="datetime-local"]')) {
                if (t.value.trim() !== '') {
                    clearFieldError(t);
                }
            } else if (t.matches('input[type="checkbox"]')) {
                const grid = t.closest('.ikp-checkbox-grid') || t.closest('#faktor_sub_container') || t.closest('#faktor_subsub_container');
                if (grid && grid.querySelector('input[type="checkbox"]:checked')) {
                    clearFieldError(grid);
                }
            } else if (t.matches('input[type="radio"]')) {
                const wrap = t.closest('.ikp-radio-wrap');
                if (wrap) {
                    clearFieldError(wrap);
                }
            }

            // Sinkronisasi clear error tanggal insiden jika sudah >= tanggal pelayanan
            if (t.id === 'tgl_pelayanan' || t.id === 'tgl_insiden_date' || t.id === 'waktu_insiden_time') {
                const pel = document.getElementById('tgl_pelayanan');
                const insDate = document.getElementById('tgl_insiden_date');
                if (pel && insDate && pel.value && insDate.value && insDate.value >= pel.value) {
                    clearFieldError(insDate);
                }
            }
        });
    }

    // ------------------------------------------------------------------
    // 4. Validasi Client-Side Saat Klik Simpan -> Langsung Lompat ke Kolom Kosong
    // ------------------------------------------------------------------
    if (formEl) {
        formEl.addEventListener('submit', function (e) {
            // Bersihkan error client lama sebelum cek ulang
            formEl.querySelectorAll('.ikp-client-msg').forEach(m => m.remove());
            formEl.querySelectorAll('.ikp-top-err-icon').forEach(ic => ic.remove());
            formEl.querySelectorAll('.is-invalid, .border-danger').forEach(el => el.classList.remove('is-invalid', 'border-danger'));

            const invalids = [];

            function checkRequiredInput(selector, msg) {
                const el = formEl.querySelector(selector);
                if (!el || el.disabled) return;
                if (el.value.trim() === '') {
                    setFieldError(el, msg || 'Kolom ini wajib diisi.');
                    invalids.push(el);
                }
            }

            // Bagian A — Identitas Pasien (wajib; Nama Pasien diisi menggunakan inisial)
            checkRequiredInput('[name="nama_pasien"]', 'Nama pasien (inisial) wajib diisi.');
            checkRequiredInput('[name="no_rm"]', 'No. RM pasien wajib diisi.');
            checkRequiredInput('[name="ruang"]', 'Ruang wajib diisi.');

            // Bagian A — Umur (minimal salah satu dari Tahun/Bulan/Hari terisi)
            const hasAnyUmur = umurInputs.some(u => u.value.trim() !== '');
            if (!hasAnyUmur) {
                const tahunEl = document.getElementById('umur_tahun');
                if (tahunEl) {
                    setFieldError(tahunEl, 'Isi minimal salah satu kolom umur (Tahun, Bulan, atau Hari).');
                    invalids.push(tahunEl);
                }
            } else {
                // Pastikan jika ada yg kosong tapi lain terisi, backend akan otomatis isi 0 (tanpa gagal int)
                umurInputs.forEach(u => {
                    if (u.value.trim() !== '') {
                        const v = Number(u.value);
                        const max = Number(u.max || 999);
                        if (!Number.isInteger(v) || v < 0 || v > max) {
                            setFieldError(u, `Harus berupa angka bulat antara 0 sampai ${max}.`);
                            invalids.push(u);
                        }
                    }
                });
            }

            checkRequiredInput('[name="penanggung_biaya_kode"]', 'Pilih penanggung biaya pasien.');
            checkRequiredInput('[name="jenis_kelamin_kode"]', 'Pilih jenis kelamin pasien.');
            checkRequiredInput('[name="tgl_pelayanan"]', 'Tanggal mendapatkan pelayanan wajib diisi.');

            // Bagian B — Tanggal & Waktu Insiden (2 input terpisah -> gabung ke hidden tgl_waktu_insiden)
            syncTglWaktuInsiden();
            checkRequiredInput('#tgl_insiden_date', 'Tanggal insiden wajib diisi.');
            checkRequiredInput('#waktu_insiden_time', 'Waktu / jam insiden wajib diisi.');
            const pelEl = document.getElementById('tgl_pelayanan');
            const insDateEl = document.getElementById('tgl_insiden_date');
            if (pelEl && insDateEl && pelEl.value && insDateEl.value && insDateEl.value < pelEl.value) {
                setFieldError(insDateEl, 'Tanggal insiden tidak boleh lebih awal dari tanggal masuk RS / pelayanan.');
                invalids.push(insDateEl);
            }

            checkRequiredInput('[name="insiden"]', 'Nama/judul insiden wajib diisi.');
            checkRequiredInput('[name="kronologis"]', 'Kronologis insiden wajib diisi.');
            checkRequiredInput('[name="jenis_insiden_kode"]', 'Pilih jenis insiden.');
            checkRequiredInput('[name="spesialisasi_kode"]', 'Pilih spesialisasi pasien.');
            checkRequiredInput('[name="dampak_kode"]', 'Pilih skala dampak insiden.');
            checkRequiredInput('[name="probabilitas_kode"]', 'Pilih skala probabilitas.');
            checkRequiredInput('[name="pelapor_pertama_kode"]', 'Pilih pelapor pertama.');
            checkRequiredInput('[name="kategori_pasien_kode"]', 'Pilih kategori pasien.');
            checkRequiredInput('[name="tempat_insiden_kode"]', 'Pilih tempat insiden.');
            checkRequiredInput('[name="tempat_insiden_detail"]', 'Sebutkan lokasi spesifik insiden.');

            // Unit Terkait (checkbox multi)
            const unitGrid = formEl.querySelector('input[name="unit_terkait[]"]')?.closest('.ikp-checkbox-grid');
            if (unitGrid && !formEl.querySelector('input[name="unit_terkait[]"]:checked')) {
                setFieldError(unitGrid, 'Pilih minimal satu unit/departemen terkait.');
                invalids.push(unitGrid);
            }

            checkRequiredInput('[name="tindak_lanjut_segera"]', 'Tindak lanjut segera wajib diisi.');
            checkRequiredInput('[name="tindak_lanjut_oleh_kode"]', 'Pilih pelaksana tindak lanjut.');

            const radioWrap = document.getElementById('wrap_insiden_sama');
            if (radioWrap && !formEl.querySelector('input[name="insiden_sama_pelayanan_lain_kode"]:checked')) {
                setFieldError(radioWrap, 'Pilih Ya atau Tidak.');
                invalids.push(radioWrap);
            }

            // Bagian C — wajib hanya bagi pemilik cap_ikp_investigasi (hasTabC=1) atau saat Tim Mutu memilih status = selesai
            const statusSel = document.getElementById('status_laporan');
            const wf = document.getElementById('ikpWizardFooter');
            const hasTabCForm = wf && wf.dataset.hasTabC === '1';
            const isTimMutuForm = wf && wf.dataset.isTimMutu === '1';
            const isSelesai = hasTabCForm && (!isTimMutuForm || (statusSel && statusSel.value === 'selesai')) && document.getElementById('bagian-c');
            if (isSelesai) {
                checkRequiredInput('[name="tipe_insiden_kode"]', 'Pilih tipe insiden.');
                checkRequiredInput('[name="sub_tipe_insiden_kode"]', 'Pilih sub tipe insiden.');

                const harmGrid = formEl.querySelector('input[name="tipe_harm[]"]')?.closest('.ikp-checkbox-grid');
                const checkedHarm = Array.from(formEl.querySelectorAll('input[name="tipe_harm[]"]:checked')).map(c => c.value);
                if (harmGrid && checkedHarm.length === 0) {
                    setFieldError(harmGrid, 'Pilih minimal satu tipe harm.');
                    invalids.push(harmGrid);
                }
                if (checkedHarm.includes('TH-02')) {
                    checkRequiredInput('[name="cedera_icd10_kode"]', 'Kode ICD-10 Cedera wajib diisi.');
                    checkRequiredInput('[name="kausa_cedera_icd10_kode"]', 'Kode ICD-10 Kausa Cedera wajib diisi.');
                }
                if (checkedHarm.includes('TH-01')) {
                    checkRequiredInput('[name="diagnosa_patofisiologi_kode"]', 'Kode ICD-10 Diagnosa Patofisiologi wajib diisi.');
                }

                checkRequiredInput('[name="masalah"]', 'Uraian masalah wajib diisi.');
                checkRequiredInput('[name="penyebab_langsung"]', 'Penyebab langsung wajib diisi.');
                checkRequiredInput('[name="akar_masalah"]', 'Akar masalah wajib diisi.');
                checkRequiredInput('[name="root_cause_kategori_kode"]', 'Pilih kategori root cause.');
                checkRequiredInput('[name="root_cause_sub_kode"]', 'Pilih sub root cause.');
                checkRequiredInput('[name="orang_terlibat_kode"]', 'Pilih orang yang terlibat.');

                const otKode = document.getElementById('orang_terlibat_kode')?.value;
                if (otKode === 'OT01' || otKode === 'OT02') {
                    checkRequiredInput('[name="orang_terlibat_jenis_kode"]', 'Pilih jenis tenaga.');
                }

                checkRequiredInput('[name="proses_level1_kode"]', 'Pilih proses/fase pelayanan.');
                checkRequiredInput('[name="proses_level2_kode"]', 'Pilih sub proses.');
                const pr3El = document.getElementById('proses_level3_kode');
                if (pr3El && !pr3El.disabled && pr3El.options.length > 1) {
                    checkRequiredInput('[name="proses_level3_kode"]', 'Pilih sub sub proses.');
                }

                const fk1Grid = formEl.querySelector('.faktor-l1-cb')?.closest('.ikp-checkbox-grid');
                if (fk1Grid && !formEl.querySelector('.faktor-l1-cb:checked')) {
                    setFieldError(fk1Grid, 'Pilih minimal satu faktor kontributor.');
                    invalids.push(fk1Grid);
                }
                const fk2Box = document.getElementById('faktor_sub_container');
                if (fk2Box && formEl.querySelector('.faktor-l1-cb:checked') && !formEl.querySelector('.faktor-l2-cb:checked')) {
                    setFieldError(fk2Box, 'Pilih minimal satu sub komponen faktor.');
                    invalids.push(fk2Box);
                }

                checkRequiredInput('[name="cara_deteksi_kode"]', 'Pilih cara mendeteksi insiden.');
                checkRequiredInput('[name="dampak_fasyankes_kode"]', 'Pilih dampak pada fasyankes.');
                checkRequiredInput('[name="rekomendasi"]', 'Rekomendasi wajib diisi.');
                checkRequiredInput('[name="tindakan_akan_dilakukan"]', 'Tindakan yang akan dilakukan wajib diisi.');
                checkRequiredInput('[name="pembelajaran"]', 'Pembelajaran wajib diisi.');
                checkRequiredInput('[name="safety_alert"]', 'Safety Alert wajib diisi.');
            }

            if (invalids.length > 0) {
                e.preventDefault();
                focusAndScrollTo(invalids[0]);
            }
        });
    }

    // ------------------------------------------------------------------
    // 5. Navigasi Wizard Satu Baris & Sinkronisasi Tombol Simpan/Lanjut
    // ------------------------------------------------------------------
    const wizardFooter = document.getElementById('ikpWizardFooter');
    const btnCancel = document.getElementById('btnWizardCancel');
    const btnPrev = document.getElementById('btnWizardPrev');
    const btnNext = document.getElementById('btnWizardNext');
    const btnSubmit = document.getElementById('btnWizardSubmit');
    const statusSelForWizard = document.getElementById('status_laporan');
    const isEditMode = wizardFooter && wizardFooter.dataset.mode === 'edit';
    const hasTabC = wizardFooter && wizardFooter.dataset.hasTabC === '1';
    const isTimMutuWizard = wizardFooter && wizardFooter.dataset.isTimMutu === '1';

    const tabButtons = Array.from(document.querySelectorAll('#ikpTabNav .nav-link'));
    const tabOrder = tabButtons.map(btn => `#${btn.id}`);

    function getActiveTabIndex() {
        const activeBtn = document.querySelector('#ikpTabNav .nav-link.active');
        if (!activeBtn) return 0;
        const idx = tabButtons.indexOf(activeBtn);
        return idx >= 0 ? idx : 0;
    }

    function updateWizardButtons() {
        if (!wizardFooter) return;
        const idx = getActiveTabIndex();
        const isFirst = idx === 0;
        const isLast = idx === tabOrder.length - 1;
        const isStatusSelesai = !isTimMutuWizard || (statusSelForWizard && statusSelForWizard.value === 'selesai');

        if (btnCancel) btnCancel.classList.toggle('d-none', !isFirst);
        if (btnPrev) btnPrev.classList.toggle('d-none', isFirst);

        // Tombol Lanjut
        if (btnNext) {
            if (isLast) {
                btnNext.classList.add('d-none');
            } else {
                btnNext.classList.remove('d-none');
                const nextBtnEl = tabButtons[idx + 1];
                const nextName = nextBtnEl?.getAttribute('data-step-label') || 'Tahap Berikutnya';
                btnNext.innerHTML = `Lanjut ke ${escHtml(nextName)} <i class="bi bi-arrow-right ms-1"></i>`;
                const showSubmitHere = !isFirst && (isEditMode || !isStatusSelesai);
                btnNext.classList.toggle('btn-outline-primary', showSubmitHere);
                btnNext.classList.toggle('btn-primary', !showSubmitHere);
            }
        }

        // Tombol Simpan:
        // - Step 1 (Data Pasien): sembunyikan saat create (tampil hanya jika mode edit)
        // - Mode edit: selalu tampil agar mudah menyimpan dari tab mana pun (termasuk Tab 4–6)
        // - Step terakhir: selalu tampil
        if (btnSubmit) {
            let showSubmit = false;
            if (isLast) {
                showSubmit = true;
            } else if (isEditMode) {
                showSubmit = true;
            } else if (idx === 1 && !isStatusSelesai) {
                showSubmit = true;
            }
            btnSubmit.classList.toggle('d-none', !showSubmit);
        }
    }

    function goToTabIndex(newIdx) {
        if (newIdx < 0 || newIdx >= tabOrder.length) return;
        const targetBtn = document.querySelector(tabOrder[newIdx]);
        if (targetBtn && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(targetBtn).show();
            window.scrollTo({ top: 120, behavior: 'smooth' });
        }
    }

    if (btnPrev) btnPrev.addEventListener('click', () => goToTabIndex(getActiveTabIndex() - 1));
    if (btnNext) btnNext.addEventListener('click', () => goToTabIndex(getActiveTabIndex() + 1));

    tabButtons.forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', updateWizardButtons);
    });
    if (statusSelForWizard) {
        statusSelForWizard.addEventListener('change', updateWizardButtons);
    }

    if (window.location.hash) {
        const hashTarget = document.querySelector(`#ikpTabNav .nav-link[data-bs-target="${window.location.hash}"]`);
        if (hashTarget && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(hashTarget).show();
        }
    }
    updateWizardButtons();

    // ------------------------------------------------------------------
    // 6. Penentu Pita Risiko Real-Time Berbasis Matriks 5x5 Permenkes + Dropdown Berwarna
    // ------------------------------------------------------------------
    const dampakSel = document.getElementById('dampak_kode');
    const probSel = document.getElementById('probabilitas_kode');
    const gradeSel = document.getElementById('grade_risiko_select');
    const scoreInput = document.getElementById('riskScoreReadonly');
    const tindakText = document.getElementById('riskTindakLanjutText');
    const riskPanel = document.getElementById('ikpRiskPanel');
    const dampakHint = document.getElementById('dampakDefinisiHint');

    const gradesByKey = {};
    (risikoCfg.grades || []).forEach(g => { gradesByKey[g.grade] = g; });

    function resolveGradeFromMatrix(dSkor, pSkor) {
        const matrix = risikoCfg.matrix || {};
        const row = matrix[dSkor] || matrix[String(dSkor)] || null;
        const cellGradeKey = row ? (row[pSkor] || row[String(pSkor)] || null) : null;
        if (cellGradeKey && gradesByKey[cellGradeKey]) {
            return gradesByKey[cellGradeKey];
        }
        return (risikoCfg.grades || [])[0] || null;
    }

    function applyGradeAppearance(gradeObj) {
        if (!gradeObj) {
            if (gradeSel) {
                gradeSel.style.backgroundColor = '#ffffff';
                gradeSel.style.color = '#0f172a';
                gradeSel.style.borderColor = '#ced4da';
                gradeSel.style.backgroundImage = '';
            }
            if (tindakText) tindakText.textContent = 'Skor, pita risiko, dan rekomendasi tindak lanjut akan muncul otomatis setelah Probabilitas dan Dampak dipilih.';
            if (riskPanel) { riskPanel.style.backgroundColor = '#f8fafc'; riskPanel.style.borderColor = '#cbd5e1'; }
            return;
        }
        const pillBg = gradeObj.warna_hex || '#475569';
        const pillText = gradeObj.text_color || '#ffffff';
        const panelBg = gradeObj.soft_bg || '#f8fafc';
        const panelBorder = gradeObj.soft_border || '#cbd5e1';
        if (gradeSel) {
            gradeSel.style.backgroundColor = pillBg;
            gradeSel.style.color = pillText;
            gradeSel.style.borderColor = pillBg;
            const chevronColor = pillText === '#ffffff' ? '%23ffffff' : '%231f2937';
            gradeSel.style.backgroundImage = `url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='${chevronColor}' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e")`;
        }
        if (tindakText) tindakText.textContent = gradeObj.tindak_lanjut || '-';
        if (riskPanel) { riskPanel.style.backgroundColor = panelBg; riskPanel.style.borderColor = panelBorder; }
    }

    function updateRiskCalculator(fromMatrixChange = true) {
        const dKode = dampakSel ? dampakSel.value : '';
        const pKode = probSel ? probSel.value : '';
        const dObj = risikoCfg.dampak[dKode] || null;
        const pObj = risikoCfg.probabilitas[pKode] || null;

        if (dampakHint) {
            dampakHint.textContent = dObj && dObj.definisi ? dObj.definisi : '';
        }

        if (!dObj || !pObj) {
            if (scoreInput) scoreInput.value = '-';
            const manualKey = gradeSel ? gradeSel.value : '';
            applyGradeAppearance(manualKey ? (gradesByKey[manualKey] || null) : null);
            return;
        }

        const dSkor = Number(dObj.skor);
        const pSkor = Number(pObj.skor);
        const skor = dSkor * pSkor;
        if (scoreInput) scoreInput.value = `${skor} (Prob ${pSkor} × Dampak ${dSkor})`;

        const autoGrade = resolveGradeFromMatrix(dSkor, pSkor);
        if (fromMatrixChange && gradeSel && autoGrade) {
            gradeSel.value = autoGrade.grade;
        }

        const activeKey = (gradeSel && gradeSel.value) ? gradeSel.value : (autoGrade ? autoGrade.grade : '');
        applyGradeAppearance(gradesByKey[activeKey] || autoGrade);
    }

    if (dampakSel) dampakSel.addEventListener('change', () => updateRiskCalculator(true));
    if (probSel) probSel.addEventListener('change', () => updateRiskCalculator(true));
    if (gradeSel) {
        gradeSel.addEventListener('change', function () {
            const picked = gradesByKey[this.value] || null;
            if (picked) {
                applyGradeAppearance(picked);
            } else {
                updateRiskCalculator(true);
            }
        });
    }
    // Saat halaman edit dimuat, pertahankan nilai dropdown bila sudah terisi manual sebelumnya; jika kosong hitung otomatis
    updateRiskCalculator(!(gradeSel && gradeSel.value));

    // Sinkronkan input terpisah Tanggal Insiden + Waktu/Jam Insiden -> hidden tgl_waktu_insiden
    const tglPel = document.getElementById('tgl_pelayanan');
    const tglIns = document.getElementById('tgl_waktu_insiden');
    const tglInsDate = document.getElementById('tgl_insiden_date');
    const waktuInsTime = document.getElementById('waktu_insiden_time');

    function syncTglWaktuInsiden() {
        if (!tglIns) return;
        const d = tglInsDate ? tglInsDate.value.trim() : '';
        const t = waktuInsTime ? waktuInsTime.value.trim() : '';
        tglIns.value = (d && t) ? `${d}T${t}` : '';
    }

    function splitTglWaktuToInputs() {
        if (!tglIns) return;
        const raw = (tglIns.value || '').trim();
        const m = raw.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/);
        if (m) {
            if (tglInsDate) tglInsDate.value = m[1];
            if (waktuInsTime) waktuInsTime.value = m[2];
        }
    }

    function syncMinInsiden() {
        if (tglPel && tglInsDate && tglPel.value) {
            tglInsDate.min = tglPel.value;
        }
    }

    function tryOpenPicker(el) {
        if (!el || typeof el.showPicker !== 'function') return;
        try {
            el.showPicker();
        } catch (_) {}
    }

    if (tglPel) {
        tglPel.addEventListener('change', syncMinInsiden);
        tglPel.addEventListener('click', () => tryOpenPicker(tglPel));
    }
    if (tglInsDate) {
        tglInsDate.addEventListener('click', () => tryOpenPicker(tglInsDate));
        tglInsDate.addEventListener('change', () => {
            syncTglWaktuInsiden();
            // Setelah user memilih tanggal yang benar, langsung arahkan ke kolom jam & buka pemilih jam
            if (tglInsDate.value && (!tglPel || !tglPel.value || tglInsDate.value >= tglPel.value)) {
                if (waktuInsTime && !waktuInsTime.value) {
                    waktuInsTime.focus();
                    tryOpenPicker(waktuInsTime);
                }
            }
        });
    }
    if (waktuInsTime) {
        waktuInsTime.addEventListener('click', () => tryOpenPicker(waktuInsTime));
        waktuInsTime.addEventListener('change', syncTglWaktuInsiden);
        waktuInsTime.addEventListener('input', syncTglWaktuInsiden);
    }
    splitTglWaktuToInputs();
    syncMinInsiden();

    // Tampilkan kolom free text "Terdiri dari..." hanya saat "Tim" (TL-01) atau "Petugas lainnya" (TL-05) dipilih
    const tlOlehSel = document.getElementById('tindak_lanjut_oleh_kode');
    const tlOlehDetailWrap = document.getElementById('wrap_tindak_lanjut_oleh_detail');
    const tlOlehDetailInput = document.getElementById('tindak_lanjut_oleh_detail');
    function syncTindakLanjutOlehDetail(clearWhenHidden = false) {
        if (!tlOlehSel || !tlOlehDetailWrap) return;
        const needDetail = tlOlehSel.value === 'TL-01' || tlOlehSel.value === 'TL-05';
        tlOlehDetailWrap.classList.toggle('d-none', !needDetail);
        if (!needDetail && clearWhenHidden && tlOlehDetailInput) {
            tlOlehDetailInput.value = '';
        }
    }
    if (tlOlehSel) {
        tlOlehSel.addEventListener('change', () => syncTindakLanjutOlehDetail(true));
        syncTindakLanjutOlehDetail(false);
    }

    // ------------------------------------------------------------------
    // 7. Helper Fetch Anak Master via AJAX
    // ------------------------------------------------------------------
    async function fetchChildren(master, parentCodes) {
        const url = new URL(anakUrlTemplate.replace('__MASTER__', master), window.location.origin);
        if (Array.isArray(parentCodes)) {
            if (parentCodes.length === 0) return [];
            parentCodes.forEach(c => url.searchParams.append('kode_induk[]', c));
        } else {
            if (!parentCodes) return [];
            url.searchParams.set('kode_induk', parentCodes);
        }
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return [];
        const json = await res.json();
        return json.data || [];
    }

    async function populateSelect(master, parentVal, targetEl, placeholderEmpty, placeholderSelect, preserveVal) {
        if (!targetEl) return [];
        if (!parentVal) {
            targetEl.innerHTML = `<option value="">${escHtml(placeholderEmpty)}</option>`;
            return [];
        }
        targetEl.innerHTML = '<option value="">Memuat opsi...</option>';
        const items = await fetchChildren(master, parentVal);
        if (items.length === 0) {
            targetEl.innerHTML = '<option value="">-- Tidak ada sub pilihan --</option>';
            return [];
        }
        let html = `<option value="">${escHtml(placeholderSelect)}</option>`;
        items.forEach(it => {
            const sel = preserveVal && preserveVal === it.kode ? 'selected' : '';
            html += `<option value="${escHtml(it.kode)}" ${sel}>${escHtml(it.nama)}</option>`;
        });
        targetEl.innerHTML = html;
        return items;
    }

    // ------------------------------------------------------------------
    // 8. Dependent Dropdowns Bagian C
    // ------------------------------------------------------------------
    const tipeSel = document.getElementById('tipe_insiden_kode');
    const subTipeSel = document.getElementById('sub_tipe_insiden_kode');
    if (tipeSel && subTipeSel) {
        const initSubTipe = subTipeSel.dataset.initial || '';
        tipeSel.addEventListener('change', () => populateSelect('tipe_insiden', tipeSel.value, subTipeSel, '-- Pilih Tipe Insiden terlebih dahulu --', '-- Pilih Sub Tipe Insiden --', ''));
        if (tipeSel.value) populateSelect('tipe_insiden', tipeSel.value, subTipeSel, '-- Pilih Tipe Insiden terlebih dahulu --', '-- Pilih Sub Tipe Insiden --', initSubTipe);
    }

    const rcSel = document.getElementById('root_cause_kategori_kode');
    const rcSubSel = document.getElementById('root_cause_sub_kode');
    if (rcSel && rcSubSel) {
        const initRcSub = rcSubSel.dataset.initial || '';
        rcSel.addEventListener('change', () => populateSelect('root_cause', rcSel.value, rcSubSel, '-- Pilih Kategori Root Cause terlebih dahulu --', '-- Pilih Sub Root Cause --', ''));
        if (rcSel.value) populateSelect('root_cause', rcSel.value, rcSubSel, '-- Pilih Kategori Root Cause terlebih dahulu --', '-- Pilih Sub Root Cause --', initRcSub);
    }

    const otSel = document.getElementById('orang_terlibat_kode');
    const otJenisSel = document.getElementById('orang_terlibat_jenis_kode');
    const otJenisWrap = document.getElementById('wrap_orang_terlibat_jenis');
    async function syncOrangTerlibat(preserve) {
        if (!otSel || !otJenisSel) return;
        const items = await populateSelect('orang_terlibat', otSel.value, otJenisSel, '-- Tidak diperlukan --', '-- Pilih Jenis Tenaga --', preserve);
        if (otJenisWrap) {
            const show = items.length > 0;
            otJenisWrap.style.opacity = show ? '1' : '0.55';
            otJenisSel.disabled = !show;
            if (!show) clearFieldError(otJenisSel);
        }
    }
    if (otSel && otJenisSel) {
        const initOtJenis = otJenisSel.dataset.initial || '';
        otSel.addEventListener('change', () => syncOrangTerlibat(''));
        syncOrangTerlibat(initOtJenis);
    }

    const pr1Sel = document.getElementById('proses_level1_kode');
    const pr2Sel = document.getElementById('proses_level2_kode');
    const pr3Sel = document.getElementById('proses_level3_kode');
    const pr3Wrap = document.getElementById('wrap_proses_level3');
    async function syncProsesL3(preserveL3) {
        if (!pr2Sel || !pr3Sel) return;
        const items = await populateSelect('proses', pr2Sel.value, pr3Sel, '-- Pilih Sub Proses terlebih dahulu --', '-- Pilih Sub Sub Proses --', preserveL3);
        if (pr3Wrap) {
            const hasL3 = items.length > 0;
            pr3Wrap.style.opacity = hasL3 ? '1' : '0.55';
            pr3Sel.disabled = !hasL3;
            if (!hasL3) clearFieldError(pr3Sel);
        }
    }
    async function syncProsesL2(preserveL2, preserveL3) {
        if (!pr1Sel || !pr2Sel) return;
        await populateSelect('proses', pr1Sel.value, pr2Sel, '-- Pilih Proses terlebih dahulu --', '-- Pilih Sub Proses --', preserveL2);
        await syncProsesL3(preserveL3);
    }
    if (pr1Sel && pr2Sel && pr3Sel) {
        const initL2 = pr2Sel.dataset.initial || '';
        const initL3 = pr3Sel.dataset.initial || '';
        pr1Sel.addEventListener('change', () => syncProsesL2('', ''));
        pr2Sel.addEventListener('change', () => syncProsesL3(''));
        if (pr1Sel.value) syncProsesL2(initL2, initL3);
        else if (pr3Wrap) { pr3Wrap.style.opacity = '0.55'; pr3Sel.disabled = true; }
    }

    // ------------------------------------------------------------------
    // 9. Faktor Kontributor 3 Tingkat (Multi-select Checkbox Bertingkat)
    // ------------------------------------------------------------------
    const fkSubBox = document.getElementById('faktor_sub_container');
    const fkSubSubBox = document.getElementById('faktor_subsub_container');
    let selectedL2Set = new Set(initialFaktorSub);
    let selectedL3Set = new Set(initialFaktorSubSub);

    function groupByParent(items) {
        const map = new Map();
        items.forEach(it => {
            const key = it.nama_induk || it.kode_induk || 'Lainnya';
            if (!map.has(key)) map.set(key, []);
            map.get(key).push(it);
        });
        return map;
    }

    async function renderFaktorL3() {
        if (!fkSubSubBox) return;
        const l2Codes = Array.from(selectedL2Set);
        if (l2Codes.length === 0) {
            fkSubSubBox.innerHTML = '<span class="text-muted">Pilih Sub Komponen Faktor di atas untuk menampilkan rincian Sub Sub Komponen.</span>';
            return;
        }
        const items = await fetchChildren('faktor_kontributor', l2Codes);
        const validSet = new Set(items.map(i => i.kode));
        selectedL3Set.forEach(k => { if (!validSet.has(k)) selectedL3Set.delete(k); });

        if (items.length === 0) {
            fkSubSubBox.innerHTML = '<span class="text-muted">Tidak ada Sub Sub Komponen untuk pilihan ini.</span>';
            return;
        }
        const grouped = groupByParent(items);
        let html = '';
        grouped.forEach((list, parentName) => {
            html += `<div class="faktor-group-box"><div class="faktor-group-title">${escHtml(stripNumPrefix(parentName))}</div><div class="row g-1">`;
            list.forEach(it => {
                const checked = selectedL3Set.has(it.kode) ? 'checked' : '';
                html += `<div class="col-md-6"><div class="form-check">
                    <input class="form-check-input faktor-l3-cb" type="checkbox" name="faktor_subsub[]" id="fk3_${escHtml(it.kode)}" value="${escHtml(it.kode)}" ${checked}>
                    <label class="form-check-label small" for="fk3_${escHtml(it.kode)}">${escHtml(stripNumPrefix(it.nama))}</label>
                </div></div>`;
            });
            html += '</div></div>';
        });
        fkSubSubBox.innerHTML = html;
        fkSubSubBox.querySelectorAll('.faktor-l3-cb').forEach(cb => {
            cb.addEventListener('change', function () {
                if (this.checked) selectedL3Set.add(this.value);
                else selectedL3Set.delete(this.value);
            });
        });
    }

    async function renderFaktorL2() {
        if (!fkSubBox) return;
        const l1Codes = Array.from(document.querySelectorAll('.faktor-l1-cb:checked')).map(cb => cb.value);
        if (l1Codes.length === 0) {
            selectedL2Set.clear();
            selectedL3Set.clear();
            fkSubBox.innerHTML = '<span class="text-muted">Pilih minimal satu Faktor Kontributor di atas untuk menampilkan Sub Komponen.</span>';
            renderFaktorL3();
            return;
        }
        const items = await fetchChildren('faktor_kontributor', l1Codes);
        const validSet = new Set(items.map(i => i.kode));
        selectedL2Set.forEach(k => { if (!validSet.has(k)) selectedL2Set.delete(k); });

        const grouped = groupByParent(items);
        let html = '';
        grouped.forEach((list, parentName) => {
            html += `<div class="faktor-group-box"><div class="faktor-group-title">${escHtml(stripNumPrefix(parentName))}</div><div class="row g-1">`;
            list.forEach(it => {
                const checked = selectedL2Set.has(it.kode) ? 'checked' : '';
                html += `<div class="col-md-6"><div class="form-check">
                    <input class="form-check-input faktor-l2-cb" type="checkbox" name="faktor_sub[]" id="fk2_${escHtml(it.kode)}" value="${escHtml(it.kode)}" ${checked}>
                    <label class="form-check-label small" for="fk2_${escHtml(it.kode)}">${escHtml(stripNumPrefix(it.nama))}</label>
                </div></div>`;
            });
            html += '</div></div>';
        });
        fkSubBox.innerHTML = html;
        fkSubBox.querySelectorAll('.faktor-l2-cb').forEach(cb => {
            cb.addEventListener('change', function () {
                if (this.checked) selectedL2Set.add(this.value);
                else selectedL2Set.delete(this.value);
                clearFieldError(fkSubBox);
                renderFaktorL3();
            });
        });
        renderFaktorL3();
    }

    document.querySelectorAll('.faktor-l1-cb').forEach(cb => cb.addEventListener('change', renderFaktorL2));
    if (fkSubBox) renderFaktorL2();

    // ------------------------------------------------------------------
    // 10. Kondisi Tampil & Lookup ICD-10 (berdasarkan Tipe Harm C2)
    // ------------------------------------------------------------------
    const wrapCedera = document.getElementById('wrap_icd_cedera');
    const wrapKausa = document.getElementById('wrap_icd_kausa');
    const wrapPato = document.getElementById('wrap_icd_patofisiologi');

    function syncTipeHarmFields() {
        const checked = Array.from(document.querySelectorAll('.tipe-harm-cb:checked')).map(c => c.value);
        const hasCedera = checked.includes('TH-02');
        const hasPato = checked.includes('TH-01');
        if (wrapCedera) wrapCedera.classList.toggle('d-none', !hasCedera);
        if (wrapKausa) wrapKausa.classList.toggle('d-none', !hasCedera);
        if (wrapPato) wrapPato.classList.toggle('d-none', !hasPato);
    }
    document.querySelectorAll('.tipe-harm-cb').forEach(cb => cb.addEventListener('change', syncTipeHarmFields));
    syncTipeHarmFields();

    document.querySelectorAll('.icd-search-input').forEach(input => {
        const wrap = input.closest('.icd-lookup-wrap');
        const dropdown = wrap ? wrap.querySelector('.icd-dropdown') : null;
        const kelompok = input.dataset.kelompok || '';
        const kodeTarget = document.getElementById(input.dataset.kodeTarget);
        const descTarget = document.getElementById(input.dataset.descTarget);
        let debounceTimer = null;

        async function runSearch() {
            if (!dropdown) return;
            const url = new URL(icdUrl, window.location.origin);
            url.searchParams.set('kelompok', kelompok);
            url.searchParams.set('q', input.value.trim());
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            const items = json.data || [];
            if (items.length === 0) {
                dropdown.innerHTML = '<div class="icd-dropdown-item text-muted">Tidak ditemukan. Anda tetap bisa mengetik kode ICD-10 secara manual di kolom bawah.</div>';
            } else {
                dropdown.innerHTML = items.map(it =>
                    `<div class="icd-dropdown-item" data-kode="${escHtml(it.kode)}" data-desc="${escHtml(it.deskripsi)}">
                        <strong class="text-primary">${escHtml(it.kode)}</strong> &mdash; ${escHtml(it.deskripsi)}
                    </div>`
                ).join('');
                dropdown.querySelectorAll('.icd-dropdown-item[data-kode]').forEach(row => {
                    row.addEventListener('click', function () {
                        if (kodeTarget) {
                            kodeTarget.value = this.dataset.kode;
                            clearFieldError(kodeTarget);
                        }
                        if (descTarget) descTarget.value = this.dataset.desc;
                        input.value = `${this.dataset.kode} - ${this.dataset.desc}`;
                        dropdown.style.display = 'none';
                    });
                });
            }
            dropdown.style.display = 'block';
        }

        input.addEventListener('focus', runSearch);
        input.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, 200);
        });

        document.addEventListener('click', function (e) {
            if (dropdown && wrap && !wrap.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    });

    // ------------------------------------------------------------------
    // 11. Auto-Save Per Akun User (Server DB + localStorage Fallback)
    // ------------------------------------------------------------------
    const autosaveCfg = {
        enabled: @json(($mode ?? 'create') === 'create'),
        userId: @json((int) Auth::id()),
        saveUrl: @json(route('ikp.autosave.save')),
        clearUrl: @json(route('ikp.autosave.clear')),
        csrf: @json(csrf_token()),
        hasOldInput: @json(!empty(old())),
        serverPayload: @json($autosavePayload ?? null),
        serverSavedAt: @json($autosaveSavedAt ?? null),
    };

    if (autosaveCfg.enabled && formEl) {
        const storageKey = `ikp_autosave_u_${autosaveCfg.userId}`;
        const statusEl = document.getElementById('ikpAutosaveStatus');
        const btnClear = document.getElementById('btnClearAutosave');
        let autosaveTimer = null;
        let isRestoring = false;

        function formatNowHHmm() {
            const d = new Date();
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        }

        function setAutosaveText(iconClass, text) {
            if (!statusEl) return;
            statusEl.innerHTML = `<i class="bi ${iconClass}"></i><span>${escHtml(text)}</span>`;
        }

        function serializeForm() {
            const data = {};
            const fd = new FormData(formEl);
            for (const [rawKey, val] of fd.entries()) {
                if (rawKey === '_token' || rawKey === '_method') continue;
                if (rawKey.endsWith('[]')) {
                    const k = rawKey.slice(0, -2);
                    if (!Array.isArray(data[k])) data[k] = [];
                    data[k].push(val);
                } else {
                    data[rawKey] = val;
                }
            }
            return data;
        }

        async function persistAutosave() {
            if (isRestoring) return;
            const payload = serializeForm();
            const hhmm = formatNowHHmm();

            try {
                localStorage.setItem(storageKey, JSON.stringify({ payload, saved_at: hhmm, ts: Date.now() }));
            } catch (_) {}

            setAutosaveText('bi-arrow-repeat text-secondary', 'Menyimpan otomatis...');
            try {
                const res = await fetch(autosaveCfg.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': autosaveCfg.csrf,
                    },
                    body: JSON.stringify({ payload }),
                });
                if (res.ok) {
                    const json = await res.json();
                    setAutosaveText('bi-cloud-check text-success', `Tersimpan otomatis pukul ${json.saved_at || hhmm}`);
                    if (btnClear) btnClear.classList.remove('d-none');
                } else {
                    setAutosaveText('bi-cloud-check text-warning', `Tersimpan lokal pukul ${hhmm}`);
                }
            } catch (_) {
                setAutosaveText('bi-cloud-check text-warning', `Tersimpan lokal pukul ${hhmm}`);
            }
        }

        function scheduleAutosave() {
            if (isRestoring) return;
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(persistAutosave, 1500);
        }

        async function restoreAutosave(payload, savedAt) {
            if (!payload || typeof payload !== 'object') return;
            isRestoring = true;
            try {
                // 1. Restore input biasa, textarea, select utama, radio, dan checkbox statis
                Object.entries(payload).forEach(([key, val]) => {
                    if (Array.isArray(val)) {
                        const cbs = formEl.querySelectorAll(`input[type="checkbox"][name="${key}[]"]`);
                        cbs.forEach(cb => { cb.checked = val.includes(cb.value); });
                        return;
                    }
                    const radios = formEl.querySelectorAll(`input[type="radio"][name="${key}"]`);
                    if (radios.length > 0) {
                        radios.forEach(r => { r.checked = (r.value === String(val)); });
                        return;
                    }
                    const el = formEl.querySelector(`[name="${key}"]`);
                    if (el && el.tagName !== 'BUTTON') {
                        el.value = val ?? '';
                    }
                });

                // 2. Sinkronkan input tanggal/jam insiden, kalkulator Pita Risiko, batas tanggal, detail tindak lanjut oleh, dan kondisi ICD-10
                splitTglWaktuToInputs();
                syncMinInsiden();
                syncTindakLanjutOlehDetail(false);
                updateRiskCalculator();
                syncTipeHarmFields();

                // 3. Pulihkan dependent dropdown Bagian C secara berurutan
                if (tipeSel && subTipeSel && payload.tipe_insiden_kode) {
                    await populateSelect('tipe_insiden', payload.tipe_insiden_kode, subTipeSel, '-- Pilih Tipe Insiden terlebih dahulu --', '-- Pilih Sub Tipe Insiden --', payload.sub_tipe_insiden_kode || '');
                }
                if (rcSel && rcSubSel && payload.root_cause_kategori_kode) {
                    await populateSelect('root_cause', payload.root_cause_kategori_kode, rcSubSel, '-- Pilih Kategori Root Cause terlebih dahulu --', '-- Pilih Sub Root Cause --', payload.root_cause_sub_kode || '');
                }
                if (otSel && otJenisSel && payload.orang_terlibat_kode) {
                    await syncOrangTerlibat(payload.orang_terlibat_jenis_kode || '');
                }
                if (pr1Sel && pr2Sel && payload.proses_level1_kode) {
                    await populateSelect('proses', payload.proses_level1_kode, pr2Sel, '-- Pilih Proses Pelayanan terlebih dahulu --', '-- Pilih Sub Proses --', payload.proses_level2_kode || '');
                    if (payload.proses_level2_kode) {
                        await syncProsesL3(payload.proses_level3_kode || '');
                    }
                }
                if (fkSubBox && Array.isArray(payload.faktor_kontributor) && payload.faktor_kontributor.length > 0) {
                    if (Array.isArray(payload.faktor_sub)) {
                        payload.faktor_sub.forEach(v => selectedL2Set.add(v));
                    }
                    if (Array.isArray(payload.faktor_subsub)) {
                        payload.faktor_subsub.forEach(v => selectedL3Set.add(v));
                    }
                    await renderFaktorL2();
                }

                // 4. Tampilkan kembali teks ringkas di kolom pencarian ICD-10 jika ada
                [['cedera_icd10_kode', 'cedera_icd10_deskripsi'], ['kausa_cedera_icd10_kode', 'kausa_cedera_icd10_deskripsi'], ['diagnosa_patofisiologi_kode', 'diagnosa_patofisiologi_deskripsi']].forEach(([kId, dId]) => {
                    const kVal = payload[kId];
                    const dVal = payload[dId];
                    if (kVal) {
                        const searchEl = formEl.querySelector(`.icd-search-input[data-kode-target="${kId}"]`);
                        if (searchEl) searchEl.value = dVal ? `${kVal} - ${dVal}` : kVal;
                    }
                });

                updateWizardButtons();
                setAutosaveText('bi-cloud-check text-success', savedAt ? `Tersimpan otomatis pukul ${savedAt}` : 'Isian terakhir dipulihkan');
                if (btnClear) btnClear.classList.remove('d-none');
            } finally {
                isRestoring = false;
            }
        }

        // Pulihkan isian saat membuka form baru (jika tidak sedang menampilkan old() error validasi)
        if (!autosaveCfg.hasOldInput) {
            let candidate = autosaveCfg.serverPayload;
            let savedLabel = autosaveCfg.serverSavedAt;
            if (!candidate) {
                try {
                    const rawLocal = localStorage.getItem(storageKey);
                    if (rawLocal) {
                        const parsed = JSON.parse(rawLocal);
                        if (parsed && parsed.payload) {
                            candidate = parsed.payload;
                            savedLabel = parsed.saved_at || null;
                        }
                    }
                } catch (_) {}
            }
            if (candidate && Object.keys(candidate).length > 0) {
                restoreAutosave(candidate, savedLabel);
            }
        }

        formEl.addEventListener('input', scheduleAutosave);
        formEl.addEventListener('change', scheduleAutosave);
        formEl.addEventListener('click', function (e) {
            if (e.target.closest('.icd-dropdown-item[data-kode]')) {
                scheduleAutosave();
            }
        });

        // Hapus cache localStorage saat submit final berhasil lolos validasi klien
        formEl.addEventListener('submit', function (e) {
            if (!e.defaultPrevented) {
                clearTimeout(autosaveTimer);
                try { localStorage.removeItem(storageKey); } catch (_) {}
            }
        });

        if (btnClear) {
            btnClear.addEventListener('click', async function () {
                const ok = await window.simutuConfirm('Hapus seluruh isian sementara yang tersimpan otomatis?', {
                    title: 'Bersihkan Isian',
                    confirmText: 'Ya, Bersihkan',
                    type: 'danger',
                });
                if (!ok) return;
                clearTimeout(autosaveTimer);
                try { localStorage.removeItem(storageKey); } catch (_) {}
                try {
                    await fetch(autosaveCfg.clearUrl, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': autosaveCfg.csrf,
                        },
                    });
                } catch (_) {}
                window.location.reload();
            });
        }
    }
});
</script>
