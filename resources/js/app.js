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
    const steps = [...form.querySelectorAll('[data-step]')];
    const tabs = [...form.querySelectorAll('[data-goto]')];
    const back = form.querySelector('[data-back]');
    const next = form.querySelector('[data-next]');
    const publish = form.querySelector('[data-publish]');
    const overlay = document.querySelector('[data-publish-overlay]');
    const editor = form.querySelector('[data-editor-body]');
    const description = form.querySelector('[data-description]');
    const photoInput = form.querySelector('[data-photos]');
    const photoList = form.querySelector('[data-photo-list]');
    const drop = form.querySelector('[data-drop]');
    const files = [];
    const previewUrls = new Map();
    let step = Number(form.dataset.initialStep || '1');
    let dragFrom = null;

    if (![1, 2, 3].includes(step)) {
        step = 1;
    }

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

    const setError = (name, message) => {
        const note = form.querySelector(`[data-error-for="${name}"]`);

        if (!note) {
            return;
        }

        note.textContent = message;
        note.hidden = false;
    };

    const setFieldError = (field, message) => {
        const note = field.parentElement?.querySelector('[data-field-error]');

        if (!note) {
            return;
        }

        note.textContent = message;
        note.hidden = false;
    };

    const clearStepErrors = (number) => {
        form.querySelector(`[data-step="${number}"]`)?.querySelectorAll('[data-error-for], [data-field-error]').forEach((note) => {
            note.textContent = '';
            note.hidden = true;
        });
    };

    const focusError = (number) => {
        const note = form.querySelector(`[data-step="${number}"]`)?.querySelector('[data-error-for]:not([hidden]), [data-field-error]:not([hidden])');
        const field = note?.parentElement?.querySelector('input, select, textarea, [data-editor-body]');
        note?.scrollIntoView({ block: 'nearest' });
        field?.focus();
    };

    const digits = (value) => value.replace(/\D+/g, '');

    const editorText = () => (editor?.innerText || '').replace(/\u00a0/g, ' ').trim();

    const syncEditor = () => {
        if (!editor || !description) {
            return;
        }

        const html = editor.innerHTML.trim();
        description.value = /<\/?[a-z][\s\S]*>/i.test(html) ? html : editorText();
    };

    const paintTab = (tab, on) => {
        tab.setAttribute('aria-current', on ? 'step' : 'false');
        tab.classList.toggle('border-paper', on);
        tab.classList.toggle('bg-panel', on);
        tab.classList.toggle('text-paper', on);
        tab.classList.toggle('border-line', !on);
        tab.classList.toggle('text-muted', !on);
    };

    const showStep = (nextStep) => {
        step = nextStep;
        steps.forEach((panel) => {
            panel.hidden = Number(panel.dataset.step) !== step;
        });
        tabs.forEach((tab) => paintTab(tab, Number(tab.dataset.goto) === step));

        if (back) {
            back.hidden = step === 1;
        }

        if (next) {
            next.hidden = step === 3;
        }

        if (publish) {
            publish.hidden = step !== 3;
        }
    };

    const validateDetails = () => {
        clearStepErrors(1);
        let ok = true;
        const title = form.querySelector('[name="title"]');
        const price = form.querySelector('[name="price"]');
        const city = form.querySelector('[name="city_id"]');
        const phone = form.querySelector('[name="phone"]');
        const titleValue = title.value.trim();
        const priceValue = price.value.trim();
        const phoneDigits = digits(phone.value);

        if (titleValue === '') {
            setError('title', 'Въведете заглавие.');
            ok = false;
        } else if (titleValue.length > 120) {
            setError('title', 'Заглавието е до 120 символа.');
            ok = false;
        }

        if (priceValue !== '' && !/^\d+$/.test(priceValue)) {
            setError('price', 'Цената трябва да е цяло число.');
            ok = false;
        } else if (priceValue !== '' && Number(priceValue) > 100000000) {
            setError('price', 'Цената е твърде висока.');
            ok = false;
        }

        if (category.value === '') {
            setError('category', 'Изберете категория.');
            ok = false;
        }

        if (city.value === '') {
            setError('city_id', 'Изберете град.');
            ok = false;
        }

        if (phone.value.trim() === '') {
            setError('phone', 'Въведете телефон.');
            ok = false;
        } else if (phoneDigits.length < 8 || phoneDigits.length > 15) {
            setError('phone', 'Въведете валиден телефон.');
            ok = false;
        }

        return ok;
    };

    const validateMedia = () => {
        clearStepErrors(2);
        syncEditor();
        let ok = true;

        if (editorText() === '') {
            setError('description', 'Въведете описание.');
            ok = false;
        }

        if (files.length > 8) {
            setError('photos', 'Можете да качите до 8 снимки.');
            ok = false;
        }

        files.forEach((file) => {
            if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                setError('photos', 'Качете снимка.');
                ok = false;
            } else if (file.size > 5120 * 1024) {
                setError('photos', 'Всяка снимка трябва да е до 5 MB.');
                ok = false;
            }
        });

        return ok;
    };

    const validateAttributes = () => {
        clearStepErrors(3);
        const panel = panels.find((item) => item.dataset.categoryPanel === category.value);

        if (!panel) {
            setError('category', 'Изберете категория.');

            return false;
        }

        let ok = true;

        panel.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.disabled) {
                return;
            }

            const label = field.dataset.label || 'полето';
            const value = field.value.trim();

            if (field.hasAttribute('data-required') && value === '') {
                setFieldError(field, `Попълнете ${label}.`);
                ok = false;

                return;
            }

            if (value === '') {
                return;
            }

            if (field.inputMode === 'numeric' && !/^\d+$/.test(value)) {
                setFieldError(field, `${label} трябва да е цяло число.`);
                ok = false;

                return;
            }

            if (field.hasAttribute('min') && Number(value) < Number(field.min)) {
                setFieldError(field, `${label} е твърде малко.`);
                ok = false;
            } else if (field.hasAttribute('max') && Number(value) > Number(field.max)) {
                setFieldError(field, `${label} е твърде голямо.`);
                ok = false;
            } else if (field.hasAttribute('maxlength') && value.length > Number(field.getAttribute('maxlength'))) {
                setFieldError(field, `${label} е до 120 символа.`);
                ok = false;
            }
        });

        return ok;
    };

    const validate = (number) => {
        if (number === 1) {
            return validateDetails();
        }

        if (number === 2) {
            return validateMedia();
        }

        return validateAttributes();
    };

    const go = (target) => {
        if (target === step) {
            return;
        }

        if (target < step) {
            showStep(target);

            return;
        }

        for (let number = step; number < target; number += 1) {
            if (!validate(number)) {
                showStep(number);
                focusError(number);

                return;
            }
        }

        showStep(target);
    };

    const urlFor = (file) => {
        if (!previewUrls.has(file)) {
            previewUrls.set(file, URL.createObjectURL(file));
        }

        return previewUrls.get(file);
    };

    const moveFile = (from, to) => {
        if (to < 0 || to >= files.length || from === to) {
            return;
        }

        const [file] = files.splice(from, 1);
        files.splice(to, 0, file);
        renderPhotos();
    };

    const removeFile = (index) => {
        const [file] = files.splice(index, 1);
        const url = previewUrls.get(file);

        if (url) {
            URL.revokeObjectURL(url);
            previewUrls.delete(file);
        }

        renderPhotos();
    };

    const renderPhotos = () => {
        if (!photoList) {
            return;
        }

        photoList.replaceChildren();
        dragFrom = null;

        files.forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'relative aspect-square overflow-hidden rounded-xl border border-line bg-panel';
            item.draggable = true;
            item.dataset.photoItem = String(index);

            const image = document.createElement('img');
            image.src = urlFor(file);
            image.alt = '';
            image.className = 'h-full w-full object-cover';
            item.append(image);

            const bar = document.createElement('div');
            bar.className = 'absolute inset-x-0 bottom-0 flex justify-between bg-page/80 p-1';

            const control = (label, onClick, disabled) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = disabled;
                button.className = 'rounded-md px-1.5 text-sm text-paper disabled:opacity-30';
                button.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    onClick();
                });

                return button;
            };

            bar.append(
                control('‹', () => moveFile(index, index - 1), index === 0),
                control('›', () => moveFile(index, index + 1), index === files.length - 1),
                control('×', () => removeFile(index), false),
            );
            item.append(bar);

            item.addEventListener('dragstart', (event) => {
                dragFrom = index;
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(index));
            });
            item.addEventListener('dragover', (event) => {
                if (dragFrom === null) {
                    return;
                }

                event.preventDefault();
                item.dataset.over = '1';
            });
            item.addEventListener('dragleave', () => item.removeAttribute('data-over'));
            item.addEventListener('drop', (event) => {
                event.preventDefault();
                event.stopPropagation();
                item.removeAttribute('data-over');
                const from = dragFrom;
                dragFrom = null;

                if (from !== null) {
                    moveFile(from, index);
                }
            });
            item.addEventListener('dragend', () => {
                dragFrom = null;
                item.removeAttribute('data-over');
            });

            photoList.append(item);
        });
    };

    const addFiles = (list) => {
        let message = '';

        [...(list || [])].forEach((file) => {
            if (files.length >= 8) {
                message = 'Можете да качите до 8 снимки.';

                return;
            }

            if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                message = 'Качете снимка.';

                return;
            }

            if (file.size > 5120 * 1024) {
                message = 'Всяка снимка трябва да е до 5 MB.';

                return;
            }

            files.push(file);
        });

        renderPhotos();

        if (message) {
            setError('photos', message);
        }
    };

    const syncPhotos = () => {
        if (!photoInput || typeof DataTransfer === 'undefined') {
            return;
        }

        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        photoInput.files = transfer.files;
    };

    category?.addEventListener('change', showPanel);
    form.addEventListener('change', (event) => {
        const panel = event.target.closest('[data-category-panel]');

        if (panel && event.target.matches('[data-attribute]')) {
            filterDependents(panel);
        }
    });
    form.addEventListener('input', (event) => {
        const note = event.target.parentElement?.querySelector(':scope > [data-error-for], :scope > [data-field-error]');

        if (note) {
            note.textContent = '';
            note.hidden = true;
        }
    });
    form.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.metaKey || event.ctrlKey) {
            return;
        }

        if (event.target.closest('[data-editor-body]') || step === 3 || !event.target.matches('input, select')) {
            return;
        }

        event.preventDefault();
        go(step + 1);
    });

    tabs.forEach((tab) => tab.addEventListener('click', () => go(Number(tab.dataset.goto))));
    back?.addEventListener('click', () => go(step - 1));
    next?.addEventListener('click', () => go(step + 1));

    photoInput?.addEventListener('change', () => {
        addFiles(photoInput.files);
        photoInput.value = '';
    });
    drop?.addEventListener('dragover', (event) => {
        event.preventDefault();
        drop.dataset.over = '1';
    });
    drop?.addEventListener('dragleave', (event) => {
        if (!drop.contains(event.relatedTarget)) {
            drop.removeAttribute('data-over');
        }
    });
    drop?.addEventListener('drop', (event) => {
        event.preventDefault();
        drop.removeAttribute('data-over');

        if (dragFrom !== null) {
            dragFrom = null;

            return;
        }

        addFiles(event.dataTransfer?.files);
    });

    editor?.addEventListener('input', () => {
        syncEditor();
        const note = form.querySelector('[data-error-for="description"]');

        if (note) {
            note.textContent = '';
            note.hidden = true;
        }
    });
    form.querySelectorAll('[data-cmd]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            editor?.focus();
            document.execCommand(button.dataset.cmd, false, null);
            syncEditor();
        });
    });
    form.querySelector('[data-link]')?.addEventListener('mousedown', (event) => event.preventDefault());
    form.querySelector('[data-link]')?.addEventListener('click', () => {
        const selection = window.getSelection();
        const range = selection && selection.rangeCount ? selection.getRangeAt(0) : null;
        const href = window.prompt('Адрес на връзката');

        if (!href) {
            return;
        }

        const clean = href.trim();
        editor?.focus();

        if (range && selection) {
            selection.removeAllRanges();
            selection.addRange(range);
        }

        if (!/^(https?:\/\/|mailto:)/i.test(clean)) {
            setError('description', 'Връзката трябва да започва с http://, https:// или mailto:.');

            return;
        }

        document.execCommand('createLink', false, clean);
        syncEditor();
    });

    form.addEventListener('submit', (event) => {
        if (step !== 3) {
            event.preventDefault();

            return;
        }

        syncEditor();
        syncPhotos();

        for (let number = 1; number <= 3; number += 1) {
            if (!validate(number)) {
                event.preventDefault();
                showStep(number);
                focusError(number);

                return;
            }
        }

        if (overlay) {
            overlay.hidden = false;
        }

        if (publish) {
            publish.disabled = true;
        }

        if (next) {
            next.disabled = true;
        }

        if (back) {
            back.disabled = true;
        }
    });

    showPanel();
    showStep(step);
}

