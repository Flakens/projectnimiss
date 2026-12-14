document.addEventListener('DOMContentLoaded', function () {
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
                    if (confirmed) form.submit();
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
                    if (confirmed) form.submit();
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

        var formatPeso = function (amount) {
            return '₱' + amount.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        };

        var updateQuantityTotal = function () {
            var maximum = parseInt(quantityDialogInput.max, 10) || 1;
            var quantity = parseInt(quantityDialogInput.value, 10);
            if (!quantity || quantity < 1) {
                document.getElementById('quantityDialogTotal').textContent = '₱0.00';
                return;
            }
            if (quantity > maximum) quantity = maximum;
            document.getElementById('quantityDialogTotal').textContent =
                formatPeso(quantityDialogPrice * quantity);
        };

        var normalizeQuantityInput = function () {
            var maximum = parseInt(quantityDialogInput.max, 10) || 1;
            var quantity = parseInt(quantityDialogInput.value, 10);
            if (!quantity || quantity < 1) quantity = 1;
            if (quantity > maximum) quantity = maximum;
            quantityDialogInput.value = quantity;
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
                quantityDialogInput.value = '1';
                quantityDialogPrice = productPrice;
                document.getElementById('quantityDialogProductName').textContent = productName;
                document.getElementById('quantityDialogUnitPrice').textContent =
                    formatPeso(productPrice) + ' each';
                document.getElementById('quantityDialogImage').src = productImage;
                document.getElementById('quantityDialogImage').alt = productName;
                document.getElementById('productQuantityTitle').textContent =
                    action === 'buy' ? 'Confirm your purchase' : 'Add to cart';
                document.getElementById('quantityDialogSubmit').textContent = action === 'buy'
                    ? 'Continue to checkout'
                    : 'Add to cart';
                document.getElementById('quantityDialogHelp').textContent =
                    maximumQuantity + ' available';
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
                var maximum = parseInt(quantityDialogInput.max, 10) || 1;
                var current = parseInt(quantityDialogInput.value, 10) || 1;
                quantityDialogInput.value = Math.max(1, Math.min(maximum,
                    current + parseInt(button.dataset.quantityStep, 10)));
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

    document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById(button.dataset.dialogOpen);
            if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
        });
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
                if (confirmed) form.submit();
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
                if (confirmed) form.submit();
            });
        });
        updateRoleAction();
    });

    document.querySelectorAll('input[name="payment_method"]').forEach(function (input) {
        input.addEventListener('change', function () {
            var preview = document.getElementById('paymentPreviewText');
            if (!preview) return;
            if (input.value === 'gcash') {
                preview.textContent = 'GCash is selected for your order record. Live GCash payment is not processed in this preview.';
            } else if (input.value === 'card') {
                preview.textContent = 'Card is selected for your order record. No card number is collected and no card payment is processed.';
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
                if (confirmed) checkoutForm.submit();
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
                if (confirmed) form.submit();
            });
        });
    });

    document.querySelectorAll('[data-upload-preview]').forEach(function (input) {
        var preview = document.getElementById(input.dataset.uploadPreview);
        if (!preview) return;

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) return;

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
            });
            reader.readAsDataURL(file);
        });
    });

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


