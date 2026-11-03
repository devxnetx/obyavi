const cookieKey = 'obyavi-cookie';
const dialog = document.querySelector('[data-cookie-dialog]');

if (dialog) {
    const open = () => dialog.showModal();

    document.querySelector('[data-cookie-settings]')?.addEventListener('click', open);

    dialog.querySelectorAll('[data-cookie-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            localStorage.setItem(cookieKey, button.dataset.cookieChoice);
            dialog.close();
        });
    });

    if (!localStorage.getItem(cookieKey)) {
        open();
    }
}

const form = document.querySelector('[data-ad-form]');

if (form) {
    const category = form.querySelector('[name="category"]');
    const panels = [...form.querySelectorAll('[data-category-panel]')];

    const filterDependents = (panel) => {
        panel.querySelectorAll('select[data-depends]').forEach((child) => {
            const parent = panel.querySelector(`[data-attribute="${child.dataset.depends}"]`);
            const parentValue = parent?.value ?? '';

            [...child.options].forEach((option) => {
                if (!option.value) {
                    return;
                }

                option.hidden = option.dataset.parent !== parentValue;
            });

            if (child.selectedOptions[0]?.hidden) {
                child.value = '';
            }
        });
    };

    const showPanel = () => {
        panels.forEach((panel) => {
            const active = panel.dataset.categoryPanel === category.value;
            panel.hidden = !active;
            panel.querySelectorAll('input, select, textarea').forEach((field) => {
                field.disabled = !active;
            });

            if (active) {
                filterDependents(panel);
            }
        });
    };

    category?.addEventListener('change', showPanel);
    form.addEventListener('change', (event) => {
        const panel = event.target.closest('[data-category-panel]');

        if (panel && event.target.matches('[data-attribute]')) {
            filterDependents(panel);
        }
    });
    showPanel();
}

const themeKey = 'obyavi-theme';

const applyTheme = (theme) => {
    const dark = theme === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.textContent = dark ? 'Светла' : 'Тъмна';
    });
};

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    localStorage.setItem(themeKey, next);
    applyTheme(next);
});

applyTheme(document.documentElement.classList.contains('dark') ? 'dark' : 'light');

const filterDrawer = document.querySelector('[data-filter-drawer]');
const desktopFilters = window.matchMedia('(min-width: 1024px)');

desktopFilters.addEventListener('change', () => {
    if (desktopFilters.matches && filterDrawer) {
        filterDrawer.open = true;
    }
});

const pickerSelection = new WeakMap();

const checkedInputs = (picker) => [...picker.querySelectorAll('[data-picker-options] input:checked')].filter((input) => input.value !== '');

const selectionKey = (picker) => checkedInputs(picker).map((input) => input.value).sort().join('\n');

const renderPickerValue = (picker) => {
    const box = picker.querySelector('[data-picker-value]');

    if (!box) {
        return;
    }

    const checked = checkedInputs(picker);
    box.replaceChildren();

    if (checked.length === 0) {
        const empty = [...picker.querySelectorAll('[data-picker-options] input:checked')].find((input) => input.value === '');
        const emptyLabel = empty?.closest('[data-picker-row]')?.dataset.label;

        if (picker.hasAttribute('data-show-empty') && emptyLabel) {
            const text = document.createElement('span');
            text.className = 'truncate';
            text.textContent = emptyLabel;
            box.append(text);

            return;
        }

        const placeholder = document.createElement('span');
        placeholder.className = 'truncate text-muted';
        placeholder.textContent = picker.dataset.name;
        box.append(placeholder);

        return;
    }

    if (!picker.hasAttribute('data-multiple')) {
        const text = document.createElement('span');
        text.className = 'truncate';
        text.textContent = checked[0].closest('[data-picker-row]')?.dataset.label || picker.dataset.name;
        box.append(text);

        return;
    }

    checked.forEach((input) => {
        const tag = document.createElement('span');
        tag.className = 'inline-flex items-center gap-1 rounded-md bg-paper px-1.5 py-0.5 text-xs text-ink';
        tag.dataset.pickerTag = '';
        tag.dataset.value = input.value;
        tag.append(document.createTextNode(input.closest('[data-picker-row]')?.dataset.label || ''));

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.dataset.pickerRemove = '';
        remove.className = 'leading-none';
        remove.setAttribute('aria-label', 'Премахни');
        remove.textContent = '×';
        tag.append(remove);
        box.append(tag);
    });
};

