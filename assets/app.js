document.addEventListener('DOMContentLoaded', function () {
    // Once a styled dropdown replaces a native <select>, take the select out of
    // reach (no Tab stop, no clicks, hidden from screen readers) so the
    // browser's own list can never open, and point the field's <label> at the
    // styled button so clicking the label opens the styled menu instead.
    var retireNativeSelect = function (select, trigger, wrapper) {
        if (select.id) {
            var fieldLabel = document.querySelector('label[for="' + select.id + '"]');
            trigger.id = select.id + 'Trigger';
            if (fieldLabel) fieldLabel.htmlFor = trigger.id;
        }
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.addEventListener('mousedown', function (event) { event.preventDefault(); });
        // Form validation ("please select an item") focuses the select: send it to the button.
        select.addEventListener('focus', function () { trigger.focus(); });
        wrapper.classList.add('is-enhanced');
    };

    // Button loading state. Once a form is really on its way (not stopped by
    // a confirmation dialog or validation), its button shows a spinner and a
    // second click cannot send the same POST twice.
    var markFormSubmitting = function (form, submitter) {
        form.dataset.submitting = 'true';
        var button = submitter && submitter.classList && submitter.classList.contains('button')
            ? submitter
            : form.querySelector('button.button[type="submit"], button.button:not([type])');
        if (button) {
            button.classList.add('is-loading');
            button.setAttribute('aria-busy', 'true');
        }
    };
    // Used after a confirmation dialog: form.submit() skips submit events.
    var submitForm = function (form) {
        markFormSubmitting(form, form.lastSubmitter);
        form.submit();
    };
    document.addEventListener('submit', function (event) {
        event.target.lastSubmitter = event.submitter || null;
    }, true);
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented) return;
        if (form.dataset.submitting === 'true' && form.method.toLowerCase() === 'post') {
            event.preventDefault();
            return;
        }
        markFormSubmitting(form, event.submitter);
    });
    // Coming back with the browser's Back button restores the old page:
    // clear any spinners so its buttons work again.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-submitting]').forEach(function (form) {
            delete form.dataset.submitting;
        });
        document.querySelectorAll('.button.is-loading').forEach(function (button) {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-busy');
        });
    });

    var orderTabs = document.querySelector('.order-history-tabs');
    var orderPanel = document.querySelector('[data-order-history-panel]');

    if (orderTabs) {
        var tabs = Array.prototype.slice.call(orderTabs.querySelectorAll('.order-history-tab'));
        var indicator = orderTabs.querySelector('.order-history-tab-indicator');

        var positionIndicator = function (activeTab) {
            if (!indicator || !activeTab) return;
            indicator.style.width = activeTab.offsetWidth + 'px';
            indicator.style.transform = 'translateX(' + (activeTab.offsetLeft - tabs[0].offsetLeft) + 'px)';
        };

        var activeTab = orderTabs.querySelector('.order-history-tab.is-active');
        window.requestAnimationFrame(function () { positionIndicator(activeTab); });

        if (orderPanel) {
            var entryDirection = sessionStorage.getItem('orderHistoryEntryDirection');
            if (entryDirection) {
                orderPanel.classList.add(entryDirection === 'right'
                    ? 'is-entering-right'
                    : 'is-entering-left');
                sessionStorage.removeItem('orderHistoryEntryDirection');
            }
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('mouseenter', function () {
                if (!tab.classList.contains('is-active')) positionIndicator(tab);
            });
            tab.addEventListener('mouseleave', function () {
                positionIndicator(orderTabs.querySelector('.order-history-tab.is-active'));
            });
            tab.addEventListener('click', function (event) {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                if (tab.classList.contains('is-active')) return;

                var targetPanel = tab.getAttribute('href').indexOf('purchases') !== -1
                    ? 'purchases'
                    : 'sales';
                var direction = targetPanel === 'purchases' ? 'right' : 'left';

                tabs.forEach(function (item) {
                    item.classList.toggle('is-active', item === tab);
                    item.setAttribute('aria-selected', item === tab ? 'true' : 'false');
                });
                orderTabs.dataset.active = targetPanel;
                positionIndicator(tab);

                if (orderPanel) {
                    orderPanel.classList.add(direction === 'right'
                        ? 'is-leaving-right'
                        : 'is-leaving-left');
                }

                sessionStorage.setItem('orderHistoryEntryDirection', direction);
                window.setTimeout(function () {
                    window.location.assign(tab.href);
                }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 230);
            });
        });

        window.addEventListener('resize', function () {
            positionIndicator(orderTabs.querySelector('.order-history-tab.is-active'));
        });
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[href]');

        if (!link
            || event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || link.hasAttribute('download')
            || link.classList.contains('order-history-tab')
            || (link.target && link.target !== '_self')
            || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin
            || (destination.pathname === window.location.pathname
                && destination.search === window.location.search)) {
            return;
        }

        event.preventDefault();
        document.body.classList.add('page-leaving');
        window.setTimeout(function () {
            window.location.assign(destination.href);
        }, 220);
    });

    var navToggle = document.getElementById('appNavigationToggle');
    var navMenu = document.getElementById('appSidebar');

    if (navToggle && navMenu) {
        var closeNavigation = function (returnFocus) {
            if (navMenu.hidden || navMenu.classList.contains('is-closing')) return;
            navMenu.classList.remove('is-opening');
            navMenu.classList.add('is-closing');
            navToggle.setAttribute('aria-expanded', 'false');
            window.setTimeout(function () {
                navMenu.hidden = true;
                navMenu.classList.remove('is-closing');
                if (returnFocus) navToggle.focus();
            }, 140);
        };

        navToggle.addEventListener('click', function () {
            var opening = navMenu.hidden;
            if (opening) {
                navMenu.hidden = false;
                navMenu.classList.remove('is-closing');
                navMenu.classList.add('is-opening');
                navToggle.setAttribute('aria-expanded', 'true');
                window.setTimeout(function () {
                    navMenu.classList.remove('is-opening');
                }, 180);
            } else {
                closeNavigation(false);
            }
        });

        document.addEventListener('click', function (event) {
            if (!navMenu.hidden && !event.target.closest('.app-nav')) {
                closeNavigation(false);
            }
        });

        document.querySelectorAll('[data-confirm-cancel-order]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                requestActionConfirmation({
                    eyebrow: 'Buyer cancellation',
                    title: 'Cancel this order?',
                    message: 'This order will be cancelled and stock may be restored.',
                    icon: '×',
                    danger: true,
                    confirmLabel: 'Cancel order'
                }, function (confirmed) {
                    if (confirmed) submitForm(form);
                });
            });
        });

        document.querySelectorAll('.payment-status-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var select = form.querySelector('select[name="payment_status"]');
                requestActionConfirmation({
                    eyebrow: 'Payment',
                    title: 'Update payment status?',
                    message: 'Set this payment to ' + select.options[select.selectedIndex].text + '.',
                    icon: '₱',
                    confirmLabel: 'Update payment'
                }, function (confirmed) {
                    if (confirmed) submitForm(form);
                });
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !navMenu.hidden) {
                closeNavigation(true);
            }
        });
    }

    document.querySelectorAll('.notification-menu').forEach(function (menu) {
        var trigger = menu.querySelector('.notification-trigger');
        var dropdown = menu.querySelector('.notification-dropdown');
        if (!trigger || !dropdown) return;

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();
            var opening = dropdown.hidden;
            dropdown.hidden = !opening;
            trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!dropdown.hidden && !menu.contains(event.target)) {
                dropdown.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !dropdown.hidden) {
                dropdown.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.focus();
            }
        });
    });

    var quantityDialog = document.getElementById('productQuantityDialog');
    if (quantityDialog) {
        var quantityDialogInput = document.getElementById('quantityDialogInput');
        var quantityDialogPrice = 0;
        var quantityDialogUnit = 'piece';

        var formatPeso = function (amount) {
            return '₱' + amount.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        };

        var updateQuantityTotal = function () {
            var maximum = parseFloat(quantityDialogInput.max) || 1;
            var minimum = quantityDialogUnit === 'kg' ? 0.25 : 1;
            var quantity = parseFloat(quantityDialogInput.value);
            if (!quantity || quantity < minimum) {
                document.getElementById('quantityDialogTotal').textContent = '₱0.00';
                return;
            }
            if (quantity > maximum) quantity = maximum;
            document.getElementById('quantityDialogTotal').textContent =
                formatPeso(quantityDialogPrice * quantity);
        };

        var normalizeQuantityInput = function () {
            var maximum = parseFloat(quantityDialogInput.max) || 1;
            var minimum = quantityDialogUnit === 'kg' ? 0.25 : 1;
            var quantity = parseFloat(quantityDialogInput.value);
            if (!quantity || quantity < minimum) quantity = minimum;
            if (quantity > maximum) quantity = maximum;
            if (quantityDialogUnit === 'kg') {
                quantity = Math.round(quantity * 4) / 4;
                quantityDialogInput.value = quantity.toFixed(2);
            } else {
                quantityDialogInput.value = Math.floor(quantity);
            }
            updateQuantityTotal();
        };

        document.querySelectorAll('[data-quantity-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                var action = button.dataset.quantityAction;
                var maximumQuantity = button.dataset.maximumQuantity;
                var productName = button.dataset.productName;
                var productPrice = parseFloat(button.dataset.productPrice || '0');
                var cardImage = button.closest('.shop-card')
                    ? button.closest('.shop-card').querySelector('.shop-product-image')
                    : null;
                var detailImage = button.closest('.product-detail-content')
                    ? document.querySelector('.product-detail-image')
                    : null;
                var visibleImage = cardImage || detailImage;
                var productImage = visibleImage
                    ? visibleImage.getAttribute('src')
                    : button.dataset.productImage;

                document.getElementById('quantityDialogProductId').value = button.dataset.productId;
                document.getElementById('quantityDialogAction').value = action;
                quantityDialogInput.max = maximumQuantity;
                quantityDialogUnit = button.dataset.saleUnit === 'kg' ? 'kg' : 'piece';
                quantityDialogInput.step = quantityDialogUnit === 'kg' ? '0.25' : '1';
                quantityDialogInput.min = quantityDialogUnit === 'kg' ? '0.25' : '1';
                quantityDialogInput.value = quantityDialogUnit === 'kg' ? '0.25' : '1';
                quantityDialogPrice = productPrice;
                document.getElementById('quantityDialogProductName').textContent = productName;
                document.getElementById('quantityDialogUnitPrice').textContent =
                    formatPeso(productPrice) + (button.dataset.saleUnit === 'kg' ? ' / kg' : ' each');
                document.getElementById('quantityDialogImage').src = productImage;
                document.getElementById('quantityDialogImage').alt = productName;
                document.getElementById('productQuantityTitle').textContent =
                    action === 'buy' ? 'Confirm your purchase' : 'Add to cart';
                document.getElementById('quantityDialogSubmit').textContent = action === 'buy'
                    ? 'Continue to checkout'
                    : 'Add to cart';
                document.getElementById('quantityDialogHelp').textContent =
                    maximumQuantity + (button.dataset.saleUnit === 'kg' ? ' kg available' : ' available');
                updateQuantityTotal();
                quantityDialog.showModal();
                quantityDialog.classList.remove('is-closing');
                quantityDialog.classList.add('is-opening');
                window.setTimeout(function () {
                    quantityDialog.classList.remove('is-opening');
                }, 460);
                quantityDialogInput.focus();
                quantityDialogInput.select();
            });
        });

        quantityDialog.querySelectorAll('[data-quantity-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                var maximum = parseFloat(quantityDialogInput.max) || 1;
                var minimum = quantityDialogUnit === 'kg' ? 0.25 : 1;
                var current = parseFloat(quantityDialogInput.value) || minimum;
                var step = quantityDialogUnit === 'kg' ? 0.25 : 1;
                var next = Math.max(minimum, Math.min(maximum, current + (parseFloat(button.dataset.quantityStep) * step)));
                quantityDialogInput.value = quantityDialogUnit === 'kg' ? next.toFixed(2) : String(Math.floor(next));
                updateQuantityTotal();
            });
        });

        quantityDialogInput.addEventListener('input', updateQuantityTotal);
        quantityDialogInput.addEventListener('change', normalizeQuantityInput);
        quantityDialogInput.addEventListener('blur', normalizeQuantityInput);
        quantityDialogInput.addEventListener('click', function () {
            quantityDialogInput.select();
        });
    }

    var cartItemCheckboxes = Array.prototype.slice.call(
        document.querySelectorAll('.cart-item-select')
    );
    var cartCheckoutForm = document.getElementById('cartCheckoutForm');
    var selectAllCartItems = document.getElementById('selectAllCartItems');

    if (cartCheckoutForm && cartItemCheckboxes.length) {
        var updateSelectAllCartItems = function () {
            if (!selectAllCartItems) return;
            var checkedCount = cartItemCheckboxes.filter(function (checkbox) {
                return checkbox.checked;
            }).length;
            selectAllCartItems.checked = checkedCount === cartItemCheckboxes.length;
        };

        cartItemCheckboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', updateSelectAllCartItems);
        });

        if (selectAllCartItems) {
            selectAllCartItems.addEventListener('change', function () {
                cartItemCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = selectAllCartItems.checked;
                });
            });
        }

        cartCheckoutForm.addEventListener('submit', function (event) {
            cartCheckoutForm.querySelectorAll('input[name="selected_items[]"]').forEach(function (input) {
                input.remove();
            });

            var checkedItems = cartItemCheckboxes.filter(function (checkbox) {
                return checkbox.checked;
            });

            if (checkedItems.length === 0) {
                event.preventDefault();
                requestActionConfirmation({
                    eyebrow: 'Cart selection',
                    title: 'Select at least one product',
                    message: 'Choose a product to include in this checkout.',
                    icon: '!',
                    confirmLabel: 'Got it'
                }, function () {});
                return;
            }

            checkedItems.forEach(function (checkbox) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_items[]';
                input.value = checkbox.value;
                cartCheckoutForm.appendChild(input);
            });
        });
    }

    document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById(button.dataset.dialogOpen);
            if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
        });
    });

    document.querySelectorAll('select.category-select').forEach(function (select) {
        var wrapper = select.closest('.category-select-wrap');
        if (!wrapper) return;

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'category-custom-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var menu = document.createElement('div');
        menu.className = 'category-custom-menu';
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-label', 'Product categories');

        var chevron = document.createElement('span');
        chevron.className = 'category-custom-chevron';
        chevron.setAttribute('aria-hidden', 'true');

        var options = [];

        var updateTrigger = function () {
            var selectedOption = select.options[select.selectedIndex];
            var label = selectedOption ? selectedOption.textContent.trim() : 'Choose a category';
            var placeholder = !select.value || selectedOption.disabled;
            trigger.classList.toggle('is-placeholder', placeholder);
            var icon = document.createElement('span');
            icon.className = 'category-custom-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = placeholder ? '＋' : label.charAt(0);
            var labelElement = document.createElement('span');
            labelElement.className = 'category-custom-label';
            labelElement.textContent = placeholder ? 'Choose a category' : label;
            trigger.replaceChildren(icon, labelElement);
            menu.querySelectorAll('.category-custom-option').forEach(function (optionButton) {
                optionButton.classList.toggle('is-selected', optionButton.dataset.value === select.value);
                optionButton.setAttribute('aria-selected',
                    optionButton.dataset.value === select.value ? 'true' : 'false');
            });
        };

        var closeMenu = function (returnFocus) {
            menu.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus();
        };

        var openMenu = function () {
            document.querySelectorAll('.category-custom-menu.is-open').forEach(function (openMenu) {
                if (openMenu !== menu) openMenu.classList.remove('is-open');
            });
            document.querySelectorAll('.category-custom-trigger[aria-expanded="true"]').forEach(function (openTrigger) {
                if (openTrigger !== trigger) openTrigger.setAttribute('aria-expanded', 'false');
            });
            menu.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
        };

        Array.prototype.forEach.call(select.options, function (option) {
            if (option.disabled) return;
            var optionButton = document.createElement('button');
            optionButton.type = 'button';
            optionButton.className = 'category-custom-option';
            optionButton.dataset.value = option.value;
            optionButton.setAttribute('role', 'option');
            var icon = document.createElement('span');
            icon.className = 'category-custom-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = option.textContent.trim().charAt(0);
            var label = document.createElement('span');
            label.textContent = option.textContent.trim();
            var check = document.createElement('span');
            check.className = 'category-custom-check';
            check.setAttribute('aria-hidden', 'true');
            check.textContent = '✓';
            optionButton.append(icon, label, check);
            optionButton.addEventListener('click', function () {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                updateTrigger();
                closeMenu(true);
            });
            menu.appendChild(optionButton);
            options.push(optionButton);
        });

        trigger.addEventListener('click', function () {
            menu.classList.contains('is-open') ? closeMenu(false) : openMenu();
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openMenu();
                var active = options.find(function (option) {
                    return option.classList.contains('is-selected');
                }) || options[0];
                if (active) {
                    active.classList.add('is-highlighted');
                    active.focus();
                }
            }
        });
        menu.addEventListener('keydown', function (event) {
            var activeIndex = options.findIndex(function (option) {
                return option === document.activeElement;
            });
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                var direction = event.key === 'ArrowDown' ? 1 : -1;
                var nextIndex = activeIndex + direction;
                if (nextIndex < 0) nextIndex = options.length - 1;
                if (nextIndex >= options.length) nextIndex = 0;
                options.forEach(function (option) { option.classList.remove('is-highlighted'); });
                if (options[nextIndex]) {
                    options[nextIndex].classList.add('is-highlighted');
                    options[nextIndex].focus();
                }
            }
        });

        select.addEventListener('change', updateTrigger);
        wrapper.appendChild(trigger);
        wrapper.appendChild(chevron);
        wrapper.appendChild(menu);
        updateTrigger();
        retireNativeSelect(select, trigger, wrapper);
    });

    document.addEventListener('click', function (event) {
        document.querySelectorAll('.category-custom-menu.is-open').forEach(function (menu) {
            if (!menu.parentElement.contains(event.target)) {
                menu.classList.remove('is-open');
                var trigger = menu.parentElement.querySelector('.category-custom-trigger');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.category-custom-menu.is-open').forEach(function (menu) {
                menu.classList.remove('is-open');
                var trigger = menu.parentElement.querySelector('.category-custom-trigger');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.focus();
                }
            });
        }
    });

    document.querySelectorAll('select.payment-status-select').forEach(function (select) {
        var wrapper = select.closest('.payment-status-select-wrap');
        if (!wrapper) return;

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'payment-status-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var menu = document.createElement('div');
        menu.className = 'payment-status-menu';
        menu.setAttribute('role', 'listbox');
        // The role picker sits inside a scrolling table, so its menu floats
        // above the page (position: fixed) instead of being clipped by the table.
        var floating = wrapper.classList.contains('role-select-wrap');
        var selectName = select.getAttribute('aria-label');
        menu.setAttribute('aria-label', selectName || 'Payment status');

        var chevron = document.createElement('span');
        chevron.className = 'payment-status-chevron';
        chevron.setAttribute('aria-hidden', 'true');
        var options = [];

        var updateTrigger = function () {
            var selectedOption = select.options[select.selectedIndex];
            var label = selectedOption ? selectedOption.textContent.trim() : 'Pending';
            var status = select.value || 'pending';
            trigger.dataset.status = status;

            var dot = document.createElement('span');
            dot.className = 'payment-status-dot';
            dot.setAttribute('aria-hidden', 'true');
            var labelElement = document.createElement('span');
            labelElement.textContent = label;
            trigger.replaceChildren(dot, labelElement);
            if (selectName) trigger.setAttribute('aria-label', selectName + ': ' + label);

            menu.querySelectorAll('.payment-status-option').forEach(function (optionButton) {
                var selected = optionButton.dataset.value === select.value;
                optionButton.classList.toggle('is-selected', selected);
                optionButton.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
        };

        var closeMenu = function (returnFocus) {
            menu.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus();
        };

        var openMenu = function () {
            document.querySelectorAll('.payment-status-menu.is-open').forEach(function (openMenu) {
                if (openMenu !== menu) openMenu.classList.remove('is-open');
            });
            document.querySelectorAll('.payment-status-trigger[aria-expanded="true"]').forEach(function (openTrigger) {
                if (openTrigger !== trigger) openTrigger.setAttribute('aria-expanded', 'false');
            });
            if (floating) placeFloatingMenu();
            menu.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
        };

        // Open below the button, or above it when there is no room below.
        function placeFloatingMenu() {
            var box = trigger.getBoundingClientRect();
            var menuHeight = menu.offsetHeight;
            var below = window.innerHeight - box.bottom;
            var top = below < menuHeight + 12 && box.top > menuHeight + 12
                ? box.top - menuHeight - 7
                : box.bottom + 7;
            var left = Math.min(box.left, window.innerWidth - menu.offsetWidth - 8);
            menu.style.top = top + 'px';
            menu.style.left = Math.max(8, left) + 'px';
        }

        if (floating) {
            // Keep the floating menu attached to its button while the page or table scrolls.
            var followTrigger = function () {
                if (menu.classList.contains('is-open')) placeFloatingMenu();
            };
            window.addEventListener('scroll', followTrigger, true);
            window.addEventListener('resize', followTrigger);
        }

        Array.prototype.forEach.call(select.options, function (option) {
            var optionButton = document.createElement('button');
            optionButton.type = 'button';
            optionButton.className = 'payment-status-option';
            optionButton.dataset.value = option.value;
            optionButton.dataset.status = option.value;
            optionButton.setAttribute('role', 'option');

            var dot = document.createElement('span');
            dot.className = 'payment-status-dot';
            dot.setAttribute('aria-hidden', 'true');
            var label = document.createElement('span');
            label.textContent = option.textContent.trim();
            var check = document.createElement('span');
            check.className = 'payment-status-check';
            check.setAttribute('aria-hidden', 'true');
            check.textContent = '✓';
            optionButton.append(dot, label, check);

            optionButton.addEventListener('click', function () {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                updateTrigger();
                closeMenu(true);
            });
            menu.appendChild(optionButton);
            options.push(optionButton);
        });

        trigger.addEventListener('click', function () {
            menu.classList.contains('is-open') ? closeMenu(false) : openMenu();
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openMenu();
                var active = options.find(function (option) {
                    return option.classList.contains('is-selected');
                }) || options[0];
                if (active) {
                    active.classList.add('is-highlighted');
                    active.focus();
                }
            }
        });
        menu.addEventListener('keydown', function (event) {
            var activeIndex = options.findIndex(function (option) {
                return option === document.activeElement;
            });
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                var direction = event.key === 'ArrowDown' ? 1 : -1;
                var nextIndex = activeIndex + direction;
                if (nextIndex < 0) nextIndex = options.length - 1;
                if (nextIndex >= options.length) nextIndex = 0;
                options.forEach(function (option) { option.classList.remove('is-highlighted'); });
                if (options[nextIndex]) {
                    options[nextIndex].classList.add('is-highlighted');
                    options[nextIndex].focus();
                } else if (options[0]) {
                    options[0].focus();
                }
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (document.activeElement && document.activeElement.classList.contains('payment-status-option')) {
                    document.activeElement.click();
                }
            }
        });

        select.addEventListener('change', updateTrigger);
        wrapper.appendChild(trigger);
        wrapper.appendChild(chevron);
        wrapper.appendChild(menu);
        updateTrigger();
        retireNativeSelect(select, trigger, wrapper);
    });

    document.addEventListener('click', function (event) {
        document.querySelectorAll('.payment-status-menu.is-open').forEach(function (menu) {
            if (!menu.parentElement.contains(event.target)) {
                menu.classList.remove('is-open');
                var trigger = menu.parentElement.querySelector('.payment-status-trigger');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.payment-status-menu.is-open').forEach(function (menu) {
                menu.classList.remove('is-open');
                var trigger = menu.parentElement.querySelector('.payment-status-trigger');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.focus();
                }
            });
        }
    });

    var configureStockUnit = function (categorySelect, quantityInput, label, help, priceLabel) {
        if (!categorySelect || !quantityInput) return;
        var update = function () {
            var category = categorySelect.value.toLowerCase();
            var isWeightBased = ['meat', 'seafood', 'vegetables', 'fruits'].includes(category);
            quantityInput.step = isWeightBased ? '0.25' : '1';
            quantityInput.min = isWeightBased ? '0.25' : '0';
            if (isWeightBased && parseFloat(quantityInput.value) < 0.25) {
                quantityInput.value = '0.25';
            }
            if (label) label.textContent = isWeightBased ? 'Stock in kilograms' : 'Stock quantity';
            if (help) help.textContent = isWeightBased
                ? 'Set stock by kilogram, in 0.25 kg increments.'
                : 'Use whole pieces for piece-based products.';
            if (priceLabel) priceLabel.textContent = isWeightBased ? 'Price per kilogram (₱)' : 'Price (₱)';
        };
        categorySelect.addEventListener('change', update);
        update();
    };

    configureStockUnit(
        document.getElementById('addProductCategory'),
        document.getElementById('addProductQuantity'),
        document.getElementById('addProductQuantityLabel'),
        document.getElementById('addProductQuantityHelp'),
        document.getElementById('addProductPriceLabel')
    );

    document.querySelectorAll('[id^="editProductCategory-"]').forEach(function (categorySelect) {
        var id = categorySelect.id.replace('editProductCategory-', '');
        var quantityInput = document.getElementById('editProductQuantity-' + id);
        configureStockUnit(
            categorySelect,
            quantityInput,
            quantityInput ? quantityInput.closest('.form-group').querySelector('label') : null,
            null,
            document.querySelector('label[for="editProductPrice-' + id + '"]')
        );
    });

    document.querySelectorAll('[data-image-preview]').forEach(function (select) {
        var preview = document.getElementById(select.dataset.imagePreview);
        if (!preview) return;

        var updatePreview = function () {
            if (select.value === '') {
                preview.hidden = true;
                preview.removeAttribute('src');
                return;
            }

            preview.src = select.value;
            preview.hidden = false;
        };

        select.addEventListener('change', updatePreview);
    });

    var actionConfirmDialog = document.getElementById('actionConfirmDialog');
    var requestActionConfirmation = function (options, callback) {
        if (!actionConfirmDialog || typeof actionConfirmDialog.showModal !== 'function') {
            callback(false);
            return;
        }

        var title = document.getElementById('actionConfirmTitle');
        var eyebrow = document.getElementById('actionConfirmEyebrow');
        var message = document.getElementById('actionConfirmMessage');
        var icon = document.getElementById('actionConfirmIcon');
        var submit = actionConfirmDialog.querySelector('[data-confirm-submit]');
        var cancel = actionConfirmDialog.querySelector('[data-confirm-cancel]');

        title.textContent = options.title || 'Confirm action';
        eyebrow.textContent = options.eyebrow || 'Please confirm';
        message.textContent = options.message || 'Are you sure?';
        icon.textContent = options.icon || '!';
        icon.classList.toggle('is-danger', options.danger === true);
        submit.textContent = options.confirmLabel || 'Confirm';
        submit.className = options.danger
            ? 'button button-danger'
            : 'button button-success';

        var finish = function (confirmed) {
            submit.removeEventListener('click', confirmHandler);
            cancel.removeEventListener('click', cancelHandler);
            actionConfirmDialog.close();
            callback(confirmed);
        };
        var confirmHandler = function () { finish(true); };
        var cancelHandler = function () { finish(false); };

        submit.addEventListener('click', confirmHandler);
        cancel.addEventListener('click', cancelHandler);
        actionConfirmDialog.showModal();
        cancel.focus();
    };

    if (new URLSearchParams(window.location.search).get('profile_required') === '1') {
        requestActionConfirmation({
            eyebrow: 'Checkout details',
            title: 'Fill up this form first',
            message: 'Complete your name, phone number, email, and delivery address before checking out.',
            icon: '!',
            confirmLabel: 'Complete profile'
        }, function (confirmed) {
            if (confirmed) window.location.assign('profile.php?return_to=cart.php');
        });
    }

    document.querySelectorAll('[data-order-status-picker]').forEach(function (picker) {
        var trigger = picker.querySelector('.order-status-trigger');
        var menu = picker.querySelector('.order-status-menu');
        var hiddenInput = picker.querySelector('input[name="order_status"]');
        var label = picker.querySelector('[data-status-label]');
        var form = picker.closest('form');
        if (!trigger || !menu || !hiddenInput || !label || !form) return;

        var closeMenu = function (returnFocus) {
            if (menu.hidden || menu.classList.contains('is-closing')) return;
            menu.classList.remove('is-opening');
            menu.classList.add('is-closing');
            trigger.setAttribute('aria-expanded', 'false');
            picker.classList.remove('is-open');

            window.setTimeout(function () {
                menu.hidden = true;
                menu.classList.remove('is-closing');
                if (returnFocus) trigger.focus();
            }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 130);
        };

        var openMenu = function () {
            menu.hidden = false;
            menu.classList.remove('is-closing');
            menu.classList.add('is-opening');
            trigger.setAttribute('aria-expanded', 'true');
            picker.classList.add('is-open');
            var selected = menu.querySelector('[aria-selected="true"]');
            if (selected) selected.focus();
        };

        trigger.addEventListener('click', function () {
            if (trigger.getAttribute('aria-expanded') === 'true') {
                closeMenu(false);
            } else {
                openMenu();
            }
        });

        picker.querySelectorAll('.order-status-option:not(:disabled)').forEach(function (option) {
            option.addEventListener('click', function () {
                var statusValue = option.dataset.statusValue;
                var statusLabel = option.dataset.statusLabel;
                hiddenInput.value = statusValue;
                label.textContent = statusLabel;
                picker.querySelectorAll('.order-status-option').forEach(function (item) {
                    item.classList.toggle('is-selected', item === option);
                    item.setAttribute('aria-selected', item === option ? 'true' : 'false');
                });
                trigger.querySelector('.order-status-trigger-dot').className =
                    'order-status-trigger-dot order-status-' + statusValue.replace(/_/g, '-');
                closeMenu(true);
            });
        });

        form.addEventListener('submit', function (event) {
            if (!hiddenInput.value) return;
            event.preventDefault();
            requestActionConfirmation({
                eyebrow: 'Order status',
                title: 'Update order status?',
                message: 'Change this order to ' + label.textContent + '.',
                icon: 'Status',
                confirmLabel: 'Update status'
            }, function (confirmed) {
                if (confirmed) submitForm(form);
            });
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-order-status-picker].is-open').forEach(function (picker) {
            var menu = picker.querySelector('.order-status-menu');
            var trigger = picker.querySelector('.order-status-trigger');
            if (!menu || !trigger) return;
            menu.classList.remove('is-opening');
            menu.classList.add('is-closing');
            trigger.setAttribute('aria-expanded', 'false');
            picker.classList.remove('is-open');
            window.setTimeout(function () {
                menu.hidden = true;
                menu.classList.remove('is-closing');
                trigger.focus();
            }, 130);
        });
    });

    document.addEventListener('click', function (event) {
        document.querySelectorAll('[data-order-status-picker].is-open').forEach(function (picker) {
            if (!picker.contains(event.target)) {
                var menu = picker.querySelector('.order-status-menu');
                var trigger = picker.querySelector('.order-status-trigger');
                if (!menu || !trigger) return;
                menu.classList.remove('is-opening');
                menu.classList.add('is-closing');
                trigger.setAttribute('aria-expanded', 'false');
                picker.classList.remove('is-open');
                window.setTimeout(function () {
                    menu.hidden = true;
                    menu.classList.remove('is-closing');
                }, 130);
            }
        });
    });

    document.querySelectorAll('.admin-role-form').forEach(function (form) {
        var select = form.querySelector('select[name="role"]');
        var submit = form.querySelector('[data-role-submit]');
        if (!select || !submit) return;

        var updateRoleAction = function () {
            var changed = select.value !== select.dataset.roleOriginal;
            form.classList.toggle('is-dirty', changed);
            submit.disabled = !changed;
        };

        select.addEventListener('change', updateRoleAction);
        form.addEventListener('submit', function (event) {
            if (select.value === select.dataset.roleOriginal) return;
            event.preventDefault();
            requestActionConfirmation({
                eyebrow: 'Account role',
                title: 'Change account role?',
                message: 'Set this account to ' + select.options[select.selectedIndex].text + '.',
                icon: 'Role',
                confirmLabel: 'Change role'
            }, function (confirmed) {
                if (confirmed) submitForm(form);
            });
        });
        updateRoleAction();
    });

    document.querySelectorAll('input[name="payment_method"]').forEach(function (input) {
        input.addEventListener('change', function () {
            var preview = document.getElementById('paymentPreviewText');
            if (!preview) return;
            if (input.value === 'gcash') {
                preview.textContent = 'GCash is a payment selection preview only. No live GCash payment is processed.';
            } else if (input.value === 'card') {
                preview.textContent = 'Card is a payment selection preview only. No card number is collected and no live payment is processed.';
            } else {
                preview.textContent = 'Cash on delivery is available. Pay with cash when your order arrives.';
            }
        });
    });

    var checkoutForm = document.querySelector('form[action="cart.php?checkout=1"]');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var method = checkoutForm.querySelector('input[name="payment_method"]:checked');
            var label = method && method.value === 'gcash'
                ? 'GCash'
                : (method && method.value === 'card' ? 'Card (preview)' : 'Cash on delivery');
            requestActionConfirmation({
                eyebrow: 'Final step',
                title: 'Place this order?',
                message: 'Confirm your order and use ' + label + ' for payment.',
                icon: '✓',
                confirmLabel: 'Place order'
            }, function (confirmed) {
                if (confirmed) submitForm(checkoutForm);
            });
        });
    }

    document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            requestActionConfirmation({
                eyebrow: 'Permanent action',
                title: 'Delete this account?',
                message: 'This account and related records may be permanently removed. This action cannot be undone.',
                icon: '×',
                danger: true,
                confirmLabel: 'Delete account'
            }, function (confirmed) {
                if (confirmed) submitForm(form);
            });
        });
    });

    document.querySelectorAll('[data-upload-preview]').forEach(function (input) {
        var preview = document.getElementById(input.dataset.uploadPreview);
        if (!preview) return;
        var empty = document.getElementById('addProductUploadEmpty');
        var replace = document.getElementById('addProductUploadReplace');

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) {
                preview.hidden = true;
                preview.removeAttribute('src');
                if (empty) empty.hidden = false;
                if (replace) replace.hidden = true;
                return;
            }

            var sampleInputs = input.form
                ? input.form.querySelectorAll('input[name="sample_image"]')
                : [];
            sampleInputs.forEach(function (sampleInput) {
                sampleInput.checked = false;
            });

            var reader = new FileReader();
            reader.addEventListener('load', function () {
                preview.src = reader.result;
                preview.hidden = false;
                if (empty) empty.hidden = true;
                if (replace) replace.hidden = false;
            });
            reader.readAsDataURL(file);
        });
    });

    var addProductModal = document.getElementById('addProductModal');
    if (addProductModal) {
        var addPreview = document.getElementById('addProductUploadPreview');
        var addEmpty = document.getElementById('addProductUploadEmpty');
        var addReplace = document.getElementById('addProductUploadReplace');
        addProductModal.querySelectorAll('input[name="sample_image"]').forEach(function (sampleInput) {
            sampleInput.addEventListener('change', function () {
                if (!sampleInput.checked || !addPreview) return;
                // Show the thumbnail's own address: it carries the ?v= version,
                // so the preview can never be an old cached copy of the image.
                var thumbnail = sampleInput.parentElement.querySelector('img');
                addPreview.src = thumbnail ? thumbnail.src : sampleInput.value;
                addPreview.hidden = false;
                if (addEmpty) addEmpty.hidden = true;
                if (addReplace) addReplace.hidden = false;
            });
        });
    }

    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.querySelectorAll('[data-dialog-close]').forEach(function (button) {
            button.addEventListener('click', function () { dialog.close(); });
        });
        if (dialog.classList.contains('quantity-dialog')) {
            var closeQuantityDialog = function () {
                if (dialog.classList.contains('is-closing')) return;
                dialog.classList.add('is-closing');
                window.setTimeout(function () {
                    dialog.classList.remove('is-closing');
                    dialog.close();
                }, 180);
            };

            dialog.querySelectorAll('button[formmethod="dialog"]').forEach(function (button) {
                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    closeQuantityDialog();
                });
            });
        }
        dialog.addEventListener('click', function (event) {
            var rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom) {
                if (dialog.classList.contains('quantity-dialog')) {
                    dialog.classList.add('is-closing');
                    window.setTimeout(function () {
                        dialog.classList.remove('is-closing');
                        dialog.close();
                    }, 180);
                } else {
                    dialog.close();
                }
            }
        });
    });

    var productNotice = document.getElementById('productNotice');
    if (productNotice) {
        window.setTimeout(function () {
            productNotice.classList.add('is-hidden');
        }, 4500);
    }

    document.querySelectorAll('[data-notice-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            button.closest('.notice').classList.add('is-hidden');
        });
    });
});


