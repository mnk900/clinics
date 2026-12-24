/**
 * MAXCARE CLINICS — Progressive WebMCP Tool Registration
 *
 * Feature-detects navigator.modelContext (and W3C draft document.modelContext).
 * Registers strictly public, read-only, schema-validated clinic discovery tools
 * backed by permitted zero-PHI REST APIs. Falls back cleanly to standard HTML.
 */
(function () {
    'use strict';

    var modelContext =
        (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function')
            ? navigator.modelContext
            : ((typeof document !== 'undefined' && document.modelContext && typeof document.modelContext.registerTool === 'function')
                ? document.modelContext
                : null);

    if (!modelContext) {
        return;
    }

    var ALLOWED_CATEGORIES = ['dental-care', 'aesthetics-dermatology', 'hair-restoration'];
    var DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/;

    async function fetchPublicJson(path) {
        var response = await fetch(path, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        if (!response.ok) {
            throw new Error('Maxcare public API returned HTTP ' + response.status);
        }
        return response.json();
    }

    function toMcpTextResult(payload) {
        return {
            content: [
                {
                    type: 'text',
                    text: JSON.stringify(payload)
                }
            ]
        };
    }

    var publicTools = [
        {
            name: 'get_clinic_profile',
            description: 'Retrieve verified Maxcare Clinics Rawalpindi profile including physical address, contact numbers, WhatsApp, and live operating hours.',
            inputSchema: {
                type: 'object',
                properties: {},
                additionalProperties: false
            },
            execute: async function () {
                var data = await fetchPublicJson('/api/v1/public/clinic-profile');
                return toMcpTextResult(data);
            }
        },
        {
            name: 'list_treatments',
            description: 'List published clinical treatments and procedures at Maxcare Clinics with optional filters for specialty category, featured status, or MAXCARE INTERNATIONAL eligibility.',
            inputSchema: {
                type: 'object',
                properties: {
                    category: {
                        type: 'string',
                        enum: ALLOWED_CATEGORIES,
                        description: 'Optional specialty slug filter: dental-care, aesthetics-dermatology, or hair-restoration.'
                    },
                    featured: {
                        type: 'boolean',
                        description: 'If true, return only featured treatments.'
                    },
                    international: {
                        type: 'boolean',
                        description: 'If true, return only treatments eligible for MAXCARE INTERNATIONAL overseas patients.'
                    }
                },
                additionalProperties: false
            },
            execute: async function (args) {
                var params = new URLSearchParams();
                var input = args && typeof args === 'object' ? args : {};
                if (typeof input.category === 'string' && ALLOWED_CATEGORIES.indexOf(input.category) !== -1) {
                    params.set('category', input.category);
                }
                if (input.featured === true) {
                    params.set('featured', '1');
                }
                if (input.international === true) {
                    params.set('international', '1');
                }
                var qs = params.toString();
                var data = await fetchPublicJson('/api/v1/public/services' + (qs ? '?' + qs : ''));
                return toMcpTextResult(data);
            }
        },
        {
            name: 'list_specialists',
            description: 'List verified published clinical specialists and doctors at Maxcare Clinics Rawalpindi with their qualifications and procedures.',
            inputSchema: {
                type: 'object',
                properties: {},
                additionalProperties: false
            },
            execute: async function () {
                var data = await fetchPublicJson('/api/v1/public/doctors');
                return toMcpTextResult(data);
            }
        },
        {
            name: 'check_appointment_slots',
            description: 'Check real-time clinic appointment slot availability for a given date (YYYY-MM-DD), optionally scoped by service_id and specialist_id. Read-only; does not create a booking.',
            inputSchema: {
                type: 'object',
                properties: {
                    date: {
                        type: 'string',
                        pattern: '^\\d{4}-\\d{2}-\\d{2}$',
                        description: 'Appointment date in YYYY-MM-DD format.'
                    },
                    service_id: {
                        type: 'integer',
                        minimum: 1,
                        description: 'Optional published treatment ID from list_treatments.'
                    },
                    specialist_id: {
                        type: 'integer',
                        minimum: 1,
                        description: 'Optional published specialist ID from list_specialists.'
                    }
                },
                required: ['date'],
                additionalProperties: false
            },
            execute: async function (args) {
                var input = args && typeof args === 'object' ? args : {};
                if (typeof input.date !== 'string' || !DATE_PATTERN.test(input.date)) {
                    throw new Error('Invalid date parameter: expected YYYY-MM-DD.');
                }
                var params = new URLSearchParams({ date: input.date });
                if (Number.isInteger(input.service_id) && input.service_id > 0) {
                    params.set('service_id', String(input.service_id));
                }
                if (Number.isInteger(input.specialist_id) && input.specialist_id > 0) {
                    params.set('specialist_id', String(input.specialist_id));
                }
                var data = await fetchPublicJson('/api/v1/public/slots?' + params.toString());
                return toMcpTextResult(data);
            }
        },
        {
            name: 'list_medical_camps',
            description: 'List published upcoming and active Maxcare Clinics medical and dental camps with public registration URLs.',
            inputSchema: {
                type: 'object',
                properties: {},
                additionalProperties: false
            },
            execute: async function () {
                var data = await fetchPublicJson('/api/v1/public/camps');
                return toMcpTextResult(data);
            }
        }
    ];

    publicTools.forEach(function (tool) {
        try {
            modelContext.registerTool(tool);
        } catch (err) {
            // Gracefully ignore duplicate registration or experimental browser differences
        }
    });
})();