const themeKey = 'obyavi-theme';

const applyTheme = (theme) => {
    const dark = theme === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-checked', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'Светла тема' : 'Тъмна тема');
    });
};

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    localStorage.setItem(themeKey, next);
    applyTheme(next);
});

applyTheme(document.documentElement.classList.contains('dark') ? 'dark' : 'light');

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
        if (picker.dataset.placeholder && window.matchMedia('(max-width: 767px)').matches) {
            const placeholder = document.createElement('span');
            placeholder.className = 'truncate text-muted';
            placeholder.textContent = picker.dataset.placeholder;
            box.append(placeholder);

            return;
        }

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
        panel.style.position = '';
        panel.style.top = '';
        panel.style.width = '';
        panel.style.left = '';
        panel.style.right = '';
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
    const toggle = picker.querySelector('[data-picker-toggle]');
    picker.dataset.open = 'true';
    panel.hidden = false;

    if (picker.closest('dialog[open]')) {
        const anchor = toggle.getBoundingClientRect();
        panel.style.position = 'fixed';
        panel.style.left = `${anchor.left}px`;
        panel.style.width = `${anchor.width}px`;
        panel.style.right = 'auto';
        panel.style.top = `${anchor.bottom + 4}px`;
        const rect = panel.getBoundingClientRect();

        if (rect.bottom > window.innerHeight - 8) {
            panel.style.top = `${Math.max(8, anchor.top - rect.height - 4)}px`;
        }
    } else {
        panel.style.position = '';
        panel.style.top = '';
        panel.style.width = '';
        panel.style.left = '0px';
        panel.style.right = 'auto';
        const rect = panel.getBoundingClientRect();

        if (rect.right > window.innerWidth - 8) {
            panel.style.left = 'auto';
            panel.style.right = '0px';
        }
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

document.querySelectorAll('[data-filters-root]').forEach((root) => {
    const button = root.querySelector('[data-filters-open]');
    const dialog = root.querySelector('[data-filters-modal]');
    const slot = root.querySelector('[data-filters-slot]');

    if (!button || !dialog) {
        return;
    }

    const breakpoint = Number(dialog.dataset.filtersBreak || 1024);
    const form = () => slot?.querySelector('form') || dialog.querySelector('form');

    const restore = () => {
        const panel = form();

        if (slot && panel && window.innerWidth >= breakpoint) {
            slot.append(panel);
        }
    };

    button.addEventListener('click', () => {
        const panel = form();

        if (slot && panel) {
            dialog.append(panel);
        }

        dialog.showModal();
        button.setAttribute('aria-expanded', 'true');
    });

    dialog.querySelector('[data-filters-close]')?.addEventListener('click', () => dialog.close());

    dialog.addEventListener('cancel', (event) => {
        const picker = dialog.querySelector('[data-picker][data-open]');

        if (picker) {
            event.preventDefault();
            closePicker(picker);
        }
    });

    dialog.addEventListener('close', () => {
        button.setAttribute('aria-expanded', 'false');
        restore();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= breakpoint && dialog.open) {
            dialog.close();
        }

        restore();
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-picker][data-open]').forEach((picker) => {
            if (!picker.closest('dialog[open]')) {
                closePicker(picker);
            }
        });
        hideMenus('[data-share-menu], [data-report-menu], [data-account-panel]');
        document.querySelectorAll('[data-account-toggle]').forEach((button) => {
            button.setAttribute('aria-expanded', 'false');
        });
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

document.querySelectorAll('[data-account-menu]').forEach((menu) => {
    const panel = menu.querySelector('[data-account-panel]');
    const toggle = menu.querySelector('[data-account-toggle]');

    toggle?.addEventListener('click', () => {
        const open = panel.hidden;
        hideMenus('[data-share-menu], [data-report-menu], [data-account-panel]');
        document.querySelectorAll('[data-account-toggle]').forEach((button) => {
            button.setAttribute('aria-expanded', 'false');
        });
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-share], [data-report], [data-account-menu]').forEach((root) => {
        if (!root.contains(event.target)) {
            const menu = root.querySelector('[data-share-menu], [data-report-menu], [data-account-panel]');
            if (menu) {
                menu.hidden = true;
            }
            root.querySelector('[data-account-toggle]')?.setAttribute('aria-expanded', 'false');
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

const escapeHtml = (value) => String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');

document.querySelectorAll('[data-search-suggest]').forEach((form) => {
    const input = form.querySelector('input[name="q"]');
    const panel = form.querySelector('[data-suggest-panel]');

    if (!input || !panel) {
        return;
    }

    let request = null;

    const close = () => {
        panel.hidden = true;
        panel.innerHTML = '';
    };

    const activate = (items, index) => {
        items.forEach((item, itemIndex) => {
            const active = itemIndex === index;
            item.dataset.active = active ? 'true' : 'false';
            item.classList.toggle('bg-panel', active);
        });
    };

    const render = (payload) => {
        const rows = [];

        const resultMark = (count) => {
            const total = Number(count) || 0;
            const word = total === 1 ? 'резултат' : 'резултата';
            const text = `${total} ${word}`;

            return `<span data-suggest-meta class="shrink-0 text-xs text-muted">${escapeHtml(text)}</span>`;
        };
        const suggestion = (url, name, count, nameClass) => `<a data-suggest-item href="${escapeHtml(url)}" class="flex min-w-0 items-baseline px-4 py-2 text-sm hover:bg-panel"><span data-suggest-title class="truncate ${nameClass}">${escapeHtml(name)}</span>${resultMark(count)}</a>`;

        payload.categories.forEach((category) => {
            rows.push(suggestion(category.url, category.name, category.count, 'font-medium'));
        });

        if (payload.search) {
            rows.push(suggestion(payload.search.url, payload.search.name, payload.search.count, ''));
        }

        payload.ads.forEach((ad) => {
            rows.push(`<a data-suggest-item href="${escapeHtml(ad.url)}" class="flex min-w-0 items-center justify-between gap-3 px-4 py-2 text-sm hover:bg-panel"><span data-suggest-title class="truncate">${escapeHtml(ad.title)}</span><span data-suggest-meta class="shrink-0 text-muted">${escapeHtml(ad.meta)}</span></a>`);
        });

        if (form.hasAttribute('data-search-open')) {
            rows.push('<button type="button" data-suggest-item data-suggest-cancel class="block w-full truncate px-4 py-2 text-left text-sm text-muted hover:bg-panel">Откажи търсенето</button>');
        }

        if (rows.length === 0) {
            close();
            return;
        }

        panel.innerHTML = rows.join('');
        panel.hidden = false;
    };

    const mobileSearch = window.matchMedia('(max-width: 767px)');

    const openMobileSearch = () => {
        if (!mobileSearch.matches) {
            return;
        }

        form.setAttribute('data-search-open', '');
        document.documentElement.setAttribute('data-mobile-search', '');
    };

    const cancelSearch = () => {
        input.value = '';
        close();
        form.removeAttribute('data-search-open');
        document.documentElement.removeAttribute('data-mobile-search');
        input.blur();
    };

    const showWaiting = () => {
        if (!form.hasAttribute('data-search-open')) {
            close();
            return;
        }

        panel.innerHTML = '<button type="button" data-suggest-item data-suggest-cancel class="block w-full truncate px-4 py-2 text-left text-sm text-muted hover:bg-panel">Откажи търсенето</button>';
        panel.hidden = false;
    };

    const refresh = () => {
        const term = input.value.trim();

        if (term.length < 1) {
            request?.abort();
            showWaiting();
            return;
        }

        const city = form.querySelector('input[name="city"]:checked')?.value || '';
        const url = new URL(form.dataset.suggestUrl, window.location.origin);
        url.searchParams.set('q', term);

        if (city) {
            url.searchParams.set('city', city);
        }

        request?.abort();
        request = new AbortController();

        fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal })
            .then((response) => (response.ok ? response.json() : null))
            .then((payload) => {
                if (payload) {
                    render(payload);
                }
            })
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    showWaiting();
                }
            });
    };

    const reopen = () => {
        if (!panel.hidden) {
            return;
        }

        refresh();
    };

    input.addEventListener('input', refresh);

    input.addEventListener('focus', () => {
        openMobileSearch();
        reopen();
    });
    input.addEventListener('click', () => {
        openMobileSearch();
        reopen();
    });

    mobileSearch.addEventListener('change', () => {
        if (!mobileSearch.matches) {
            form.removeAttribute('data-search-open');
            document.documentElement.removeAttribute('data-mobile-search');
        }

        const cityPicker = form.querySelector('[data-search-city]');

        if (cityPicker) {
            applyPickerRows(cityPicker);
        }
    });

    form.addEventListener('change', (event) => {
        if (event.target.name === 'city') {
            refresh();
        }
    });

    input.addEventListener('keydown', (event) => {
        const items = [...panel.querySelectorAll('[data-suggest-item]')];

        if (event.key === 'Escape') {
            if (form.hasAttribute('data-search-open')) {
                cancelSearch();
                return;
            }

            close();
            return;
        }

        if (panel.hidden || items.length === 0) {
            return;
        }

        const current = items.findIndex((item) => item.dataset.active === 'true');

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = event.key === 'ArrowDown' ? current + 1 : current - 1;
            const index = (next + items.length) % items.length;
            activate(items, index);
            items[index].scrollIntoView({ block: 'nearest' });
        }

        if (event.key === 'Enter' && current >= 0) {
            event.preventDefault();

            if (items[current].hasAttribute('data-suggest-cancel')) {
                cancelSearch();
                return;
            }

            window.location.href = items[current].href;
        }
    });

    panel.addEventListener('mousedown', (event) => {
        event.preventDefault();
    });

    panel.addEventListener('click', (event) => {
        if (event.target.closest('[data-suggest-cancel]')) {
            cancelSearch();
        }
    });

    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) {
            close();
        }
    });
});

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

