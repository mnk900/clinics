<?php

namespace App\Domain\Governance;

/**
 * Formal 7-Tier Data Classification & AI Restriction Governance Registry for MAXCARE CLINICS.
 */
final class DataClassification
{
    public const TIER_PUBLIC = 'public_information';
    public const TIER_PII = 'personal_identification_information';
    public const TIER_CONTACT = 'contact_information';
    public const TIER_MEDICAL = 'medical_information';
    public const TIER_MEDICAL_DOCUMENTS = 'medical_documents';
    public const TIER_ADMINISTRATIVE = 'administrative_records';
    public const TIER_AUTHENTICATION = 'authentication_information';

    /**
     * Strict AI Governance Policy: Patient data and uploaded medical media are NEVER used
     * for AI model training, advertising, or portfolio publication without explicit separate written consent.
     */
    public const AI_POLICY = [
        'allow_patient_data_for_ai_training' => false,
        'allow_medical_images_for_ai_training' => false,
        'allow_patient_data_for_advertising' => false,
        'allow_portfolio_without_written_consent' => false,
        'private_robots_header' => 'noindex, nofollow, noarchive, noai, noimageai',
    ];

    /**
     * Canonical 7-tier inventory of MAXCARE data assets, storage controls, and retention baselines.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function registry(): array
    {
        return [
            self::TIER_PUBLIC => [
                'label' => '1. Public Information',
                'sensitivity' => 'Public',
                'examples' => ['Published treatments', 'Verified doctor profiles', 'Clinic operating hours', 'Published FAQs', 'Published medical camps', 'Legal/trust CMS pages'],
                'encryption_at_rest' => false,
                'ai_agent_discoverable' => true,
                'ai_training_allowed' => false,
                'retention_policy' => 'Retained while published; archived upon unpublishing.',
            ],
            self::TIER_PII => [
                'label' => '2. Personal Identification Information (PII)',
                'sensitivity' => 'Confidential',
                'examples' => ['MRN', 'Full name', 'Date of birth', 'Age', 'Gender', 'Nationality', 'Minor guardian name & relation'],
                'encryption_at_rest' => true,
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => '7 years clinical baseline or earlier upon verified erasure/anonymization request.',
            ],
            self::TIER_CONTACT => [
                'label' => '3. Contact Information',
                'sensitivity' => 'Confidential',
                'examples' => ['E.164 mobile phone', 'WhatsApp number', 'Email address', 'City & country of residence', 'Guardian contact phone'],
                'encryption_at_rest' => false,
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => 'Retained per active care relationship; marketing requires separate opt-in consent.',
            ],
            self::TIER_MEDICAL => [
                'label' => '4. Medical Information (Clinical PHI)',
                'sensitivity' => 'Restricted PHI',
                'examples' => ['Encrypted medical history', 'Encrypted allergies', 'Clinical notes', 'Camp screening outcomes', 'International clinical summaries & clinician reviews'],
                'encryption_at_rest' => true,
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => 'Minimum 7 years clinical record retention; strictly clinician-scoped RBAC.',
            ],
            self::TIER_MEDICAL_DOCUMENTS => [
                'label' => '5. Medical Documents & Clinical Imagery',
                'sensitivity' => 'Restricted PHI Binary',
                'examples' => ['OPG X-rays', 'CBCT scans', 'Clinical photographs', 'Lab reports', 'Prescriptions', 'Signed consent forms', 'Original before/after images'],
                'encryption_at_rest' => true,
                'storage_location' => 'Private non-web disk (storage/app/private/vault & transformations)',
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => '7 years default (configurable per document via retention_until); auto-purged when expired.',
            ],
            self::TIER_ADMINISTRATIVE => [
                'label' => '6. Administrative Records',
                'sensitivity' => 'Internal',
                'examples' => ['Appointments & schedules', 'Enquiry CRM logs', 'Treatment quotations', 'Staff assignments', 'Immutable audit logs', 'Clinic configuration'],
                'encryption_at_rest' => false,
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => 'Audit logs immutable & retained >= 5 years; operational records per clinic policy.',
            ],
            self::TIER_AUTHENTICATION => [
                'label' => '7. Authentication & Security Credentials',
                'sensitivity' => 'Strictly Secret',
                'examples' => ['Bcrypt/Argon2 password hashes', 'Encrypted TOTP 2FA secrets', 'Hashed recovery codes', 'Hashed password reset tokens', 'Encrypted session payloads', 'Lockout counters'],
                'encryption_at_rest' => true,
                'ai_agent_discoverable' => false,
                'ai_training_allowed' => false,
                'retention_policy' => 'Reset tokens expire in 30 mins; sessions expire in 60 mins; secrets never logged.',
            ],
        ];
    }
}
