(function () {
    'use strict';

    var toastTimer = null;

    function showToast(message) {
        var toast = document.getElementById('dbitToast');
        if (!toast) {
            return;
        }
        toast.textContent = message;
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.hidden = true;
        }, 2800);
    }

    function closeAllDropdowns(except) {
        document.querySelectorAll('.dbit-nav-item.is-open').forEach(function (item) {
            if (item !== except) {
                item.classList.remove('is-open');
                var btn = item.querySelector('.dbit-nav-toggle');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    }

    function initPrimaryNav() {
        document.querySelectorAll('.dbit-nav-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                var item = toggle.closest('.dbit-nav-item');
                if (!item) {
                    return;
                }
                var willOpen = !item.classList.contains('is-open');
                closeAllDropdowns(item);
                item.classList.toggle('is-open', willOpen);
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.dbit-nav-item.has-dropdown')) {
                closeAllDropdowns(null);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAllDropdowns(null);
                closeMobileMenu();
            }
        });

        var list = document.querySelector('.dbit-nav-list');
        if (list) {
            list.addEventListener('focusout', function () {
                window.setTimeout(function () {
                    if (!list.contains(document.activeElement)) {
                        closeAllDropdowns(null);
                    }
                }, 10);
            });
        }
    }

    function openMobileMenu() {
        var nav = document.getElementById('dbit-mobile-nav');
        var backdrop = document.querySelector('.dbit-mobile-backdrop');
        var toggle = document.querySelector('[data-dbit-menu-toggle]');
        if (!nav || !backdrop) {
            return;
        }
        backdrop.hidden = false;
        nav.classList.add('is-open');
        nav.setAttribute('aria-hidden', 'false');
        document.body.classList.add('dbit-menu-open');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'true');
        }
        var closeBtn = nav.querySelector('.dbit-mobile-close');
        if (closeBtn) {
            closeBtn.focus();
        }
    }

    function closeMobileMenu() {
        var nav = document.getElementById('dbit-mobile-nav');
        var backdrop = document.querySelector('.dbit-mobile-backdrop');
        var toggle = document.querySelector('[data-dbit-menu-toggle]');
        if (!nav || !backdrop) {
            return;
        }
        nav.classList.remove('is-open');
        nav.setAttribute('aria-hidden', 'true');
        backdrop.hidden = true;
        document.body.classList.remove('dbit-menu-open');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
        }
    }

    function initMobileMenu() {
        var toggle = document.querySelector('[data-dbit-menu-toggle]');
        if (toggle) {
            toggle.addEventListener('click', function (event) {
                event.preventDefault();
                openMobileMenu();
            });
        }
        document.querySelectorAll('[data-dbit-menu-close]').forEach(function (el) {
            el.addEventListener('click', function (event) {
                event.preventDefault();
                closeMobileMenu();
            });
        });
        document.querySelectorAll('#dbit-mobile-nav a').forEach(function (link) {
            link.addEventListener('click', function () {
                closeMobileMenu();
            });
        });
    }

    function fallbackCopy(text) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', 'readonly');
        area.style.position = 'fixed';
        area.style.top = '-1000px';
        document.body.appendChild(area);
        area.select();
        var copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (err) {
            copied = false;
        }
        document.body.removeChild(area);
        return copied;
    }

    function initCopyButtons() {
        document.querySelectorAll('[data-dbit-copy]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                var text = button.getAttribute('data-dbit-copy') || '';
                if (!text) {
                    return;
                }
                var done = function () {
                    showToast(button.getAttribute('data-dbit-copy-message') || 'Invite link copied to clipboard.');
                    var label = button.querySelector('span');
                    var original = label ? label.textContent : '';
                    if (button.classList.contains('dbit-share-btn')) {
                        button.classList.add('is-copied');
                        window.setTimeout(function () {
                            button.classList.remove('is-copied');
                        }, 1800);
                    } else if (label) {
                        label.textContent = 'Copied!';
                        window.setTimeout(function () {
                            label.textContent = original;
                        }, 1800);
                    } else {
                        var originalHtml = button.innerHTML;
                        button.innerHTML = '<i class="fa fa-check" aria-hidden="true"></i> Copied!';
                        window.setTimeout(function () {
                            button.innerHTML = originalHtml;
                        }, 1800);
                    }
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done).catch(function () {
                        if (fallbackCopy(text)) {
                            done();
                        } else {
                            showToast('Could not copy automatically. Please copy the link manually.');
                        }
                    });
                } else if (fallbackCopy(text)) {
                    done();
                } else {
                    showToast('Could not copy automatically. Please copy the link manually.');
                }
            });
        });
    }

    function initQuickActionModal() {
        var modalEl = document.getElementById('dbitQuickModal');
        if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
            return;
        }
        var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        var form = document.getElementById('dbitQuickForm');

        document.querySelectorAll('[data-dbit-quick-action]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                var setText = function (id, text) {
                    var el = document.getElementById(id);
                    if (el) {
                        el.textContent = text || '';
                    }
                };
                var setPlaceholder = function (id, text) {
                    var el = document.getElementById(id);
                    if (el) {
                        el.setAttribute('placeholder', text || '');
                    }
                };
                if (form) {
                    form.reset();
                }
                var type = trigger.getAttribute('data-type') || 'business';
                var typeInput = document.getElementById('dbitQuickType');
                if (typeInput) {
                    typeInput.value = type;
                }
                setText('dbitQuickModalLabel', trigger.getAttribute('data-heading') || 'Share with the community');
                setText('dbitQuickTitleLabel', trigger.getAttribute('data-title-label') || 'Title');
                setText('dbitQuickOrgLabel', trigger.getAttribute('data-org-label') || 'Organisation');
                setText('dbitQuickLocationLabel', trigger.getAttribute('data-location-label') || 'Location');
                setText('dbitQuickSubmit', trigger.getAttribute('data-submit') || 'Post to Portal');
                setPlaceholder('dbitQuickOrg', trigger.getAttribute('data-org-placeholder') || '');
                setPlaceholder('dbitQuickDescription', trigger.getAttribute('data-desc-placeholder') || '');
                modal.show();
                window.setTimeout(function () {
                    var title = document.getElementById('dbitQuickTitle');
                    if (title) {
                        title.focus();
                    }
                }, 250);
            });
        });
    }

    function getComposerBody() {
        return document.getElementById('contentFormBody');
    }

    function expandComposerForm(body) {
        body = body || getComposerBody();
        if (!body) {
            return null;
        }
        var options = body.querySelector('.contentForm_options');
        body.classList.add('contentForm-expanded');
        if (options) {
            options.classList.remove('d-none');
            options.style.display = 'block';
        }
        return body.querySelector('.ProseMirror');
    }

    function composerHasContent(body) {
        body = body || getComposerBody();
        if (!body) {
            return false;
        }
        var editor = body.querySelector('.ProseMirror');
        if (editor) {
            var clone = editor.cloneNode(true);
            clone.querySelectorAll('.placeholder, .atwho-placeholder').forEach(function (node) {
                node.remove();
            });
            if ((clone.textContent || '').replace(/\u200b/g, '').trim() !== '') {
                return true;
            }
            if (clone.querySelector('img:not(.ProseMirror-separator), video, audio, iframe, hr')) {
                return true;
            }
        }
        var preview = document.getElementById('contentFormFiles_preview');
        if (preview && preview.querySelector('li, .file-preview-item, .file-preview-content')) {
            return true;
        }
        return false;
    }

    function initComposerFocus() {
        document.querySelectorAll('[data-dbit-focus-composer]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var composer = document.getElementById('dbit-community-composer');
                if (!composer) {
                    return;
                }
                event.preventDefault();
                var editor = expandComposerForm();
                composer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                window.setTimeout(function () {
                    var editable = editor || composer.querySelector('[contenteditable="true"], textarea, input[type="text"]');
                    if (editable) {
                        editable.focus();
                    }
                }, 350);
            });
        });
    }

    function initConfirmForms() {
        document.querySelectorAll('form[data-dbit-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var message = form.getAttribute('data-dbit-confirm') || 'Are you sure?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            });
        });
    }

    function initFilterToggle() {
        document.querySelectorAll('[data-dbit-filter-toggle]').forEach(function (toggle) {
            var panel = toggle.closest('.dbit-directory-filters');
            if (!panel) {
                return;
            }
            toggle.addEventListener('click', function () {
                var open = panel.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                var label = toggle.querySelector('span');
                if (label) {
                    label.textContent = open ? 'Hide Filters' : 'Filters';
                }
            });
        });
    }

    function initDetailsOpeners() {
        document.querySelectorAll('[data-dbit-open-details]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var details = document.querySelector('.dbit-post-card');
                if (!details) {
                    return;
                }
                event.preventDefault();
                details.open = true;
                details.scrollIntoView({ behavior: 'smooth', block: 'start' });
                window.setTimeout(function () {
                    var input = details.querySelector('input[type="text"]');
                    if (input) {
                        input.focus();
                    }
                }, 300);
            });
        });
    }

    function initChatScroll() {
        var chat = document.querySelector('.dbit-chat-body');
        if (chat) {
            chat.scrollTop = chat.scrollHeight;
        }
    }

    function initBackToTop() {
        var button = document.querySelector('[data-dbit-back-top]');
        if (!button) {
            return;
        }
        var update = function () {
            button.hidden = window.scrollY < 420;
        };
        window.addEventListener('scroll', update, { passive: true });
        update();
        button.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    function initPrint() {
        document.querySelectorAll('[data-dbit-print]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });
    }

    function initComposerToolbar() {
        var body = getComposerBody();
        if (!body) {
            return;
        }

        document.querySelectorAll('[data-dbit-composer-action]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                var action = button.getAttribute('data-dbit-composer-action');
                var editor = expandComposerForm(body);

                if (action === 'more') {
                    window.setTimeout(function () {
                        var toggle = body.querySelector('.contentForm_options .nav-pills .dropdown-toggle');
                        if (!toggle) {
                            return;
                        }
                        if (window.bootstrap && window.bootstrap.Dropdown) {
                            window.bootstrap.Dropdown.getOrCreateInstance(toggle).show();
                        } else {
                            toggle.click();
                        }
                    }, 120);
                    return;
                }

                var fileInput = document.getElementById('contentFormFiles');

                if (action === 'file') {
                    if (fileInput) {
                        fileInput.removeAttribute('accept');
                        fileInput.click();
                    }
                    return;
                }

                var type = action === 'image' ? 'image/*' : 'video/*';
                var uploadItem = null;
                body.querySelectorAll('[data-action-click="file.uploadByType"]').forEach(function (item) {
                    var params = item.getAttribute('data-action-params') || '';
                    if (params.indexOf(type.replace('/*', '')) !== -1) {
                        uploadItem = item;
                    }
                });
                if (uploadItem) {
                    uploadItem.click();
                    return;
                }

                if (fileInput) {
                    if (action === 'image') {
                        fileInput.setAttribute('accept', 'image/*');
                        fileInput.click();
                        window.setTimeout(function () {
                            fileInput.removeAttribute('accept');
                        }, 0);
                    } else {
                        fileInput.removeAttribute('accept');
                        fileInput.click();
                    }
                } else if (editor) {
                    editor.focus();
                }
            });
        });

        document.querySelectorAll('[data-dbit-composer-send]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                var editor = expandComposerForm(body);

                if (!composerHasContent(body)) {
                    if (editor) {
                        editor.focus();
                    }
                    return;
                }

                var submit = document.getElementById('post_submit_button');
                if (!submit) {
                    return;
                }
                button.classList.add('is-busy');
                submit.click();
                window.setTimeout(function () {
                    button.classList.remove('is-busy');
                }, 1600);
            });
        });
    }

    function initHeaderMessages() {
        var toggle = document.getElementById('icon-messages');
        if (!toggle) {
            return;
        }
        if (!toggle.hasAttribute('aria-label')) {
            toggle.setAttribute('aria-label', 'Messages');
        }
        if (!toggle.hasAttribute('title')) {
            toggle.setAttribute('title', 'Messages');
        }
        if (!toggle.hasAttribute('aria-haspopup')) {
            toggle.setAttribute('aria-haspopup', 'true');
        }
    }

    function initFeedbackWidget() {
        var widget = document.querySelector('[data-dbit-feedback-widget]');
        if (!widget) {
            return;
        }
        var storageKey = 'dbitFeedbackDismissed';
        try {
            if (window.localStorage.getItem(storageKey) === '1') {
                widget.hidden = true;
            }
        } catch (err) {
            // Storage can be unavailable in private browsing contexts.
        }
        var close = widget.querySelector('[data-dbit-feedback-close]');
        var toggle = widget.querySelector('[data-dbit-feedback-toggle]');
        if (toggle) {
            toggle.addEventListener('click', function (event) {
                event.preventDefault();
                widget.classList.add('is-open');
                toggle.setAttribute('aria-expanded', 'true');
                var continueLink = widget.querySelector('.dbit-feedback-panel .dbit-btn');
                if (continueLink) {
                    continueLink.focus();
                }
            });
        }
        if (close) {
            close.addEventListener('click', function (event) {
                event.preventDefault();
                widget.hidden = true;
                widget.classList.remove('is-open');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
                try {
                    window.localStorage.setItem(storageKey, '1');
                } catch (err) {
                    // Ignore storage failures; the widget still hides for this page view.
                }
            });
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && widget.classList.contains('is-open')) {
                widget.classList.remove('is-open');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.focus();
                }
            }
        });
    }

    function init() {
        initPrimaryNav();
        initMobileMenu();
        initCopyButtons();
        initQuickActionModal();
        initComposerFocus();
        initConfirmForms();
        initFilterToggle();
        initDetailsOpeners();
        initChatScroll();
        initBackToTop();
        initPrint();
        initComposerToolbar();
        initHeaderMessages();
        initFeedbackWidget();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
