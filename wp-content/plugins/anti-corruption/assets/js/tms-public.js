/**
 * TMS Public Portal JavaScript
 * Handles AJAX form submission and tracking lookup
 */

// Tab switching
function tmsShowTab(tab) {
    var submitPanel = document.getElementById('tms-panel-submit');
    var trackPanel  = document.getElementById('tms-panel-track');
    var submitTab   = document.getElementById('tms-tab-submit');
    var trackTab    = document.getElementById('tms-tab-track');
    var successBox  = document.getElementById('tms-success');
    var showSubmit  = tab === 'submit';

    if (submitPanel) {
        submitPanel.hidden = !showSubmit;
    }
    if (trackPanel) {
        trackPanel.hidden = showSubmit;
    }
    if (submitTab) {
        submitTab.classList.toggle('tms-tab-active', showSubmit);
        submitTab.setAttribute('aria-selected', showSubmit ? 'true' : 'false');
        submitTab.tabIndex = showSubmit ? 0 : -1;
    }
    if (trackTab) {
        trackTab.classList.toggle('tms-tab-active', !showSubmit);
        trackTab.setAttribute('aria-selected', showSubmit ? 'false' : 'true');
        trackTab.tabIndex = showSubmit ? -1 : 0;
    }
    if (successBox) {
        successBox.hidden = true;
        successBox.style.display = 'none';
    }
}

// Ask reporters to specify a sector when they choose "Other".
document.addEventListener('DOMContentLoaded', function() {
    var portalTabs = Array.prototype.slice.call(document.querySelectorAll('.tms-public-portal [role="tab"]'));
    portalTabs.forEach(function(tab, index) {
        tab.addEventListener('click', function() {
            tmsShowTab('tms-tab-track' === tab.id ? 'track' : 'submit');
        });
        tab.addEventListener('keydown', function(event) {
            var nextIndex = index;
            if ('ArrowRight' === event.key || 'ArrowDown' === event.key) {
                nextIndex = (index + 1) % portalTabs.length;
            } else if ('ArrowLeft' === event.key || 'ArrowUp' === event.key) {
                nextIndex = (index - 1 + portalTabs.length) % portalTabs.length;
            } else if ('Home' === event.key) {
                nextIndex = 0;
            } else if ('End' === event.key) {
                nextIndex = portalTabs.length - 1;
            } else {
                return;
            }
            event.preventDefault();
            portalTabs[nextIndex].focus();
            tmsShowTab('tms-tab-track' === portalTabs[nextIndex].id ? 'track' : 'submit');
        });
    });

    document.querySelectorAll('select[name="sector"]').forEach(function(select) {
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
        form.addEventListener('reset', function() {
            window.setTimeout(updateOtherSectorField, 0);
        });
        updateOtherSectorField();
    });
});

// Submit tip via AJAX
function tmsSubmitTip(event) {
    event.preventDefault();
    var form   = document.getElementById('tms-submit-form');
    var btn    = document.getElementById('tms-submit-btn');
    var errBox = document.getElementById('tms-submit-error');
    var successBox = document.getElementById('tms-success');
    var codeEl    = document.getElementById('tms-tracking-code');

    errBox.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'እባክዎ ይጠብቁ...';

    var formData = new FormData(form);
    formData.append('action', 'tms_public_submit');
    formData.append('nonce', tms_ajax.nonce);

    fetch(tms_ajax.url, {
        method: 'POST',
        body: formData,
    })
    .then(function(response) { return response.json(); })
    .then(function(res) {
        btn.disabled = false;
        btn.textContent = 'ጥቆማ ያስገቡ / Submit';

        if (res.success) {
            form.reset();
            codeEl.textContent = res.data.tracking_code;
            successBox.style.display = 'block';
            successBox.hidden = false;
            document.getElementById('tms-panel-submit').hidden = true;
            successBox.scrollIntoView({ behavior: 'smooth' });
        } else {
            errBox.textContent = res.data.message || 'ስህተት ተፈጥሯል።';
            errBox.style.display = 'block';
        }
    })
    .catch(function() {
        btn.disabled = false;
        btn.textContent = 'ጥቆማ ያስገቡ / Submit';
        errBox.textContent = 'ኔትወርክክ ስህተት። እባክዎ እንደገና ይሞክሩ።';
        errBox.style.display = 'block';
    });

    return false;
}

// Track tip via AJAX
function tmsTrackTip(event) {
    event.preventDefault();
    var input   = document.getElementById('tms-track-input');
    var btn     = document.getElementById('tms-track-btn');
    var errBox  = document.getElementById('tms-track-error');
    var resultBox = document.getElementById('tms-track-result');

    errBox.style.display = 'none';
    resultBox.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'እባክዎ ይጠብቁ...';

    var data = {
        action: 'tms_public_track',
        nonce: tms_ajax.nonce,
        tracking_code: input.value.trim().toUpperCase(),
    };

    fetch(tms_ajax.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(data),
    })
    .then(function(response) { return response.json(); })
    .then(function(res) {
        btn.disabled = false;
        btn.textContent = 'ይከታተሉ / Track';

        if (res.success) {
            var d = res.data;
            var statusBadge = '';
            if (d.status === 'pending') {
                statusBadge = '<span class="tms-status-badge" style="background:#fef3c7;color:#92400e;">በመገምገም ላይ — ገና አልተገመገመም</span>';
            } else if (d.status === 'approved') {
                statusBadge = '<span class="tms-status-badge" style="background:#dbeafe;color:#1e40af;">' + (d.referral_status || 'ጸድቋል') + '</span>';
            } else if (d.status === 'rejected') {
                statusBadge = '<span class="tms-status-badge" style="background:#fee2e2;color:#991b1b;">ውድቅ ተደርጓል</span>';
            }

            var invStatus = '';
            if (d.investigation_status) {
                var invColor = '#f59e0b';
                if (d.investigation_status === 'ክስ ተመስርቷል') invColor = '#ef4444';
                if (d.investigation_status === 'ውሳኔ አግኝቷል') invColor = '#22c55e';
                invStatus = '<dt>የምርመራው ሁኔታ</dt><dd style="color:' + invColor + ';">' + d.investigation_status + '</dd>';
            }

            resultBox.innerHTML =
                '<div class="tms-track-result">' +
                '<div style="margin-bottom:12px;"><code style="background:#e0f2fe;color:#0369a1;padding:4px 10px;border-radius:6px;font-family:monospace;font-weight:700;">' + d.tracking_code + '</code></div>' +
                '<dl>' +
                '<dt>ዞን፣ ወረዳ</dt><dd>' + d.location + '</dd>' +
                '<dt>የቀረበበት ቀን</dt><dd>' + d.submission_date + '</dd>' +
                '<dt>ዘርፍ</dt><dd>' + d.sector + '</dd>' +
                '<dt>ያለበት ደረጃ</dt><dd>' + statusBadge + '</dd>' +
                invStatus +
                '</dl>' +
                '</div>';
            resultBox.style.display = 'block';
            resultBox.scrollIntoView({ behavior: 'smooth' });
        } else {
            errBox.textContent = (res.data && res.data.message) || 'በዚህ ኮድ ምንም መዝገብ አልተገኘም።';
            errBox.style.display = 'block';
        }
    })
    .catch(function() {
        btn.disabled = false;
        btn.textContent = 'ይከታተሉ / Track';
        errBox.textContent = 'ኔትወርክክ ስህተት። እባክዎ እንደገና ይሞክሩ።';
        errBox.style.display = 'block';
    });

    return false;
}