const selectedParentIds = (key) => {
    const parent = document.querySelector(`[data-picker][data-key="${key}"]`);

    if (!parent) {
        return [];
    }

    return [...parent.querySelectorAll('[data-picker-options] input:checked')]
        .map((input) => input.value)
        .filter(Boolean);
};

const applyPickerRows = (picker) => {
    const query = (picker.querySelector('[data-picker-search]')?.value || '').trim().toLowerCase();
    const allowed = picker.dataset.depends ? selectedParentIds(picker.dataset.depends) : null;

    picker.querySelectorAll('[data-picker-row]').forEach((row) => {
        const text = (row.dataset.label || row.textContent || '').toLowerCase();
        const searchOk = query === '' || text.includes(query);
        const parentOk = !allowed || allowed.length === 0 || (row.dataset.parent && allowed.includes(row.dataset.parent));

        if (row.hasAttribute('data-all')) {
            row.hidden = !searchOk;

            return;
        }

        row.hidden = !parentOk || !searchOk;

        if (!parentOk) {
            row.querySelectorAll('input').forEach((input) => {
                input.checked = false;
            });
        }
    });

    renderPickerValue(picker);
};

const closePicker = (picker) => {
    const changed = picker.hasAttribute('data-multiple')
        && pickerSelection.has(picker)
        && pickerSelection.get(picker) !== selectionKey(picker);

    delete picker.dataset.open;
    pickerSelection.delete(picker);
    const panel = picker.querySelector('[data-picker-panel]');
    const toggle = picker.querySelector('[data-picker-toggle]');

    if (panel) {
        panel.hidden = true;
    }

    if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
    }

    if (changed) {
        picker.closest('[data-filters]')?.requestSubmit();
    }
};

const openPicker = (picker) => {
    document.querySelectorAll('[data-picker][data-open]').forEach((other) => {
        if (other !== picker) {
            closePicker(other);
        }
    });

    const panel = picker.querySelector('[data-picker-panel]');
    picker.dataset.open = 'true';
    panel.hidden = false;
    panel.style.left = '0px';
    panel.style.right = 'auto';

    const rect = panel.getBoundingClientRect();

    if (rect.right > window.innerWidth - 8) {
        panel.style.left = 'auto';
        panel.style.right = '0px';
    }

    picker.querySelector('[data-picker-toggle]')?.setAttribute('aria-expanded', 'true');
    pickerSelection.set(picker, selectionKey(picker));
    picker.querySelector('[data-picker-search]')?.focus();
};

document.querySelectorAll('[data-picker]').forEach((picker) => {
    applyPickerRows(picker);

    picker.querySelector('[data-picker-toggle]')?.addEventListener('click', (event) => {
        if (event.target.closest('[data-picker-remove]')) {
            return;
        }

        if (picker.dataset.open) {
            closePicker(picker);
        } else {
            openPicker(picker);
        }
    });

    picker.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-picker-remove]');

        if (!remove) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        const value = remove.closest('[data-picker-tag]')?.dataset.value;
        const input = [...picker.querySelectorAll('[data-picker-options] input')].find((item) => item.value === value);

        if (input) {
            input.checked = false;
        }

        pickerSelection.delete(picker);
        applyPickerRows(picker);
        document.querySelectorAll(`[data-picker][data-depends="${picker.dataset.key}"]`).forEach(applyPickerRows);
        picker.closest('[data-filters]')?.requestSubmit();
    });

    picker.querySelector('[data-picker-search]')?.addEventListener('input', () => applyPickerRows(picker));
    picker.querySelector('[data-picker-search]')?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
});

