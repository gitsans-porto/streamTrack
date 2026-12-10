import * as bootstrap from 'bootstrap';

const THEME_STORAGE_KEY = 'streamtrack_theme';

function applyTheme(theme) {
    const html = document.documentElement;
    html.setAttribute('data-bs-theme', theme);

    const toggleButtons = document.querySelectorAll('[data-theme-toggle]');
    toggleButtons.forEach((button) => {
        const isDark = theme === 'dark';
        button.setAttribute('aria-pressed', String(isDark));
        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
        }
    });
}

function initThemeToggle() {
    const stored = localStorage.getItem(THEME_STORAGE_KEY);
    const preferred = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    applyTheme(stored === 'dark' || stored === 'light' ? stored : preferred);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            localStorage.setItem(THEME_STORAGE_KEY, next);
            applyTheme(next);
        });
    });
}

function initImportForm() {
    const form = document.querySelector('[data-import-form]');
    if (!form) {
        return;
    }

    const fileInput = form.querySelector('input[type="file"]');
    const dropBox = form.querySelector('[data-upload-box]');
    const fileInfo = form.querySelector('[data-file-info]');
    const submitBtn = form.querySelector('[data-submit-btn]');
    const loadingAlert = form.querySelector('[data-loading-banner]');
    const platformRadios = form.querySelectorAll('input[name="platform"]');
    const formatHint = form.querySelector('[data-platform-hint]');

    const updatePlatformHint = () => {
        if (!formatHint) {
            return;
        }
        const checked = form.querySelector('input[name="platform"]:checked');
        if (checked && checked.value === 'sociabuzz') {
            formatHint.textContent = 'SociaBuzz mendukung file ekspor .xls, .xlsx, atau .csv dengan kolom PENDUKUNG, TANGGAL, NOMINAL, dan PESAN.';
        } else {
            formatHint.textContent = 'Saweria mendukung file ekspor .csv. Potongan platform (cut & vendor_cut) otomatis dihitung menjadi nominal bersih, dan baris pencairan (disbursement) dilewati.';
        }
    };

    platformRadios.forEach((radio) => {
        radio.addEventListener('change', updatePlatformHint);
    });
    updatePlatformHint();

    const updateFileSelection = () => {
        if (!fileInput || !fileInfo) {
            return;
        }
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
            fileInfo.textContent = 'Belum ada file dipilih (maksimal 5 MB).';
            return;
        }
        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        fileInfo.textContent = `${file.name} (${sizeKb} KB)`;
    };

    if (fileInput) {
        fileInput.addEventListener('change', updateFileSelection);
    }

    if (dropBox && fileInput) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            dropBox.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropBox.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            dropBox.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropBox.classList.remove('is-dragover');
            });
        });
        dropBox.addEventListener('drop', (event) => {
            if (event.dataTransfer && event.dataTransfer.files.length > 0) {
                fileInput.files = event.dataTransfer.files;
                updateFileSelection();
            }
        });
    }

    form.addEventListener('submit', () => {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.setAttribute('aria-busy', 'true');
            const textSpan = submitBtn.querySelector('[data-btn-text]');
            const spinner = submitBtn.querySelector('[data-btn-spinner]');
            if (textSpan) {
                textSpan.textContent = 'Memproses laporan...';
            }
            if (spinner) {
                spinner.classList.remove('d-none');
            }
        }
        if (loadingAlert) {
            loadingAlert.classList.remove('d-none');
        }
    });
}

function initLoadingForms() {
    document.querySelectorAll('[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                const label = btn.getAttribute('data-loading-text');
                if (label) {
                    btn.textContent = label;
                }
            }
        });
    });
}

function initDialogs() {
    document.querySelectorAll('[data-open-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.getAttribute('data-open-dialog');
            const dialog = targetId ? document.getElementById(targetId) : null;
            if (!dialog) {
                return;
            }
            if (bootstrap.Dialog) {
                bootstrap.Dialog.getOrCreateInstance(dialog).show(trigger);
            } else if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.querySelectorAll('[data-close-dialog]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => {
                if (bootstrap.Dialog) {
                    bootstrap.Dialog.getOrCreateInstance(dialog).hide();
                } else {
                    dialog.close();
                }
            });
        });
    });
}

function initMobileMenu() {
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const drawer = document.getElementById('mobileNavPanel');
    if (!toggleBtn || !drawer) {
        return;
    }

    const collapseInstance = bootstrap.Collapse.getOrCreateInstance(drawer, { toggle: false });

    toggleBtn.addEventListener('click', () => {
        collapseInstance.toggle();
    });

    drawer.addEventListener('shown.bs.collapse', () => {
        toggleBtn.setAttribute('aria-expanded', 'true');
    });

    drawer.addEventListener('hidden.bs.collapse', () => {
        toggleBtn.setAttribute('aria-expanded', 'false');
    });

    drawer.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', () => {
            collapseInstance.hide();
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initImportForm();
    initLoadingForms();
    initDialogs();
    initMobileMenu();
});
