/**
 * MAXCARE CLINICS — Privacy-Safe Google Analytics 4 (GA4) Event Telemetry
 *
 * Tracks strictly non-PII, non-PHI engagement and conversion events:
 * - phone_click
 * - whatsapp_click
 * - appointment_request
 * - enquiry_submitted
 * - international_quote_request
 * - treatment_page_engagement
 * - camp_registration
 *
 * Never transmits patient names, phone numbers, emails, MRNs, or medical details.
 */
(function () {
    'use strict';

    var BLOCKED_KEY_RE = /(name|phone|mobile|whatsapp|email|mail|patient|mrn|dob|birth|medical|diagnosis|history|allerg|symptom|note|message|complaint|address|token)/i;
    var EMAIL_VAL_RE = /[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i;
    var PHONE_VAL_RE = /(\+?\d[\d\s\-()]{7,}\d)/;

    function sanitizePayload(raw) {
        var clean = {};
        if (!raw || typeof raw !== 'object') {
            return clean;
        }
        Object.keys(raw).forEach(function (key) {
            if (BLOCKED_KEY_RE.test(key)) {
                return;
            }
            var val = raw[key];
            if (val === null || val === undefined) {
                return;
            }
            if (typeof val === 'string') {
                if (EMAIL_VAL_RE.test(val) || PHONE_VAL_RE.test(val)) {
                    return;
                }
                clean[key] = val.slice(0, 120);
            } else if (typeof val === 'number' || typeof val === 'boolean') {
                clean[key] = val;
            }
        });
        return clean;
    }

    function trackEvent(eventName, params) {
        if (!eventName || typeof eventName !== 'string') {
            return;
        }
        var safeParams = sanitizePayload(params || {});
        safeParams.page_path = window.location.pathname;

        if (typeof window.gtag === 'function') {
            window.gtag('event', eventName, safeParams);
        }
        window.dispatchEvent(new CustomEvent('maxcare:analytics', {
            detail: { event: eventName, params: safeParams }
        }));
    }

    window.maxcareTrack = trackEvent;

    // 1 & 2. Delegated Phone Click & WhatsApp Click Tracking (never captures phone digits or message text)
    document.addEventListener('click', function (ev) {
        var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        var href = (link.getAttribute('href') || '').trim();
        var locationZone = link.closest('footer') ? 'footer' : (link.closest('header, nav') ? 'header' : 'body');

        if (href.indexOf('tel:') === 0) {
            trackEvent('phone_click', { link_location: locationZone });
        } else if (href.indexOf('wa.me') !== -1 || href.indexOf('api.whatsapp.com') !== -1) {
            trackEvent('whatsapp_click', { link_location: locationZone });
        }
    }, { passive: true });

    // 3–5, 7. Server-confirmed non-PII conversion flash events (appointment_request, enquiry_submitted, international_quote_request, camp_registration)
    var flashHost = document.querySelector('[data-mc-analytics-event]');
    if (flashHost) {
        var evName = flashHost.getAttribute('data-mc-analytics-event');
        var rawParams = {};
        try {
            rawParams = JSON.parse(flashHost.getAttribute('data-mc-analytics-params') || '{}');
        } catch (e) {
            rawParams = {};
        }
        if (evName) {
            trackEvent(evName, rawParams);
        }
    }

    // 6. Treatment Page Engagement (scroll >= 50% or 25s active dwell — sends only public slug & specialty)
    var treatmentHost = document.querySelector('[data-mc-treatment-slug]');
    if (treatmentHost) {
        var slug = treatmentHost.getAttribute('data-mc-treatment-slug') || '';
        var specialty = treatmentHost.getAttribute('data-mc-specialty-slug') || '';
        var engagedSent = false;

        function sendEngagement(trigger) {
            if (engagedSent) {
                return;
            }
            engagedSent = true;
            trackEvent('treatment_page_engagement', {
                treatment_slug: slug,
                specialty_slug: specialty,
                engagement_trigger: trigger
            });
        }

        window.setTimeout(function () {
            if (document.visibilityState === 'visible') {
                sendEngagement('dwell_25s');
            }
        }, 25000);

        window.addEventListener('scroll', function () {
            if (engagedSent) {
                return;
            }
            var docHeight = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
            if ((window.scrollY / docHeight) >= 0.5) {
                sendEngagement('scroll_50pct');
            }
        }, { passive: true });
    }
})();