document.addEventListener('change', (event) => {
    const picker = event.target.closest('[data-picker]');

    if (picker && event.target.matches('input')) {
        applyPickerRows(picker);
        document.querySelectorAll(`[data-picker][data-depends="${picker.dataset.key}"]`).forEach(applyPickerRows);

        if (event.target.matches('input[type="radio"]') && !picker.hasAttribute('data-multiple') && !picker.closest('[data-filters]')) {
            closePicker(picker);
        }
    }

    const choice = event.target.matches('input[type="checkbox"], input[type="radio"]') && event.target.closest('[data-filters]');
    const sort = event.target.matches('[data-sort]');
    const deferredMulti = event.target.closest('[data-picker][data-multiple]');

    if ((choice && !deferredMulti) || sort) {
        document.querySelector('[data-filters]')?.requestSubmit();
    }
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-picker][data-open]').forEach((picker) => {
        if (!picker.contains(event.target)) {
            closePicker(picker);
        }
    });
});

const hideMenus = (selector) => {
    document.querySelectorAll(selector).forEach((menu) => {
        menu.hidden = true;
    });
};

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-picker][data-open]').forEach(closePicker);
        hideMenus('[data-share-menu], [data-report-menu]');
    }
});

document.querySelectorAll('[data-share]').forEach((share) => {
    const menu = share.querySelector('[data-share-menu]');
    share.querySelector('[data-share-toggle]')?.addEventListener('click', () => {
        hideMenus('[data-report-menu]');
        menu.hidden = !menu.hidden;
    });
    share.querySelector('[data-copy]')?.addEventListener('click', async (event) => {
        const value = event.currentTarget.dataset.copy;
        try {
            await navigator.clipboard.writeText(value);
            event.currentTarget.textContent = 'Копирано';
        } catch (error) {}
        menu.hidden = true;
    });
});

document.querySelectorAll('[data-report]').forEach((report) => {
    const menu = report.querySelector('[data-report-menu]');
    report.querySelector('[data-report-toggle]')?.addEventListener('click', () => {
        hideMenus('[data-share-menu]');
        menu.hidden = !menu.hidden;
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-share], [data-report]').forEach((root) => {
        if (!root.contains(event.target)) {
            const menu = root.querySelector('[data-share-menu], [data-report-menu]');
            if (menu) {
                menu.hidden = true;
            }
        }
    });
});

document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const images = JSON.parse(gallery.dataset.images || '[]');

    if (images.length === 0) {
        return;
    }

    let active = 0;
    const main = gallery.querySelector('[data-gallery-main]');
    const count = gallery.querySelector('[data-gallery-count]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    const lightbox = gallery.querySelector('[data-lightbox]');
    const lightboxImage = gallery.querySelector('[data-lightbox-image]');
    const lightboxCount = gallery.querySelector('[data-lightbox-count]');
    const lightboxThumbs = [...gallery.querySelectorAll('[data-lightbox-thumb]')];

    const render = () => {
        const src = images[active];
        const label = `${active + 1} / ${images.length}`;

        if (main) {
            main.src = src;
        }

        if (lightboxImage) {
            lightboxImage.src = src;
        }

        if (count) {
            count.textContent = label;
        }

        if (lightboxCount) {
            lightboxCount.textContent = label;
        }

        thumbs.forEach((button, index) => {
            const on = index === active;
            button.classList.toggle('border-paper', on);
            button.classList.toggle('border-line', !on);
        });

        lightboxThumbs.forEach((button, index) => {
            const on = index === active;
            button.classList.toggle('ring-2', on);
            button.classList.toggle('ring-white', on);
            button.classList.toggle('opacity-50', !on);
        });
    };

    const step = (delta) => {
        active = (active + delta + images.length) % images.length;
        render();
    };

    const open = () => {
        if (!lightbox) {
            return;
        }

        lightbox.hidden = false;
        document.body.classList.add('overflow-hidden');
        render();
    };

    const close = () => {
        if (!lightbox) {
            return;
        }

        lightbox.hidden = true;
        document.body.classList.remove('overflow-hidden');
    };

    gallery.querySelector('[data-gallery-open]')?.addEventListener('click', open);
    gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => step(-1));
    gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => step(1));
    thumbs.forEach((button, index) => {
        button.addEventListener('click', () => {
            active = index;
            render();
        });
    });
    lightbox?.querySelector('[data-lightbox-close]')?.addEventListener('click', close);
    lightbox?.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            close();
        }
    });
    gallery.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => step(-1));
    gallery.querySelector('[data-lightbox-next]')?.addEventListener('click', () => step(1));
    lightboxThumbs.forEach((button, index) => {
        button.addEventListener('click', () => {
            active = index;
            render();
        });
    });

    const bindSwipe = (element) => {
        if (!element || images.length < 2) {
            return;
        }

        let startX = null;
        element.addEventListener('touchstart', (event) => {
            startX = event.changedTouches[0].screenX;
        }, { passive: true });
        element.addEventListener('touchend', (event) => {
            if (startX === null) {
                return;
            }

            const delta = event.changedTouches[0].screenX - startX;
            if (Math.abs(delta) > 40) {
                step(delta < 0 ? 1 : -1);
            }

            startX = null;
        });
    };

    bindSwipe(gallery.querySelector('[data-gallery-stage]'));
    bindSwipe(gallery.querySelector('[data-lightbox-stage]'));

    document.addEventListener('keydown', (event) => {
        if (!lightbox || lightbox.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            close();
        }

        if (event.key === 'ArrowLeft') {
            step(-1);
        }

        if (event.key === 'ArrowRight') {
            step(1);
        }
    });
});

