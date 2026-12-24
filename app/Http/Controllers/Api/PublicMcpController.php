<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Camp;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\AppointmentBookingService;
use App\Services\PublicMarkdownService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public Read-Only MCP Streamable HTTP Endpoint (JSON-RPC 2.0).
 *
 * Strictly exposes published, zero-PHI public clinical directory tools and resources.
 * Never accesses or returns private patient data, appointments, enquiries, or staff records.
 */
class PublicMcpController extends Controller
{
    public const SERVER_NAME = 'pk.maxcareclinics/public-clinic-mcp';
    public const SERVER_VERSION = '1.0.0';
    public const SUPPORTED_PROTOCOL_VERSIONS = ['2025-11-25', '2025-03-26'];

    public function handle(Request $request, AppointmentBookingService $bookingService): JsonResponse
    {
        $payload = $request->json()->all();

        if (! is_array($payload) || ($payload['jsonrpc'] ?? null) !== '2.0' || empty($payload['method']) || ! is_string($payload['method'])) {
            return $this->jsonRpcError($payload['id'] ?? null, -32600, 'Invalid JSON-RPC 2.0 request.', 400);
        }

        $id = $payload['id'] ?? null;
        $method = $payload['method'];
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];

        // Notifications (no id) return 202 Accepted per MCP Streamable HTTP spec
        if ($method === 'notifications/initialized' || $id === null && str_starts_with($method, 'notifications/')) {
            return response()->json(null, 202);
        }

