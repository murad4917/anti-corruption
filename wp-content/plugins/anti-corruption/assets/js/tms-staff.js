/**
 * Accessible tab navigation for the frontend staff workspace.
 */

(function () {
    'use strict';

    var workspaces = document.querySelectorAll('.tms-staff-dashboard');
    var languageStorageKey = 'anre-integrity-language';

    function bilingualParts(value) {
        var match = value.match(/^(\s*)(.*?)\s+\/\s+([\s\S]*?)(\s*)$/);
        return match && /[\u1200-\u137F]/.test(match[3]) ? { prefix: match[1], english: match[2], amharic: match[3], suffix: match[4] } : null;
    }

    function getSavedLanguage() {
        try {
            return window.localStorage.getItem(languageStorageKey) === 'am' ? 'am' : 'en';
        } catch (error) {
            console.warn('Could not load the saved language in the staff workspace.', error);
            return document.documentElement.lang === 'am' ? 'am' : 'en';
        }
    }

    workspaces.forEach(function (workspace) {
        workspace.querySelectorAll('select[data-tms-resource-category]').forEach(function (select) {
            var form = select.form;
            var field = form ? form.querySelector('[data-tms-other-resource-category-field]') : null;
            var input = field ? field.querySelector('[data-tms-resource-category-name]') : null;

            if (!field || !input) {
                return;
            }

            function updateResourceCategoryField() {
                var isOtherDocument = select.value === 'document';
                field.hidden = !isOtherDocument;
                input.required = isOtherDocument;
                if (!isOtherDocument) {
                    input.value = '';
                }
            }

            select.addEventListener('change', updateResourceCategoryField);
            form.addEventListener('reset', function () {
                window.setTimeout(updateResourceCategoryField, 0);
            });
            updateResourceCategoryField();
        });

        workspace.querySelectorAll('select[name="sector"]').forEach(function (select) {
            var form = select.form;
            var field = form ? form.querySelector('[data-tms-other-sector-field]') : null;
            var input = field ? field.querySelector('input[name="other_sector"]') : null;

            if (!field || !input) {
                return;
            }

            function updateOtherSectorField() {
                var isOther = select.value === 'other';
                field.hidden = !isOther;
                input.required = isOther;
                if (!isOther) {
                    input.value = '';
                }
            }

            select.addEventListener('change', updateOtherSectorField);
            form.addEventListener('reset', function () {
                window.setTimeout(updateOtherSectorField, 0);
            });
            updateOtherSectorField();
        });

        var tabs = Array.prototype.slice.call(workspace.querySelectorAll('[role="tab"][data-tms-section]'));
        var panels = Array.prototype.slice.call(workspace.querySelectorAll('[role="tabpanel"]'));
        var translatedNodes = [];
        var translatedAttributes = [];
        var textWalker = document.createTreeWalker(workspace, NodeFilter.SHOW_TEXT);
        var textNode;

        if (!tabs.length || !panels.length) {
            return;
        }

        while ((textNode = textWalker.nextNode())) {
            var textParts = bilingualParts(textNode.nodeValue);
            if (textParts) {
                translatedNodes.push({ node: textNode, parts: textParts });
            }
        }

        [workspace].concat(Array.prototype.slice.call(workspace.querySelectorAll('*'))).forEach(function (element) {
            ['aria-label', 'placeholder', 'title'].forEach(function (attribute) {
                var value = element.getAttribute(attribute);
                var parts = value ? bilingualParts(value) : null;
                if (parts) {
                    translatedAttributes.push({ element: element, attribute: attribute, parts: parts });
                }
            });
        });

        function setLanguage(language) {
            var selectedLanguage = language === 'am' ? 'am' : 'en';
            workspace.setAttribute('data-tms-language', selectedLanguage);

            translatedNodes.forEach(function (item) {
                var translation = selectedLanguage === 'am' ? item.parts.amharic : item.parts.english;
                item.node.nodeValue = item.parts.prefix + translation + item.parts.suffix;
            });

            translatedAttributes.forEach(function (item) {
                var translation = selectedLanguage === 'am' ? item.parts.amharic : item.parts.english;
                item.element.setAttribute(item.attribute, item.parts.prefix + translation + item.parts.suffix);
            });
        }

        setLanguage(getSavedLanguage());
        document.addEventListener('anre-language-change', function (event) {
            setLanguage(event.detail && event.detail.language);
        });

        function activateTab(tab, moveFocus) {
            var panelId = tab.getAttribute('aria-controls');

            tabs.forEach(function (item) {
                var active = item === tab;
                item.setAttribute('aria-selected', active ? 'true' : 'false');
                item.setAttribute('tabindex', active ? '0' : '-1');
                item.classList.toggle('is-active', active);
            });

            panels.forEach(function (panel) {
                panel.hidden = panel.id !== panelId;
            });

            if (moveFocus) {
                tab.focus();
            }
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () {
                activateTab(tab, false);
            });

            tab.addEventListener('keydown', function (event) {
                var nextIndex = index;

                if ('ArrowRight' === event.key || 'ArrowDown' === event.key) {
                    nextIndex = (index + 1) % tabs.length;
                } else if ('ArrowLeft' === event.key || 'ArrowUp' === event.key) {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if ('Home' === event.key) {
                    nextIndex = 0;
                } else if ('End' === event.key) {
                    nextIndex = tabs.length - 1;
                } else {
                    return;
                }

                event.preventDefault();
                activateTab(tabs[nextIndex], true);
            });
        });

        var selectedTab = tabs.find(function (tab) {
            return 'true' === tab.getAttribute('aria-selected');
        }) || tabs[0];

        activateTab(selectedTab, false);
        workspace.classList.add('has-workspace-tabs');
    });
})();