document.querySelectorAll('[data-lease]').forEach((modal) => {
    const price = Number(modal.dataset.price);
    const banks = JSON.parse(modal.dataset.banks || '[]');
    const settings = JSON.parse(modal.dataset.leaseConfig || '{}');
    const button = document.querySelector('[data-lease-open]');
    const bankField = modal.querySelector('[data-lease-bank]');
    const downField = modal.querySelector('[data-lease-down]');
    const monthsField = modal.querySelector('[data-lease-months]');
    const downLabel = modal.querySelector('[data-lease-down-label]');
    const downAmount = modal.querySelector('[data-lease-down-amount]');
    const monthsLabel = modal.querySelector('[data-lease-months-label]');
    const monthly = modal.querySelector('[data-lease-monthly]');
    const monthlyBgn = modal.querySelector('[data-lease-monthly-bgn]');
    const total = modal.querySelector('[data-lease-total]');
    const interest = modal.querySelector('[data-lease-interest]');
    const rate = modal.querySelector('[data-lease-rate]');

    const formatMoney = (value) => new Intl.NumberFormat('bg-BG').format(Math.round(value)).replace(/\u00a0|\u202f/g, ' ');

    const selectedBank = () => banks.find((bank) => bank.slug === bankField.value) ?? banks[0];

    const maxMonths = () => Math.min(settings.max_months ?? 96, selectedBank()?.max_months ?? 96);

    const render = () => {
        const bank = selectedBank();

        if (!bank) {
            return;
        }

        let downPercent = Number(downField.value);
        let months = Number(monthsField.value);
        const limit = maxMonths();

        if (downPercent < bank.min_down_payment) {
            downPercent = bank.min_down_payment;
            downField.value = String(downPercent);
        }

        if (months > limit) {
            months = limit;
        }

        monthsField.max = String(limit);
        monthsField.value = String(months);

        const downPayment = Math.round(price * (downPercent / 100));
        const principal = Math.max(price - downPayment, 0);
        const monthlyRate = (bank.annual_rate ?? 8) / 100 / 12;
        let payment = 0;

        if (principal && monthlyRate && months) {
            const factor = (1 + monthlyRate) ** months;
            payment = Math.round((principal * monthlyRate * factor) / (factor - 1));
        }

        const paid = downPayment + payment * months;

        downLabel.textContent = String(downPercent);
        downAmount.textContent = formatMoney(downPayment);
        monthsLabel.textContent = String(months);
        monthly.textContent = formatMoney(payment);
        monthlyBgn.textContent = formatMoney(payment * (settings.eur_to_bgn ?? 1.95583));
        total.textContent = formatMoney(paid);
        interest.textContent = formatMoney(Math.max(paid - price, 0));
        rate.textContent = String(bank.annual_rate);
    };

    const open = () => {
        modal.hidden = false;
        button?.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        render();
    };

    const close = () => {
        modal.hidden = true;
        button?.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
    };

    button?.addEventListener('click', open);
    modal.querySelector('[data-lease-close]')?.addEventListener('click', close);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });
    bankField?.addEventListener('change', render);
    downField?.addEventListener('input', render);
    monthsField?.addEventListener('input', render);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    render();
});
