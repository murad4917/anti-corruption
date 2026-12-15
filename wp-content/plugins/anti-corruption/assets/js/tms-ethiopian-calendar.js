(function () {
    'use strict';

    var monthFormatter = new Intl.DateTimeFormat('en-US-u-ca-ethiopic-nu-latn', {
        day: 'numeric',
        month: 'numeric',
        year: 'numeric',
        timeZone: 'UTC'
    });
    var dayMilliseconds = 24 * 60 * 60 * 1000;
    var calendarCache = {};

    if (monthFormatter.resolvedOptions().calendar !== 'ethiopic') {
        return;
    }

    function parseEthiopianDate(date) {
        var parts = monthFormatter.formatToParts(date);
        var values = {};
        parts.forEach(function (part) {
            if (part.type === 'day' || part.type === 'month' || part.type === 'year') {
                values[part.type] = parseInt(part.value, 10);
            }
        });
        return values;
    }

    function parseIsoDate(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        return match ? new Date(Date.UTC(+match[1], +match[2] - 1, +match[3])) : null;
    }

    function isoDate(date) {
        return date.getUTCFullYear() + '-' +
            String(date.getUTCMonth() + 1).padStart(2, '0') + '-' +
            String(date.getUTCDate()).padStart(2, '0');
    }

    function calendarYear(year) {
        if (calendarCache[year]) {
            return calendarCache[year];
        }

        var daysByMonth = Array.from({ length: 13 }, function () { return []; });
        var start = Date.UTC(year + 7, 7, 1);
        var end = Date.UTC(year + 8, 10, 1);

        for (var timestamp = start; timestamp < end; timestamp += dayMilliseconds) {
            var date = new Date(timestamp);
            var parts = parseEthiopianDate(date);
            if (parts.year === year && parts.month >= 1 && parts.month <= 13) {
                daysByMonth[parts.month - 1].push({
                    day: parts.day,
                    date: date,
                    iso: isoDate(date),
                    weekday: date.getUTCDay()
                });
            }
        }

        calendarCache[year] = daysByMonth;
        return daysByMonth;
    }

    function formatDate(date, language, options) {
        var locale = language === 'am' ? 'am-ET-u-ca-ethiopic' : 'en-ET-u-ca-ethiopic';
        options.timeZone = 'UTC';
        return new Intl.DateTimeFormat(locale, options).formatToParts(date)
            .filter(function (part) { return part.type !== 'era'; })
            .map(function (part) { return part.value; })
            .join('')
            .trim();
    }

    function selectedLanguage(input) {
        var workspace = input.closest('.tms-staff-dashboard');
        return workspace ? workspace.getAttribute('data-tms-language') :
            (document.documentElement.lang === 'am' ? 'am' : 'en');
    }

    function enhanceDateInput(input) {
        var initialGregorianValue = input.value;
        var initialDate = parseIsoDate(input.value);
        var initialCalendar = initialDate ? parseEthiopianDate(initialDate) : null;
        var visible = document.createElement('input');
        var toggle = document.createElement('button');
        var wrapper = document.createElement('div');
        var popup = document.createElement('div');
        var heading = document.createElement('div');
        var monthLabel = document.createElement('strong');
        var previous = document.createElement('button');
        var next = document.createElement('button');
        var weekHeader = document.createElement('div');
        var days = document.createElement('div');
        var calendarState = {
            year: initialCalendar ? initialCalendar.year : parseEthiopianDate(new Date()).year,
            month: initialCalendar ? initialCalendar.month : parseEthiopianDate(new Date()).month
        };
        var parent = input.parentNode;
        var label = document.querySelector('label[for="' + input.id + '"]');

        if (!input.id) {
            return;
        }

        wrapper.className = 'tms-ethiopian-date-picker';
        visible.type = 'text';
        visible.id = input.id;
        visible.className = (input.className || '') + ' tms-ethiopian-date-display';
        visible.readOnly = true;
        visible.required = input.required;
        visible.autocomplete = 'off';
        visible.setAttribute('aria-haspopup', 'dialog');
        visible.setAttribute('aria-expanded', 'false');
        visible.setAttribute('aria-describedby', input.id + '-calendar-help');
        if (!label) {
            visible.setAttribute('aria-label', 'Date in the Ethiopian calendar / በኢትዮጵያ የቀን መቁጠሪያ ቀን');
        }

        toggle.type = 'button';
        toggle.className = 'tms-ethiopian-date-toggle';
        toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.5" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';
        toggle.setAttribute('aria-controls', input.id + '-calendar');
        toggle.setAttribute('aria-expanded', 'false');

        popup.id = input.id + '-calendar';
        popup.className = 'tms-ethiopian-calendar';
        popup.hidden = true;
        popup.setAttribute('role', 'dialog');

        heading.className = 'tms-ethiopian-calendar-heading';
        monthLabel.className = 'tms-ethiopian-calendar-month';
        monthLabel.setAttribute('aria-live', 'polite');
        monthLabel.setAttribute('aria-atomic', 'true');
        previous.type = 'button';
        previous.className = 'tms-ethiopian-calendar-nav';
        previous.innerHTML = '<span aria-hidden="true">‹</span>';
        next.type = 'button';
        next.className = 'tms-ethiopian-calendar-nav';
        next.innerHTML = '<span aria-hidden="true">›</span>';
        heading.appendChild(previous);
        heading.appendChild(monthLabel);
        heading.appendChild(next);

        weekHeader.className = 'tms-ethiopian-calendar-weekdays';
        days.className = 'tms-ethiopian-calendar-days';
        days.setAttribute('role', 'grid');
        popup.appendChild(heading);
        popup.appendChild(weekHeader);
        popup.appendChild(days);

        var help = document.createElement('span');
        help.id = input.id + '-calendar-help';
        help.className = 'tms-ethiopian-calendar-help';
        help.textContent = 'Select a date using the Ethiopian calendar / በኢትዮጵያ የቀን መቁጠሪያ ቀን ይምረጡ';

        parent.insertBefore(wrapper, input);
        input.removeAttribute('id');
        input.type = 'hidden';
        input.required = false;
        input.className = 'tms-ethiopian-date-source';
        wrapper.appendChild(input);
        wrapper.appendChild(visible);
        wrapper.appendChild(toggle);
        wrapper.appendChild(help);
        wrapper.appendChild(popup);

        function setLocaleLabels() {
            var language = selectedLanguage(input);
            var weekdayLocale = language === 'am' ? 'am-ET' : 'en-ET';
            var sunday = Date.UTC(2023, 0, 1);
            var weekFormatter = new Intl.DateTimeFormat(weekdayLocale, {
                weekday: 'short',
                timeZone: 'UTC'
            });
            var weekText = language === 'am' ? 'የቀን መቁጠሪያ' : 'Ethiopian calendar';

            popup.setAttribute('aria-label', weekText);
            toggle.setAttribute('aria-label', language === 'am' ? 'የኢትዮጵያ ቀን መቁጠሪያን ይክፈቱ' : 'Open Ethiopian calendar');
            previous.setAttribute('aria-label', language === 'am' ? 'ያለፈው ወር' : 'Previous month');
            next.setAttribute('aria-label', language === 'am' ? 'ቀጣይ ወር' : 'Next month');
            weekHeader.replaceChildren();

            for (var weekday = 0; weekday < 7; weekday++) {
                var weekdayLabel = document.createElement('span');
                weekdayLabel.textContent = weekFormatter.format(new Date(sunday + weekday * dayMilliseconds));
                weekHeader.appendChild(weekdayLabel);
            }

            renderMonth();
            syncVisibleValue();
        }

        function renderMonth() {
            var monthDays = calendarYear(calendarState.year)[calendarState.month - 1] || [];
            var language = selectedLanguage(input);
            var selectedIso = input.value;
            var firstDate = monthDays.length ? monthDays[0].date : new Date();
            var firstOffset = monthDays.length ? monthDays[0].weekday : 0;
            monthLabel.textContent = formatDate(firstDate, language, {
                month: 'long',
                year: 'numeric'
            });
            days.replaceChildren();

            for (var blank = 0; blank < firstOffset; blank++) {
                var emptyDay = document.createElement('span');
                emptyDay.className = 'is-empty';
                emptyDay.setAttribute('role', 'gridcell');
                days.appendChild(emptyDay);
            }

            monthDays.forEach(function (item) {
                var dayButton = document.createElement('button');
                dayButton.type = 'button';
                dayButton.className = 'tms-ethiopian-calendar-day';
                dayButton.setAttribute('role', 'gridcell');
                dayButton.textContent = String(item.day);
                dayButton.setAttribute('data-iso', item.iso);
                dayButton.setAttribute('aria-label', formatDate(item.date, language, {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }));
                if (item.iso === selectedIso) {
                    dayButton.classList.add('is-selected');
                    dayButton.setAttribute('aria-pressed', 'true');
                }
                dayButton.addEventListener('click', function () {
                    input.value = item.iso;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    visible.value = formatDate(item.date, selectedLanguage(input), {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                    closeCalendar(true);
                });
                days.appendChild(dayButton);
            });
        }

        function moveMonth(amount) {
            calendarState.month += amount;
            if (calendarState.month < 1) {
                calendarState.year -= 1;
                calendarState.month = 13;
            } else if (calendarState.month > 13) {
                calendarState.year += 1;
                calendarState.month = 1;
            }
            renderMonth();
        }

        function closeCalendar(returnFocus) {
            popup.hidden = true;
            visible.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-expanded', 'false');
            if (returnFocus) {
                toggle.focus();
            }
        }

        function openCalendar() {
            var selected = parseIsoDate(input.value);
            if (selected) {
                var selectedParts = parseEthiopianDate(selected);
                calendarState.year = selectedParts.year;
                calendarState.month = selectedParts.month;
            }
            renderMonth();
            popup.hidden = false;
            visible.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-expanded', 'true');
            var selectedDay = popup.querySelector('.is-selected');
            (selectedDay || days.querySelector('button')).focus();
        }

        function syncVisibleValue() {
            var selected = parseIsoDate(input.value);
            if (selected) {
                visible.value = formatDate(selected, selectedLanguage(input), {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
                var parts = parseEthiopianDate(selected);
                calendarState.year = parts.year;
                calendarState.month = parts.month;
            } else {
                visible.value = '';
            }
        }

        previous.addEventListener('click', function () { moveMonth(-1); });
        next.addEventListener('click', function () { moveMonth(1); });
        toggle.addEventListener('click', function () {
            if (popup.hidden) {
                openCalendar();
            } else {
                closeCalendar(false);
            }
        });
        visible.addEventListener('click', openCalendar);
        visible.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown') {
                event.preventDefault();
                openCalendar();
            }
        });
        popup.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeCalendar(true);
                return;
            }

            var dayButton = event.target.closest('[data-iso]');
            var movement = {
                ArrowRight: 1,
                ArrowLeft: -1,
                ArrowDown: 7,
                ArrowUp: -7
            }[event.key];
            if (dayButton && movement) {
                event.preventDefault();
                var focusedDate = parseIsoDate(dayButton.getAttribute('data-iso'));
                var nextDate = new Date(focusedDate.getTime() + movement * dayMilliseconds);
                var nextParts = parseEthiopianDate(nextDate);
                calendarState.year = nextParts.year;
                calendarState.month = nextParts.month;
                renderMonth();
                var nextDay = days.querySelector('[data-iso="' + isoDate(nextDate) + '"]');
                if (nextDay) {
                    nextDay.focus();
                }
            }
        });
        document.addEventListener('click', function (event) {
            if (!wrapper.contains(event.target) && !popup.hidden) {
                closeCalendar(false);
            }
        });

        if (input.form) {
            input.form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    input.value = initialGregorianValue;
                    syncVisibleValue();
                }, 0);
            });
        }

        input.addEventListener('change', syncVisibleValue);
        setLocaleLabels();
        syncVisibleValue();

        var workspace = input.closest('.tms-staff-dashboard');
        if (workspace && window.MutationObserver) {
            new MutationObserver(setLocaleLabels).observe(workspace, {
                attributes: true,
                attributeFilter: ['data-tms-language']
            });
        }
        document.addEventListener('anre-language-change', setLocaleLabels);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[type="date"]').forEach(enhanceDateInput);
    });
})();
