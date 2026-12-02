(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const themeForm = document.querySelector('[data-prime-theme-form]');
    if (themeForm) {
        const seasonalThemeActive = document.body.classList.contains('hp-seasonal-theme');
        const input = themeForm.querySelector('[data-prime-theme-input]');
        const value = themeForm.querySelector('[data-prime-theme-value]');
        const code = themeForm.querySelector('[data-prime-theme-code]');
        const preview = themeForm.querySelector('[data-prime-theme-preview]');
        const presets = [...themeForm.querySelectorAll('[data-prime-theme-preset]')];

        const normalizeHex = (hex) => /^#[0-9a-f]{6}$/i.test(String(hex || '')) ? String(hex).toLowerCase() : '#8edb32';
        const hexToRgb = (hex) => {
            const value = normalizeHex(hex).slice(1);
            return [0, 2, 4].map((index) => Number.parseInt(value.slice(index, index + 2), 16));
        };
        const mix = (rgb, target, weight) => `#${rgb.map((channel, index) => Math.max(0, Math.min(255, Math.round(channel + ((target[index] - channel) * weight)))).toString(16).padStart(2, '0')).join('')}`;
        const apply = (hex) => {
            const accent = normalizeHex(hex);
            const rgb = hexToRgb(accent);
            const hover = mix(rgb, [255, 255, 255], .16);
            const strong = mix(rgb, [0, 0, 0], .25);
            const luminance = ((rgb[0] * 299) + (rgb[1] * 587) + (rgb[2] * 114)) / 1000;
            const text = luminance > 150 ? '#071005' : '#ffffff';
            const editorStyle = themeForm.style;
            editorStyle.setProperty('--prime-editor-accent', accent);
            editorStyle.setProperty('--prime-editor-accent-rgb', rgb.join(','));
            editorStyle.setProperty('--prime-editor-accent-hover', hover);
            editorStyle.setProperty('--prime-editor-accent-strong', strong);
            editorStyle.setProperty('--prime-editor-accent-text', text);

            // A running season owns the website palette. Editing the stored
            // default color must only update this form and its preview; it may
            // not repaint the complete page back to the user's default theme.
            if (!seasonalThemeActive) {
                const style = document.body.style;
                style.setProperty('--prime-accent', accent);
                style.setProperty('--prime-accent-rgb', rgb.join(','));
                style.setProperty('--prime-accent-hover', hover);
                style.setProperty('--prime-accent-strong', strong);
                style.setProperty('--prime-accent-text', text);
                style.setProperty('--hp-green', accent);
                style.setProperty('--hp-green-2', hover);
                style.setProperty('--hps-green', accent);
                style.setProperty('--hps-green-bright', hover);
            }
            preview?.style.setProperty('--preview-accent', accent);
            if (input && input.value !== accent) input.value = accent;
            if (value) value.textContent = accent.toUpperCase();
            if (code) code.textContent = accent.toUpperCase();
            presets.forEach((button) => button.classList.toggle('is-active', normalizeHex(button.dataset.primeThemePreset) === accent));
        };

        presets.forEach((button) => button.addEventListener('click', () => apply(button.dataset.primeThemePreset)));
        input?.addEventListener('input', () => apply(input.value));
        apply(input?.value || document.body.dataset.primeAccent);
    }

    const builder = document.querySelector('[data-dashboard-builder]');
    if (builder) {
        const list = builder.querySelector('[data-dashboard-list]');
        const saveButton = builder.querySelector('[data-dashboard-save]');
        const resetButton = builder.querySelector('[data-dashboard-reset]');
        const startSelect = builder.querySelector('[data-dashboard-start]');
        const status = builder.querySelector('[data-dashboard-status]');
        const visibleCount = builder.querySelector('[data-dashboard-visible-count]');
        const startLabel = builder.querySelector('[data-dashboard-start-label]');
        const defaultLayout = JSON.parse(builder.dataset.defaultLayout || '[]');
        const defaultSizes = JSON.parse(builder.dataset.defaultSizes || '{}');
        const startLabels = {
            dashboard: 'Mein Dashboard',
            community: 'Community',
            news: 'News',
            events: 'Eventplan',
            hotel: 'Direkt ins Hotel',
        };
        let dragging = null;
        let dirty = false;

        const items = () => [...(list?.querySelectorAll('[data-widget]') || [])];

        const setStatus = (message, state = '') => {
            if (!status) return;
            status.textContent = message;
            status.classList.remove('is-dirty', 'is-success', 'is-error');
            if (state) status.classList.add(`is-${state}`);
        };

        const refresh = ({markDirty = false} = {}) => {
            const all = items();
            all.forEach((item, index) => {
                const checkbox = item.querySelector('[data-widget-visible]');
                const label = item.querySelector('[data-widget-visibility-label]');
                const indexLabel = item.querySelector('.hp-dashboard-widget-index');
                const hidden = checkbox ? !checkbox.checked : false;
                item.classList.toggle('is-hidden', hidden);
                if (label) label.textContent = hidden ? 'Ausgeblendet' : 'Sichtbar';
                if (indexLabel) indexLabel.textContent = String(index + 1).padStart(2, '0');
            });

            const visible = all.filter((item) => item.querySelector('[data-widget-visible]')?.checked).length;
            if (visibleCount) visibleCount.textContent = `${visible} von ${all.length}`;
            if (startLabel && startSelect) startLabel.textContent = startLabels[startSelect.value] || 'Mein Dashboard';

            if (markDirty) {
                dirty = true;
                setStatus('Ungespeicherte Änderungen. Speichere deine Auswahl, damit sie übernommen wird.', 'dirty');
            }
        };

        const bindDrag = (item) => {
            item.addEventListener('dragstart', () => {
                dragging = item;
                item.classList.add('is-dragging');
            });
            item.addEventListener('dragend', () => {
                item.classList.remove('is-dragging');
                dragging = null;
                refresh({markDirty: true});
            });
            item.addEventListener('dragover', (event) => {
                event.preventDefault();
                if (!dragging || dragging === item || !list) return;
                const box = item.getBoundingClientRect();
                list.insertBefore(dragging, event.clientY < box.top + box.height / 2 ? item : item.nextSibling);
            });

            item.querySelector('[data-dashboard-up]')?.addEventListener('click', () => {
                const previous = item.previousElementSibling;
                if (!previous || !list) return;
                list.insertBefore(item, previous);
                refresh({markDirty: true});
            });

            item.querySelector('[data-dashboard-down]')?.addEventListener('click', () => {
                const next = item.nextElementSibling;
                if (!next || !list) return;
                list.insertBefore(next, item);
                refresh({markDirty: true});
            });

            item.querySelector('[data-widget-visible]')?.addEventListener('change', () => refresh({markDirty: true}));
            item.querySelector('[data-widget-size]')?.addEventListener('change', () => refresh({markDirty: true}));
        };

        items().forEach(bindDrag);
        startSelect?.addEventListener('change', () => refresh({markDirty: true}));

        resetButton?.addEventListener('click', () => {
            if (!list) return;
            const map = new Map(items().map((item) => [item.dataset.widget, item]));
            defaultLayout.forEach((key) => {
                const item = map.get(key);
                if (!item) return;
                list.appendChild(item);
                const visible = item.querySelector('[data-widget-visible]');
                const size = item.querySelector('[data-widget-size]');
                if (visible) visible.checked = true;
                if (size) size.value = defaultSizes[key] || item.dataset.defaultSize || 'normal';
            });
            if (startSelect) startSelect.value = 'dashboard';
            refresh({markDirty: true});
        });

        saveButton?.addEventListener('click', async () => {
            const all = items();
            const payload = {
                layout: all.map((item) => item.dataset.widget),
                hidden: all.filter((item) => !item.querySelector('[data-widget-visible]')?.checked).map((item) => item.dataset.widget),
                sizes: Object.fromEntries(all.map((item) => [item.dataset.widget, item.querySelector('[data-widget-size]')?.value || 'normal'])),
                default_start_page: startSelect?.value || 'dashboard',
            };

            saveButton.disabled = true;
            saveButton.textContent = 'Wird gespeichert …';
            setStatus('Deine Auswahl wird gespeichert.');

            try {
                const response = await fetch(builder.dataset.saveUrl, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                    body: JSON.stringify(payload),
                });
                if (!response.ok) throw new Error('save failed');
                dirty = false;
                setStatus('Gespeichert. Mein Habbo verwendet die neue Auswahl beim nächsten Öffnen.', 'success');
            } catch (error) {
                setStatus('Speichern fehlgeschlagen. Bitte prüfe deine Verbindung und versuche es erneut.', 'error');
            } finally {
                saveButton.disabled = false;
                saveButton.textContent = 'Änderungen speichern';
            }
        });

        window.addEventListener('beforeunload', (event) => {
            if (!dirty) return;
            event.preventDefault();
            event.returnValue = '';
        });

        refresh();
    }

    const automationForm = document.querySelector('[data-automation-form]');
    if (automationForm) {
        const trigger = automationForm.querySelector('[data-automation-trigger]');
        const updateConditions = () => {
            automationForm.querySelectorAll('[data-condition]').forEach((field) => {
                field.hidden = field.dataset.condition !== trigger.value;
            });
        };
        trigger.addEventListener('change', updateConditions);
        updateConditions();
    }

    const privacyForm = document.querySelector('[data-privacy-form]');
    if (privacyForm) {
        const presetInputs = [...privacyForm.querySelectorAll('input[name="preset"]')];
        const visibility = privacyForm.querySelector('[data-profile-visibility]');
        const customPreset = privacyForm.querySelector('input[name="preset"][value="custom"]');
        let applyingPreset = false;

        const valuesByPreset = {
            public: {
                profile_visibility: 'public', show_online_status: true, show_last_seen: true, show_friends: true,
                show_rooms: true, show_photos: true, show_activities: true,
                show_rank: true, show_join_date: true, searchable: true, friend_requests: 'everyone',
            },
            friends: {
                profile_visibility: 'friends', show_online_status: true, show_last_seen: false, show_friends: true,
                show_rooms: true, show_photos: true, show_activities: false,
                show_rank: true, show_join_date: false, searchable: true, friend_requests: 'friends_of_friends',
            },
            private: {
                profile_visibility: 'private', show_online_status: false, show_last_seen: false, show_friends: false,
                show_rooms: false, show_photos: false, show_activities: false,
                show_rank: false, show_join_date: false, searchable: false, friend_requests: 'nobody',
            },
        };

        const applyPreset = (preset) => {
            const values = valuesByPreset[preset];
            if (!values) return;
            applyingPreset = true;
            Object.entries(values).forEach(([key, value]) => {
                const input = privacyForm.querySelector(`[name="${key}"]`);
                if (!input) return;
                if (input.type === 'checkbox') input.checked = Boolean(value);
                else input.value = String(value);
            });
            if (visibility) visibility.value = values.profile_visibility;
            applyingPreset = false;
        };

        presetInputs.forEach((radio) => {
            radio.addEventListener('change', () => {
                if (radio.checked && radio.value !== 'custom') applyPreset(radio.value);
            });
        });

        privacyForm.querySelectorAll('.hp-toggle-list input, .hp-identity-form select').forEach((input) => {
            input.addEventListener('change', () => {
                if (!applyingPreset && customPreset) customPreset.checked = true;
            });
        });
    }

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.closest('.hp-password-input')?.querySelector('input');
            if (!input) return;
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.textContent = visible ? '👁' : '🙈';
            button.setAttribute('aria-label', visible ? 'Passwort anzeigen' : 'Passwort verbergen');
        });
    });

    const password = document.querySelector('[data-new-password]');
    if (password) {
        const meter = document.querySelector('[data-password-strength]');
        const rules = document.querySelector('[data-password-rules]');
        const commonPattern = /(password|passwort|qwertz|qwerty|123456|hubbo|habbo)/i;

        const updateStrength = () => {
            const value = password.value;
            const checks = {
                length: value.length >= 8,
                mixed: /[a-zäöüß]/.test(value) && /[A-ZÄÖÜ]/.test(value),
                number: /\d/.test(value),
                common: value.length > 0 && !commonPattern.test(value),
            };
            const score = Object.values(checks).filter(Boolean).length;
            const labels = ['Sehr schwach', 'Schwach', 'Solide', 'Stark', 'Sehr stark'];

            rules?.querySelectorAll('[data-rule]').forEach((item) => {
                item.classList.toggle('is-valid', Boolean(checks[item.dataset.rule]));
            });
            if (meter) {
                meter.dataset.score = String(score);
                meter.querySelector('span').textContent = value ? labels[score] : 'Noch kein Passwort eingegeben';
            }
        };

        password.addEventListener('input', updateStrength);
        updateStrength();
    }

    document.querySelectorAll('input[type="range"]').forEach((range) => {
        const output = range.closest('label')?.querySelector('[data-range-output]');
        const sync = () => { if (output) output.textContent = `${range.value}%`; };
        range.addEventListener('input', sync);
        sync();
    });

    const profileForm = document.querySelector('[data-profile-customization-form]');
    if (profileForm) {
        const preview = profileForm.querySelector('[data-profile-preview]');
        const bio = profileForm.querySelector('[data-profile-bio]');
        const bioCount = profileForm.querySelector('[data-profile-bio-count]');
        const previewBio = profileForm.querySelector('[data-profile-preview-bio]');
        const accent = profileForm.querySelector('[data-profile-accent]');
        const bannerInputs = [...profileForm.querySelectorAll('input[name="banner_style"]')];
        const accentPresets = [...profileForm.querySelectorAll('[data-profile-accent-preset]')];
        const badgeInputs = [...profileForm.querySelectorAll('[data-profile-badge-picker] input[type="checkbox"]')];
        const badgeCount = profileForm.querySelector('[data-profile-badge-count]');
        const badgeStatus = profileForm.querySelector('[data-profile-badge-status]');

        const updateBio = () => {
            const value = bio?.value || '';
            if (bioCount) bioCount.textContent = String(value.length);
            if (previewBio) {
                previewBio.textContent = value.trim() || 'Noch keine persönliche Beschreibung hinterlegt.';
            }
        };

        const updateAccent = () => {
            const value = accent?.value || '#8edb32';
            preview?.style.setProperty('--profile-preview-accent', value);
            accentPresets.forEach((button) => {
                button.classList.toggle('is-active', button.dataset.profileAccentPreset?.toLowerCase() === value.toLowerCase());
            });
        };

        const updateBanner = () => {
            const selected = bannerInputs.find((input) => input.checked)?.value || 'genesis';
            if (preview) preview.dataset.banner = selected;
        };

        const updateBadges = (changedInput = null) => {
            let selected = badgeInputs.filter((input) => input.checked);

            if (selected.length > 8 && changedInput) {
                changedInput.checked = false;
                selected = badgeInputs.filter((input) => input.checked);
                if (badgeStatus) {
                    badgeStatus.textContent = 'Du kannst höchstens acht Badges auswählen.';
                    badgeStatus.classList.add('is-warning');
                }
            } else if (badgeStatus) {
                badgeStatus.textContent = selected.length
                    ? 'Die gewählten Badges werden in dieser Reihenfolge priorisiert.'
                    : 'Automatische Auswahl ist aktiv.';
                badgeStatus.classList.remove('is-warning');
            }

            if (badgeCount) badgeCount.textContent = String(selected.length);
        };

        bio?.addEventListener('input', updateBio);
        accent?.addEventListener('input', updateAccent);
        bannerInputs.forEach((input) => input.addEventListener('change', updateBanner));
        accentPresets.forEach((button) => {
            button.addEventListener('click', () => {
                if (!accent) return;
                accent.value = button.dataset.profileAccentPreset || '#8edb32';
                accent.dispatchEvent(new Event('input', {bubbles: true}));
            });
        });
        badgeInputs.forEach((input) => input.addEventListener('change', () => updateBadges(input)));

        updateBio();
        updateAccent();
        updateBanner();
        updateBadges();
    }

})();
