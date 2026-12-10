(function () {
    var openMenu = null;

    function selectedText(select) {
        var option = select.options[select.selectedIndex];
        if (!option || option.value === '') {
            var blank = select.querySelector('option[value=""]');
            return (blank && blank.textContent.trim()) || option && option.textContent.trim() || 'Select...';
        }
        return option.textContent.trim();
    }

    function placeMenu(menu, face) {
        var rect = face.getBoundingClientRect();
        var width = Math.max(0, Math.round(rect.width));
        var spaceBelow = window.innerHeight - rect.bottom;
        var openUp = spaceBelow < 160 && rect.top > spaceBelow;
        menu.style.left = Math.max(8, Math.round(rect.left)) + 'px';
        menu.style.width = width + 'px';
        menu.style.maxWidth = width + 'px';
        if (openUp) {
            menu.style.top = 'auto';
            menu.style.bottom = Math.round(window.innerHeight - rect.top + 4) + 'px';
        } else {
            menu.style.bottom = 'auto';
            menu.style.top = Math.round(rect.bottom + 4) + 'px';
        }
    }

    function closeMenu(wrap) {
        var menu = wrap.querySelector('.erp-select-menu');
        var face = wrap.querySelector('.erp-select-face');
        if (!menu || menu.hidden) return;
        menu.hidden = true;
        wrap.classList.remove('is-open');
        if (face) face.setAttribute('aria-expanded', 'false');
        if (openMenu === wrap) openMenu = null;
    }

    function closeAll(except) {
        document.querySelectorAll('.erp-select.is-open').forEach(function (wrap) {
            if (wrap !== except) closeMenu(wrap);
        });
    }

    function buildMenu(select, menu) {
        menu.textContent = '';
        Array.prototype.forEach.call(select.options, function (option, index) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'erp-select-option';
            item.setAttribute('role', 'option');
            item.dataset.index = String(index);
            item.textContent = option.textContent.trim() || '—';
            if (option.disabled) item.disabled = true;
            if (index === select.selectedIndex) {
                item.classList.add('is-active');
                item.setAttribute('aria-selected', 'true');
            } else {
                item.setAttribute('aria-selected', 'false');
            }
            item.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (select.selectedIndex !== index) {
                    select.selectedIndex = index;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                }
                closeMenu(select.closest('.erp-select'));
            });
            menu.appendChild(item);
        });
    }

    function refresh(select) {
        var wrap = select.closest('.erp-select');
        if (!wrap) return;
        var face = wrap.querySelector('.erp-select-face');
        var label = face && face.querySelector('span');
        if (label) label.textContent = selectedText(select);
        face.disabled = select.disabled;
        var menu = wrap.querySelector('.erp-select-menu');
        if (menu && !menu.hidden) buildMenu(select, menu);
    }

    function watchValue(select) {
        var valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        var indexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
        if (valueDesc && valueDesc.set) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get: function () { return valueDesc.get.call(this); },
                set: function (next) {
                    valueDesc.set.call(this, next);
                    refresh(this);
                }
            });
        }
        if (indexDesc && indexDesc.set) {
            Object.defineProperty(select, 'selectedIndex', {
                configurable: true,
                get: function () { return indexDesc.get.call(this); },
                set: function (next) {
                    indexDesc.set.call(this, next);
                    refresh(this);
                }
            });
        }
    }

    function enhance(select) {
        if (!select || select.dataset.erpSelect === '1') return;
        if (select.multiple || select.size > 1) return;
        if (!select.classList.contains('form-control-erp')) return;
        select.dataset.erpSelect = '1';
        select.tabIndex = -1;
        select.classList.add('erp-select-native');

        var wrap = document.createElement('div');
        wrap.className = 'erp-select';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);

        var face = document.createElement('button');
        face.type = 'button';
        face.className = 'erp-select-face';
        face.setAttribute('aria-haspopup', 'listbox');
        face.setAttribute('aria-expanded', 'false');
        if (select.id) face.id = select.id + '-face';
        var label = document.createElement('span');
        label.textContent = selectedText(select);
        var icon = document.createElement('i');
        icon.className = 'fa-solid fa-chevron-down';
        icon.setAttribute('aria-hidden', 'true');
        face.appendChild(label);
        face.appendChild(icon);

        var menu = document.createElement('div');
        menu.className = 'erp-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        wrap.appendChild(face);
        wrap.appendChild(menu);
        watchValue(select);

        var observer = new MutationObserver(function () { refresh(select); });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected'] });

        select.addEventListener('change', function () { refresh(select); });
        select.addEventListener('invalid', function () { face.classList.add('is-invalid'); });
        select.addEventListener('focus', function () { face.focus(); });

        function open() {
            if (face.disabled) return;
            closeAll(wrap);
            buildMenu(select, menu);
            menu.hidden = false;
            wrap.classList.add('is-open');
            face.setAttribute('aria-expanded', 'true');
            face.classList.remove('is-invalid');
            openMenu = wrap;
            placeMenu(menu, face);
            var active = menu.querySelector('.is-active') || menu.querySelector('.erp-select-option');
            if (active) active.focus();
        }

        face.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (menu.hidden) open();
            else closeMenu(wrap);
        });

        face.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });

        menu.addEventListener('keydown', function (event) {
            var items = Array.prototype.filter.call(menu.querySelectorAll('.erp-select-option'), function (item) {
                return !item.disabled;
            });
            var current = document.activeElement;
            var index = items.indexOf(current);
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(wrap);
                face.focus();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                var next = items[Math.min(items.length - 1, index + 1)] || items[0];
                if (next) next.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                var prev = items[Math.max(0, index - 1)] || items[0];
                if (prev) prev.focus();
            } else if (event.key === 'Tab') {
                closeMenu(wrap);
            }
        });

        refresh(select);
    }

    function enhanceAll(root) {
        (root || document).querySelectorAll('select.form-control-erp').forEach(enhance);
    }

    document.addEventListener('click', function () { closeAll(null); });
    window.addEventListener('resize', function () {
        if (!openMenu) return;
        var face = openMenu.querySelector('.erp-select-face');
        var menu = openMenu.querySelector('.erp-select-menu');
        if (face && menu && !menu.hidden) placeMenu(menu, face);
    });
    window.addEventListener('scroll', function (event) {
        if (!openMenu) return;
        if (event.target && openMenu.contains(event.target)) return;
        closeMenu(openMenu);
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        enhanceAll(document);
        var watcher = new MutationObserver(function (records) {
            records.forEach(function (record) {
                Array.prototype.forEach.call(record.addedNodes, function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches && node.matches('select.form-control-erp')) enhance(node);
                    if (node.querySelectorAll) enhanceAll(node);
                });
            });
        });
        watcher.observe(document.body, { childList: true, subtree: true });
    });
})();
