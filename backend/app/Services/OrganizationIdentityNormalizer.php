<?php

namespace App\Services;

use App\Models\OrganizationApplication;
use Normalizer;
use RuntimeException;

class OrganizationIdentityNormalizer
{
    public function normalize(string $value): string
    {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_KC);

        if ($normalized === false) {
            throw new RuntimeException('Nilai identitas organisasi bukan teks Unicode yang valid.');
        }

        $normalized = mb_convert_case($normalized, MB_CASE_FOLD, 'UTF-8');
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $normalized);

        if ($normalized === null) {
            throw new RuntimeException('Normalisasi whitespace identitas organisasi gagal.');
        }

        return trim($normalized);
    }

    public function key(string $type, string $normalizedName, ?string $normalizedInstitution): string
    {
        $identity = [
            $type,
            $normalizedName,
            $type === OrganizationApplication::TYPE_FORMAL ? $normalizedInstitution : null,
        ];

        return hash('sha256', json_encode($identity, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}
