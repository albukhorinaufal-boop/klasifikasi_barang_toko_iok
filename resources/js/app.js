document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.querySelector('[data-drawer]');
    const backdrop = document.querySelector('[data-drawer-backdrop]');
    const openButtons = document.querySelectorAll('[data-drawer-open]');
    const closeButtons = document.querySelectorAll('[data-drawer-close]');

    const setDrawerOpen = (isOpen) => {
        if (!drawer || !backdrop) {
            return;
        }

        drawer.classList.toggle('-translate-x-full', !isOpen);
        drawer.setAttribute('aria-hidden', String(!isOpen));
        backdrop.classList.toggle('hidden', !isOpen);
        document.body.classList.toggle('overflow-hidden', isOpen);

        openButtons.forEach((button) => {
            button.setAttribute('aria-expanded', String(isOpen));
        });
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => setDrawerOpen(true));
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => setDrawerOpen(false));
    });

    backdrop?.addEventListener('click', () => setDrawerOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setDrawerOpen(false);
        }
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;

            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isHidden));
            button.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
        });
    });

    document.querySelectorAll('[data-flash-close]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('[data-flash]')?.remove();
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();

            return;
        }

        if (form.hasAttribute('data-prevent-double-submit')) {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();

                return;
            }

            form.dataset.submitting = 'true';
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-disabled', 'true');
                submitButton.classList.add('opacity-70', 'cursor-not-allowed');
                submitButton.textContent = 'Menyimpan...';
            }
        }
    });

    const formatDigitsToDate = (raw) => {
        const digits = raw.replace(/\D/g, '').slice(0, 8);
        if (digits.length <= 2) {
            return digits;
        }
        if (digits.length <= 4) {
            return `${digits.slice(0, 2)}/${digits.slice(2)}`;
        }

        return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
    };

    const displayToIso = (value) => {
        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value.trim());
        if (!match) {
            return '';
        }

        return `${match[3]}-${match[2]}-${match[1]}`;
    };

    const isoToDisplay = (value) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value.trim());
        if (!match) {
            return '';
        }

        return `${match[3]}/${match[2]}/${match[1]}`;
    };

    document.querySelectorAll('[data-date-field]').forEach((wrapper) => {
        const textInput = wrapper.querySelector('[data-date-text]');
        const nativeInput = wrapper.querySelector('[data-date-native]');
        const trigger = wrapper.querySelector('[data-date-picker-trigger]');

        if (!textInput) {
            return;
        }

        textInput.addEventListener('input', () => {
            const formatted = formatDigitsToDate(textInput.value);
            if (textInput.value !== formatted) {
                textInput.value = formatted;
            }
            if (nativeInput) {
                nativeInput.value = displayToIso(formatted);
            }
        });

        trigger?.addEventListener('click', () => {
            if (!nativeInput) {
                textInput.focus();

                return;
            }

            nativeInput.value = displayToIso(textInput.value);

            if (typeof nativeInput.showPicker === 'function') {
                nativeInput.showPicker();
            } else {
                nativeInput.focus();
                nativeInput.click();
            }
        });

        nativeInput?.addEventListener('change', () => {
            const display = isoToDisplay(nativeInput.value);
            if (display) {
                textInput.value = display;
                textInput.dispatchEvent(new Event('change', { bubbles: true }));
                textInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const label = input.closest('label');
        const nameDisplay = label?.querySelector('[data-file-name]');

        input.addEventListener('change', () => {
            if (!nameDisplay) {
                return;
            }

            const file = input.files?.[0];
            if (file) {
                nameDisplay.textContent = file.name;
                nameDisplay.classList.remove('text-ink-muted');
                nameDisplay.classList.add('font-medium', 'text-ink');
            } else {
                nameDisplay.textContent = 'Belum ada berkas dipilih';
                nameDisplay.classList.add('text-ink-muted');
                nameDisplay.classList.remove('font-medium', 'text-ink');
            }
        });
    });

    const saleForm = document.querySelector('[data-sale-form]');
    if (saleForm) {
        const rowsContainer = saleForm.querySelector('[data-sale-rows]');
        const addButton = saleForm.querySelector('[data-add-sale-row]');
        const totalEl = saleForm.querySelector('[data-sale-total]');
        const template = document.querySelector('[data-sale-row-template]');
        const rupiahFormatter = new Intl.NumberFormat('id-ID');
        let nextIndex = rowsContainer ? rowsContainer.querySelectorAll('[data-sale-row]').length : 0;

        const recalculateSaleTotals = () => {
            if (!rowsContainer) {
                return;
            }

            const rows = rowsContainer.querySelectorAll('[data-sale-row]');
            let grandTotal = 0;

            rows.forEach((row) => {
                const select = row.querySelector('[data-sale-product]');
                const quantityInput = row.querySelector('[data-sale-quantity]');
                const subtotalEl = row.querySelector('[data-sale-subtotal]');
                const removeButton = row.querySelector('[data-remove-sale-row]');

                const selectedOption = select?.options[select.selectedIndex];
                const price = Number(selectedOption?.dataset.price || 0);
                const quantity = Math.max(0, Number(quantityInput?.value || 0));
                const subtotal = price * quantity;

                grandTotal += subtotal;

                if (subtotalEl) {
                    subtotalEl.textContent = `Rp ${rupiahFormatter.format(subtotal)}`;
                }

                if (removeButton) {
                    removeButton.disabled = rows.length <= 1;
                    removeButton.classList.toggle('opacity-40', rows.length <= 1);
                    removeButton.classList.toggle('cursor-not-allowed', rows.length <= 1);
                }
            });

            if (totalEl) {
                totalEl.textContent = `Rp ${rupiahFormatter.format(grandTotal)}`;
            }
        };

        addButton?.addEventListener('click', () => {
            if (!template || !rowsContainer) {
                return;
            }

            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            nextIndex += 1;

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const newRow = wrapper.firstElementChild;

            if (newRow) {
                rowsContainer.appendChild(newRow);
                recalculateSaleTotals();
                newRow.querySelector('[data-sale-product]')?.focus();
            }
        });

        rowsContainer?.addEventListener('change', (event) => {
            if (event.target.matches('[data-sale-product], [data-sale-quantity]')) {
                recalculateSaleTotals();
            }
        });

        rowsContainer?.addEventListener('input', (event) => {
            if (event.target.matches('[data-sale-quantity]')) {
                recalculateSaleTotals();
            }
        });

        rowsContainer?.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-sale-row]');
            if (!removeButton) {
                return;
            }

            const rows = rowsContainer.querySelectorAll('[data-sale-row]');
            if (rows.length <= 1) {
                return;
            }

            removeButton.closest('[data-sale-row]')?.remove();
            recalculateSaleTotals();
        });

        recalculateSaleTotals();
    }

    const importForm = document.querySelector('[data-import-form]');
    if (importForm) {
        const modeGroup = importForm.querySelector('[data-import-mode-group]');
        const typeInputs = importForm.querySelectorAll('[data-import-type]');

        const syncImportMode = () => {
            const selected = importForm.querySelector('[data-import-type]:checked')?.value;
            modeGroup?.classList.toggle('hidden', selected !== 'transactions');
        };

        typeInputs.forEach((input) => {
            input.addEventListener('change', syncImportMode);
        });

        syncImportMode();
    }

    const kmeansForm = document.querySelector('[data-kmeans-form]');
    if (kmeansForm) {
        const checkUrl = kmeansForm.getAttribute('data-check-url');
        const startInput = kmeansForm.querySelector('input[name="start_date"]');
        const endInput = kmeansForm.querySelector('input[name="end_date"]');
        const submitButton = kmeansForm.querySelector('[data-kmeans-submit]');
        const statusBox = document.querySelector('[data-kmeans-status]');
        let debounceTimer = null;

        const applyKMeansStatus = (canRun, text) => {
            if (submitButton) {
                submitButton.disabled = !canRun;
                submitButton.setAttribute('aria-disabled', String(!canRun));
                submitButton.classList.toggle('bg-brand-700', canRun);
                submitButton.classList.toggle('text-white', canRun);
                submitButton.classList.toggle('hover:bg-brand-800', canRun);
                submitButton.classList.toggle('bg-canvas', !canRun);
                submitButton.classList.toggle('text-ink-muted', !canRun);
                submitButton.classList.toggle('border', !canRun);
                submitButton.classList.toggle('border-line', !canRun);
                submitButton.classList.toggle('cursor-not-allowed', !canRun);
            }

            if (statusBox) {
                statusBox.textContent = text;
                statusBox.classList.toggle('border-emerald-200', canRun);
                statusBox.classList.toggle('bg-emerald-50', canRun);
                statusBox.classList.toggle('text-emerald-900', canRun);
                statusBox.classList.toggle('border-amber-200', !canRun);
                statusBox.classList.toggle('bg-amber-50', !canRun);
                statusBox.classList.toggle('text-amber-900', !canRun);
            }
        };

        const checkPeriodReadiness = async () => {
            if (!checkUrl || !startInput || !endInput) {
                return;
            }

            const startVal = startInput.value.trim();
            const endVal = endInput.value.trim();

            if (startVal.length < 10 || endVal.length < 10) {
                return;
            }

            try {
                const params = new URLSearchParams({ start_date: startVal, end_date: endVal });
                const response = await fetch(`${checkUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (!data.valid_range) {
                    applyKMeansStatus(false, data.message || 'Rentang tanggal tidak valid.');

                    return;
                }

                if (data.can_run) {
                    applyKMeansStatus(
                        true,
                        `${data.sold_products} barang terjual pada periode terpilih. Siap dikelompokkan.`,
                    );
                } else {
                    applyKMeansStatus(
                        false,
                        `${data.sold_products} barang terjual pada periode terpilih (${data.distinct_points} pola penjualan berbeda). Minimal 3 barang dengan penjualan berbeda diperlukan untuk mengelompokkan barang.`,
                    );
                }
            } catch {
                // Keep server-rendered state if network check fails.
            }
        };

        const scheduleCheck = () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(checkPeriodReadiness, 250);
        };

        startInput?.addEventListener('change', scheduleCheck);
        endInput?.addEventListener('change', scheduleCheck);
        startInput?.addEventListener('input', scheduleCheck);
        endInput?.addEventListener('input', scheduleCheck);
    }
});
