<?php

namespace App\Services\GoogleDrive\Parsers;

class AhrefsFilenameParser
{
    private const TIMESTAMP_PATTERN = '/(\d{4}-\d{2}-\d{2})[_ ](\d{2}-\d{2}-\d{2})/';

    private const BACKLINKS_HINT_PATTERN = '/(?:-b(?:a(?:c(?:k(?:l(?:i(?:n(?:k(?:s)?)?)?)?)?)?)?)?(?:-[a-z]*)?(?:_\d{4}-\d{2}-\d{2}|\.csv$)|\bbacklinks?\b)/i';

    private const OVERVIEW_HINT_PATTERN = '/_p(?:e(?:r(?:f)?)?)?(?:_\d{4}-\d{2}-\d{2}|\.csv$)/i';

    public function parse(string $filename, string $type): ?array
    {
        if (! str_ends_with(strtolower($filename), '.csv')) {
            return null;
        }

        $date = null;
        $datetime = null;

        if (preg_match(self::TIMESTAMP_PATTERN, $filename, $timeMatches)) {
            $date = $timeMatches[1];
            $time = str_replace('-', ':', $timeMatches[2]);
            $datetime = "{$date} {$time}";
        }

        $base = preg_replace('/\.csv$/i', '', $filename) ?? $filename;
        $base = preg_replace('/[_ ]\d{4}-\d{2}-\d{2}[_ ]\d{2}-\d{2}-\d{2}$/', '', $base) ?? $base;
        $base = preg_replace('/(?:-b(?:a(?:c(?:k(?:l(?:i(?:n(?:k(?:s)?)?)?)?)?)?)?)?(?:-[a-z]*)?|_p(?:e(?:r(?:f)?)?)?)$/i', '', $base) ?? $base;

        $parts = preg_split('/[\s\/]+/', trim($base), 2);
        $rawDomain = $parts[0] ?? '';
        $domain = $this->normalizeDomain($rawDomain);

        if ($domain === '' || ! str_contains($domain, '.')) {
            return null;
        }

        return [
            'domain' => $domain,
            'date' => $date,
            'datetime' => $datetime,
        ];
    }

    public function detectTypeFromName(string $filename): ?string
    {
        if (preg_match(self::BACKLINKS_HINT_PATTERN, $filename)) {
            return 'backlinks';
        }

        if (preg_match(self::OVERVIEW_HINT_PATTERN, $filename)) {
            return 'overview';
        }

        return null;
    }

    public function normalizeDomains(array $domains): array
    {
        $normalized = [];
        foreach ($domains as $raw) {
            $domain = $this->normalizeDomain($raw);
            if ($domain !== '') {
                $normalized[$domain] = $domain;
            }
        }

        return array_values($normalized);
    }

    public function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
        $domain = preg_replace('#^www\.#', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];

        return trim($domain);
    }
}