const setBagCount = (name, count) => {
    document.querySelectorAll(`[data-bag-count="${name}"]`).forEach((badge) => {
        badge.textContent = String(count);
        badge.hidden = count < 1;
    });
};

const setFavorited = (adId, favorited) => {
    document.querySelectorAll(`[data-favorite-form][data-ad-id="${adId}"]`).forEach((form) => {
        const button = form.querySelector('button');

        if (!button) {
            return;
        }

        button.setAttribute('aria-pressed', favorited ? 'true' : 'false');
        button.setAttribute('aria-label', favorited ? 'Премахни от любими' : 'Добави в любими');
        button.classList.toggle('text-paper', favorited);
        button.classList.toggle('text-muted', !favorited);
        form.querySelector('svg')?.setAttribute('fill', favorited ? 'currentColor' : 'none');
        const label = form.querySelector('[data-favorite-label]');

        if (label) {
            label.textContent = favorited ? 'Запазено' : 'Запази';
        }
    });
};

const bagDrawer = (name) => document.querySelector(`[data-drawer="${name}"]`);

const loadBagDrawer = async (name) => {
    const drawer = bagDrawer(name);
    const body = drawer?.querySelector('[data-drawer-body]');

    if (!drawer || !body) {
        return;
    }

    const response = await fetch(drawer.dataset.url, { headers: { Accept: 'text/html' } });
    body.innerHTML = response.ok
        ? await response.text()
        : '<p class="text-sm text-muted">Неуспешно зареждане.</p>';
};