        return match ($method) {
            'initialize' => $this->handleInitialize($id, $params),
            'ping' => $this->jsonRpcResult($id, (object) []),
            'tools/list' => $this->jsonRpcResult($id, ['tools' => $this->toolDefinitions()]),
            'tools/call' => $this->handleToolCall($id, $params, $bookingService),
            'resources/list' => $this->jsonRpcResult($id, ['resources' => $this->resourceDefinitions()]),
            'resources/read' => $this->handleResourceRead($id, $params),
            default => $this->jsonRpcError($id, -32601, "Method not found: {$method}", 200),
        };
    }

    private function handleInitialize(mixed $id, array $params): JsonResponse
    {
        $requestedVersion = is_string($params['protocolVersion'] ?? null) ? $params['protocolVersion'] : null;
        $negotiated = in_array($requestedVersion, self::SUPPORTED_PROTOCOL_VERSIONS, true)
            ? $requestedVersion
            : self::SUPPORTED_PROTOCOL_VERSIONS[0];

        return $this->jsonRpcResult($id, [
            'protocolVersion' => $negotiated,
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
            ],
            'serverInfo' => [
                'name' => self::SERVER_NAME,
                'title' => 'Maxcare Clinics Public Information MCP Server',
                'version' => self::SERVER_VERSION,
                'websiteUrl' => url('/'),
            ],
            'instructions' => 'Public read-only clinical information server for Maxcare Clinics Rawalpindi. Provides verified clinic hours, published treatments, specialists, live slot availability, public camps, and FAQs. Never exposes private patient data (PHI).',
        ]);
    }

    private function toolDefinitions(): array
    {
        $readOnlyAnnotations = [
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ];

        return [
            [
                'name' => 'get_clinic_profile',
                'description' => 'Get verified Maxcare Clinics Rawalpindi address, contact details, verified external profile links (sameAs), and live operating hours.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
            [
                'name' => 'search_treatments',
                'description' => 'Search or filter published Maxcare Clinics treatments by keyword, specialty category slug, or MAXCARE INTERNATIONAL eligibility.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Optional search keyword (e.g. implants, hydrafacial, hair).'],
                        'category' => ['type' => 'string', 'enum' => ['dental-care', 'aesthetics-dermatology', 'hair-restoration']],
                        'international_only' => ['type' => 'boolean'],
                    ],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
            [
                'name' => 'list_specialists',
                'description' => 'List published, clinically verified Maxcare Clinics doctors and specialists with qualifications and procedures performed.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'international_only' => ['type' => 'boolean'],
                    ],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
            [
                'name' => 'check_appointment_slots',
                'description' => 'Check real-time available appointment slots for a given date (YYYY-MM-DD) based on verified clinic operating hours.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Target date in YYYY-MM-DD format.'],
                        'service_id' => ['type' => 'integer', 'minimum' => 1],
                        'specialist_id' => ['type' => 'integer', 'minimum' => 1],
                    ],
                    'required' => ['date'],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
            [
                'name' => 'list_medical_camps',
                'description' => 'List published medical and dental outreach camps with city, venue, dates, and public registration URLs.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
            [
                'name' => 'list_faqs',
                'description' => 'List published general or international patient FAQs for Maxcare Clinics.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'scope' => ['type' => 'string', 'enum' => ['general', 'international']],
                    ],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnlyAnnotations,
            ],
        ];
    }

    private function handleToolCall(mixed $id, array $params, AppointmentBookingService $bookingService): JsonResponse
    {
        $toolName = is_string($params['name'] ?? null) ? $params['name'] : '';
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        return match ($toolName) {
            'get_clinic_profile' => $this->toolSuccess($id, $this->buildClinicProfileData()),
            'search_treatments' => $this->toolSearchTreatments($id, $args),
            'list_specialists' => $this->toolListSpecialists($id, $args),
            'check_appointment_slots' => $this->toolCheckSlots($id, $args, $bookingService),
            'list_medical_camps' => $this->toolListCamps($id),
            'list_faqs' => $this->toolListFaqs($id, $args),
            default => $this->jsonRpcError($id, -32602, "Unknown tool: {$toolName}", 200),
        };
    }

    private function buildClinicProfileData(): array
    {
        $branch = Branch::defaultBranch();
        $hours = ClinicHour::summary($branch?->id);

        return [
            'name' => 'Maxcare Clinics',
            'tagline' => ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.'),
            'website' => url('/'),
            'address' => $branch?->address ?? ClinicSetting::getValue('address_street'),
            'city' => $branch?->city ?? 'Rawalpindi',
            'country' => $branch?->country_code ?? 'PK',
            'phone_mobile' => ClinicSetting::getValue('phone_mobile'),
            'phone_landline' => ClinicSetting::getValue('phone_landline'),
            'email' => ClinicSetting::getValue('clinic_email', ClinicSetting::getValue('email_primary')),
            'operating_hours' => [
                'open_summary' => $hours['open_summary'],
                'closed_summary' => $hours['closed_summary'],
            ],
            'verified_same_as' => ClinicSetting::verifiedSameAsUrls(),
            'trust_pages' => [
                'about' => route('about.index'),
                'contact' => route('contact.index'),
                'privacy_policy' => route('legal.privacy'),
                'terms_and_conditions' => route('legal.terms-conditions'),
                'medical_disclaimer' => route('legal.disclaimer'),
            ],
        ];
    }

    private function toolSearchTreatments(mixed $id, array $args): JsonResponse
    {
        $query = Service::with('category:id,title,slug')->publicVisible()->orderBy('display_order');

        if (! empty($args['category']) && is_string($args['category'])) {
            $slug = $args['category'];
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }
        if (! empty($args['query']) && is_string($args['query'])) {
            $term = trim(substr($args['query'], 0, 100));
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('short_description', 'like', "%{$term}%"));
        }
        if (! empty($args['international_only'])) {
            $query->where('is_international_eligible', true);
        }

        $items = $query->take(50)->get()->map(fn (Service $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'category' => $s->category?->title,
            'short_description' => $s->short_description,
            'duration_minutes' => $s->duration_minutes,
            'price_display' => $s->formattedPrice(),
            'is_international_eligible' => (bool) $s->is_international_eligible,
            'url' => $s->category ? route('services.show', [$s->category->slug, $s->slug]) : route('services.index'),
        ])->values()->all();

        return $this->toolSuccess($id, ['count' => count($items), 'treatments' => $items]);
    }

    private function toolListSpecialists(mixed $id, array $args): JsonResponse
    {
        $query = Specialist::with('services:id,title,slug')->publicVisible()->orderBy('display_order');
        if (! empty($args['international_only'])) {
            $query->where('accepts_international', true);
        }

        $items = $query->get()->map(fn (Specialist $d) => [
            'id' => $d->id,
            'name' => $d->name,
            'title' => $d->title,
            'qualification_summary' => $d->qualification_summary,
            'pmdc_number' => $d->pmdc_number,
            'specialization' => $d->specialization,
            'accepts_international' => (bool) $d->accepts_international,
            'procedures' => $d->services->pluck('title')->values()->all(),
            'url' => route('doctors.show', $d->slug),
        ])->values()->all();

        return $this->toolSuccess($id, ['count' => count($items), 'specialists' => $items]);
    }

    private function toolCheckSlots(mixed $id, array $args, AppointmentBookingService $bookingService): JsonResponse
    {
        $date = is_string($args['date'] ?? null) ? trim($args['date']) : '';
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->jsonRpcError($id, -32602, 'Invalid params: date (YYYY-MM-DD) is required.', 200);
        }

        $serviceId = isset($args['service_id']) && is_numeric($args['service_id']) ? (int) $args['service_id'] : null;
        $specialistId = isset($args['specialist_id']) && is_numeric($args['specialist_id']) ? (int) $args['specialist_id'] : null;

        $data = $bookingService->getAvailableSlots($date, $specialistId, $serviceId);

        return $this->toolSuccess($id, $data);
    }

    private function toolListCamps(mixed $id): JsonResponse
    {
        $items = Camp::publicVisible()->orderBy('start_date')->get()->map(fn (Camp $c) => [
            'code' => $c->code,
            'title' => $c->title,
            'camp_type' => $c->camp_type,
            'city' => $c->city,
            'venue_name' => $c->venue_name,
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'status' => $c->status,
            'register_url' => route('camps.register', $c->slug),
        ])->values()->all();

        return $this->toolSuccess($id, ['count' => count($items), 'camps' => $items]);
    }

    private function toolListFaqs(mixed $id, array $args): JsonResponse
    {
        $query = Faq::published()->orderBy('display_order');
        if (! empty($args['scope']) && in_array($args['scope'], ['general', 'international'], true)) {
            $query->where('scope', $args['scope']);
        }

        $items = $query->take(50)->get()->map(fn (Faq $f) => [
            'scope' => $f->scope,
            'question' => $f->question,
            'answer' => $f->answer,
        ])->values()->all();

        return $this->toolSuccess($id, ['count' => count($items), 'faqs' => $items]);
    }

    private function resourceDefinitions(): array
    {
        return [
            [
                'uri' => 'maxcare://llms.txt',
                'name' => 'Maxcare Clinics LLMs Summary',
                'description' => 'Concise verified clinic summary in Markdown format.',
                'mimeType' => 'text/markdown',
            ],
            [
                'uri' => 'maxcare://clinic-profile',
                'name' => 'Verified Clinic Profile JSON',
                'description' => 'Address, contact details, verified hours, and trust links.',
                'mimeType' => 'application/json',
            ],
            [
                'uri' => 'maxcare://treatments',
                'name' => 'Published Clinical Treatments Directory',
                'description' => 'Markdown catalog of published treatments and specialties.',
                'mimeType' => 'text/markdown',
            ],
            [
                'uri' => 'maxcare://specialists',
                'name' => 'Published Clinical Specialists Directory',
                'description' => 'Markdown directory of verified specialists.',
                'mimeType' => 'text/markdown',
            ],
        ];
    }

    private function handleResourceRead(mixed $id, array $params): JsonResponse
    {
        $uri = is_string($params['uri'] ?? null) ? $params['uri'] : '';

        return match ($uri) {
            'maxcare://llms.txt' => $this->jsonRpcResult($id, [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'text/markdown',
                    'text' => PublicMarkdownService::renderForPath('') ?? '',
                ]],
            ]),
            'maxcare://clinic-profile' => $this->jsonRpcResult($id, [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'application/json',
                    'text' => json_encode($this->buildClinicProfileData(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            ]),
            'maxcare://treatments' => $this->jsonRpcResult($id, [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'text/markdown',
                    'text' => PublicMarkdownService::renderForPath('specialties') ?? '',
                ]],
            ]),
            'maxcare://specialists' => $this->jsonRpcResult($id, [
                'contents' => [[
                    'uri' => $uri,
                    'mimeType' => 'text/markdown',
                    'text' => PublicMarkdownService::renderForPath('doctors') ?? '',
                ]],
            ]),
            default => $this->jsonRpcError($id, -32602, "Unknown resource URI: {$uri}", 200),
        };
    }

    private function toolSuccess(mixed $id, array $data): JsonResponse
    {
        return $this->jsonRpcResult($id, [
            'content' => [
                [
                    'type' => 'text',
                    'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ],
            ],
            'structuredContent' => $data,
            'isError' => false,
        ]);
    }

    private function jsonRpcResult(mixed $id, mixed $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ], 200, ['Content-Type' => 'application/json; charset=utf-8'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function jsonRpcError(mixed $id, int $code, string $message, int $httpStatus): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $httpStatus, ['Content-Type' => 'application/json; charset=utf-8'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
