<?php

namespace App\Services\Crm;

use Illuminate\Support\Facades\Http;

class CrmEnrichmentService
{
    /**
     * Safely fetch public website metadata (title + description) with SSRF guards.
     *
     * @return array{title: ?string, description: ?string, url: string}
     */
    public function fetchWebsiteMetadata(string $url): array
    {
        $normalized = str_starts_with($url, 'http://') || str_starts_with($url, 'https://')
            ? $url
            : 'https://'.$url;

        $parts = parse_url($normalized);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException('Invalid website URL.');
        }

        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new \InvalidArgumentException('Private or local network hosts are not allowed.');
        }

        $response = Http::timeout(5)
            ->withHeaders(['User-Agent' => 'AgapeInfosysCRM/1.0'])
            ->get($normalized);

        if (! $response->successful()) {
            throw new \RuntimeException("Website returned HTTP {$response->status()}.");
        }

        $html = $response->body();
        $title = null;
        $description = null;

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5));
        }

        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $m)
            || preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/is', $html, $m)) {
            $description = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
        }

        return [
            'url' => $normalized,
            'title' => $title ?: null,
            'description' => $description ?: null,
        ];
    }
}