const closeBagDrawers = () => {
    document.querySelectorAll('[data-drawer]').forEach((drawer) => {
        drawer.hidden = true;
    });
    document.querySelectorAll('[data-open-drawer]').forEach((button) => {
        button.setAttribute('aria-expanded', 'false');
    });
    document.body.classList.remove('overflow-hidden');
};

const openBagDrawer = async (name) => {
    document.querySelectorAll('[data-drawer]').forEach((drawer) => {
        const open = drawer.dataset.drawer === name;
        drawer.hidden = !open;

        if (!open) {
            return;
        }

        const note = drawer.querySelector('[data-drawer-note]');

        if (note) {
            note.hidden = true;
            note.textContent = '';
        }
    });
    document.querySelectorAll('[data-open-drawer]').forEach((button) => {
        button.setAttribute('aria-expanded', button.dataset.openDrawer === name ? 'true' : 'false');
    });
    document.body.classList.add('overflow-hidden');
    await loadBagDrawer(name);
};

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-drawer]');

    if (opener) {
        const name = opener.dataset.openDrawer;
        const drawer = bagDrawer(name);

        if (drawer && !drawer.hidden) {
            closeBagDrawers();
        } else {
            openBagDrawer(name);
        }

        return;
    }

    if (event.target.closest('[data-drawer-close]')) {
        closeBagDrawers();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeBagDrawers();
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-favorite-form], [data-compare-form], [data-compare-clear]');

    if (!form) {
        return;
    }

    event.preventDefault();

    const response = await fetch(form.action, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': form.querySelector('[name="_token"]')?.value || csrfToken(),
        },
    });

    if (!response.ok) {
        return;
    }

    const data = await response.json();

    if (form.hasAttribute('data-favorite-form')) {
        setFavorited(form.dataset.adId, Boolean(data.favorited));
        setBagCount('favorites', data.count);
    } else {
        setBagCount('compare', data.count);
    }

    const note = (form.closest('[data-drawer]') || document.querySelector('[data-drawer]:not([hidden])'))?.querySelector('[data-drawer-note]');

    if (note) {
        note.hidden = !data.message;
        note.textContent = data.message || '';
    }

    if (!data.message) {
        const open = document.querySelector('[data-drawer]:not([hidden])');

        if (open) {
            await loadBagDrawer(open.dataset.drawer);
        }
    }
});

const chatAnchor = document.querySelector('[data-chat-anchor]');

if (chatAnchor) {
    const panel = chatAnchor.querySelector('[data-chat-start]');
    const toggle = chatAnchor.querySelector('[data-chat-open]');

    const fitPanel = () => {
        const space = Math.max(160, toggle.getBoundingClientRect().top - 16);
        panel.style.maxHeight = `${space}px`;
    };

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (open) {
            fitPanel();
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    panel.querySelector('[data-chat-close]')?.addEventListener('click', () => setOpen(false));

    document.addEventListener('click', (event) => {
        if (!chatAnchor.contains(event.target)) {
            setOpen(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
    window.addEventListener('resize', () => {
        if (!panel.hidden) {
            fitPanel();
        }
    });
    window.addEventListener('scroll', () => {
        if (!panel.hidden) {
            fitPanel();
        }
    }, { passive: true });

    if (!panel.hidden) {
        fitPanel();
    }
}

const chatForm = document.querySelector('[data-chat-form]');
const chatLog = document.querySelector('[data-chat-log]');

if (chatForm) {
    const field = chatForm.querySelector('[data-chat-body]');
    const files = chatForm.querySelector('[data-chat-files]');
    const preview = chatForm.querySelector('[data-chat-files-preview]');
    const emojiPanel = chatForm.querySelector('[data-emoji-panel]');
    let previewUrls = [];

    const insertAtCursor = (text) => {
        const start = field.selectionStart ?? field.value.length;
        const end = field.selectionEnd ?? field.value.length;
        field.value = field.value.slice(0, start) + text + field.value.slice(end);
        const next = start + text.length;
        field.setSelectionRange(next, next);
        field.focus();
    };

    const clearPreview = () => {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];
        preview?.replaceChildren();
        preview?.classList.add('hidden');
    };

    chatForm.querySelector('[data-emoji-toggle]')?.addEventListener('click', () => {
        emojiPanel.hidden = !emojiPanel.hidden;
    });
    chatForm.querySelectorAll('[data-emoji]').forEach((button) => {
        button.addEventListener('click', () => insertAtCursor(button.dataset.emoji));
    });
    chatForm.querySelector('[data-attach]')?.addEventListener('click', () => files?.click());
    files?.addEventListener('change', () => {
        clearPreview();
        [...files.files].forEach((file) => {
            if (file.type.startsWith('image/')) {
                const image = document.createElement('img');
                const url = URL.createObjectURL(file);
                previewUrls.push(url);
                image.src = url;
                image.alt = '';
                image.className = 'h-16 w-16 shrink-0 rounded-xl object-cover';
                preview?.append(image);

                return;
            }

            const chip = document.createElement('span');
            chip.className = 'shrink-0 rounded-xl bg-panel px-3 py-2 text-xs text-muted';
            chip.textContent = file.name;
            preview?.append(chip);
        });
        preview?.classList.toggle('hidden', !files.files.length);
    });

    chatForm.addEventListener('submit', async (event) => {
        if (!chatLog || typeof chatLog._obyaviSend !== 'function') {
            return;
        }

        event.preventDefault();
        await chatLog._obyaviSend();
    });

    chatForm._obyaviClear = () => {
        field.value = '';
        if (files) {
            files.value = '';
        }
        clearPreview();
        emojiPanel.hidden = true;
        field.focus();
    };
}

if (chatLog) {
    const paintBadge = (count) => {
        document.querySelectorAll('[data-unread-count]').forEach((badge) => {
            const total = Number(count) || 0;
            badge.hidden = total < 1;
            badge.textContent = total > 99 ? '99+' : String(total);
        });
    };

    const nearBottom = () => chatLog.scrollHeight - chatLog.scrollTop - chatLog.clientHeight < 140;

    const placeInLog = (node) => {
        const seen = chatLog.querySelector('[data-chat-seen]');

        if (seen) {
            seen.before(node);
        } else {
            chatLog.append(node);
        }
    };

    const appendMessage = (message, forceScroll = false) => {
        if (chatLog.querySelector(`[data-message="${message.id}"]`)) {
            return;
        }

        chatLog.querySelector(':scope > p:not([data-chat-day]):not([data-chat-seen])')?.remove();

        const stick = forceScroll || nearBottom();
        let addedDay = false;

        if (message.dayKey && !chatLog.querySelector(`[data-chat-day="${CSS.escape(String(message.dayKey))}"]`)) {
            const day = document.createElement('p');
            day.dataset.chatDay = String(message.dayKey);
            day.className = 'py-3 text-center text-xs text-muted';
            day.textContent = message.day || '';
            placeInLog(day);
            addedDay = true;
        }

        const mine = message.mine ? '1' : '0';
        const seen = chatLog.querySelector('[data-chat-seen]');
        const previous = seen ? seen.previousElementSibling : chatLog.lastElementChild;
        const grouped = !addedDay && previous?.dataset.message && previous.dataset.mine === mine;

        const row = document.createElement('div');
        row.dataset.message = String(message.id);
        row.dataset.mine = mine;
        row.className = `flex ${message.mine ? 'justify-end' : 'justify-start'} ${grouped ? 'mt-0.5' : (addedDay ? '' : 'mt-3')}`;

        const stack = document.createElement('div');
        stack.className = `flex max-w-[80%] flex-col ${message.mine ? 'items-end' : 'items-start'}`;

        const bubble = document.createElement('div');
        bubble.className = `rounded-[1.25rem] px-3.5 py-2 text-sm ${message.mine ? 'bg-paper text-ink' : 'bg-panel'}`;

        if (message.text) {
            const text = document.createElement('p');
            text.className = 'whitespace-pre-wrap';
            text.textContent = message.text;
            bubble.append(text);
        }

        (message.attachments || []).forEach((file) => {
            if (file.kind === 'video') {
                const video = document.createElement('video');
                video.controls = true;
                video.preload = 'metadata';
                video.className = 'mt-2 max-h-64 w-full rounded-lg';
                video.src = file.url;
                bubble.append(video);

                return;
            }

            const link = document.createElement('a');
            link.href = file.url;
            link.className = 'mt-2 block';
            const image = document.createElement('img');
            image.src = file.url;
            image.alt = file.name || '';
            image.className = 'max-h-64 rounded-lg object-cover';
            link.append(image);
            bubble.append(link);
        });

        stack.append(bubble);
        row.append(stack);
        placeInLog(row);
        chatLog.dataset.chatAfter = String(message.id);

        if (stick) {
            chatLog.scrollTop = chatLog.scrollHeight;
        }
    };

    const touchThread = (message) => {
        const row = document.querySelector(`[data-chat-thread="${chatLog.dataset.chatThread}"]`);

        if (!row || !message) {
            return;
        }

        const preview = row.querySelector('[data-chat-preview]');
        const attachment = message.attachments?.[0];
        const text = (message.text || '').trim();

        if (preview) {
            preview.textContent = text || (attachment?.kind === 'video' ? 'Видео' : (attachment ? 'Снимка' : ''));
        }

        const sent = row.querySelector('[data-chat-sent]');

        if (sent) {
            sent.textContent = message.ago || 'сега';
        }

        row.parentElement?.prepend(row);
    };

    const paintPresence = (label) => {
        const presence = document.querySelector('[data-chat-presence]');

        if (presence) {
            presence.textContent = label || '';
            presence.hidden = !label;
        }

        const head = document.querySelector('[data-chat-head]');

        if (head) {
            let dot = head.querySelector('[data-chat-online]');

            if (label === 'онлайн') {
                if (!dot) {
                    dot = document.createElement('span');
                    dot.dataset.chatOnline = '';
                    head.append(dot);
                }
            } else {
                dot?.remove();
            }
        }

        const row = document.querySelector(`[data-chat-thread="${chatLog.dataset.chatThread}"] [data-chat-list-presence]`);

        if (row) {
            row.textContent = label || '';
            row.hidden = !label;
        }
    };

    const paintSeen = (label) => {
        const seen = chatLog.querySelector('[data-chat-seen]');

        if (!seen) {
            return;
        }

        seen.textContent = label || '';
        seen.hidden = !label;
        chatLog.append(seen);

        if (label && nearBottom()) {
            chatLog.scrollTop = chatLog.scrollHeight;
        }
    };

    const lockChat = () => {
        if (document.querySelector('[data-chat-locked]')) {
            return;
        }

        chatForm?.remove();
        const locked = document.createElement('input');
        locked.disabled = true;
        locked.placeholder = 'Обявата вече е продадена.';
        locked.className = 'h-11 w-full rounded-full border border-line bg-panel px-4 text-sm';
        locked.dataset.chatLocked = '';
        (document.querySelector('[data-chat-compose]') || chatLog).append(locked);
    };

    const showError = (text) => {
        const error = chatForm?.querySelector('[data-chat-error]');

        if (!error) {
            return;
        }

        error.textContent = text || '';
        error.classList.toggle('hidden', !text);
    };

    const pull = async () => {
        if (document.hidden || !chatLog.dataset.chatUrl) {
            return;
        }

        const response = await fetch(`${chatLog.dataset.chatUrl}?after=${chatLog.dataset.chatAfter || 0}`, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        (data.messages || []).forEach((message) => {
            appendMessage(message);
            touchThread(message);
        });

        if ('presence' in data) {
            paintPresence(data.presence);
        }

        if ('seen' in data) {
            paintSeen(data.seen);
        }

        if (typeof data.unread !== 'undefined') {
            paintBadge(data.unread);
        }

        if (data.closed) {
            lockChat();
        }
    };

    chatLog._obyaviSend = async () => {
        const field = chatForm.querySelector('[data-chat-body]');
        const files = chatForm.querySelector('[data-chat-files]');
        const submit = chatForm.querySelector('[type="submit"]');
        const text = field.value.trim();

        if (!text && !(files?.files.length)) {
            return;
        }

        submit.disabled = true;
        showError('');

        try {
            const response = await fetch(chatForm.action, {
                method: 'POST',
                body: new FormData(chatForm),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 422) {
                const payload = await response.json().catch(() => ({}));
                const message = payload.errors?.body?.[0] || payload.errors?.attachments?.[0] || payload.message || '';

                if (String(message).includes('продадена')) {
                    lockChat();
                } else {
                    showError(message);
                }

                return;
            }

            if (!response.ok) {
                showError('Съобщението не беше изпратено.');

                return;
            }

            const data = await response.json();

            if (data.message) {
                appendMessage(data.message, true);
                touchThread(data.message);
            }

            chatForm._obyaviClear?.();
            showError('');

            if ('presence' in data) {
                paintPresence(data.presence);
            }

            if ('seen' in data) {
                paintSeen(data.seen);
            }

            if (data.closed) {
                lockChat();
            }
        } catch {
            showError('Съобщението не беше изпратено.');
        } finally {
            if (submit.isConnected) {
                submit.disabled = false;
            }
        }
    };

    chatLog.scrollTop = chatLog.scrollHeight;
    window.setInterval(() => {
        pull().catch(() => {});
    }, 4000);
}
