<?php

namespace humhub\modules\instagramEmbed\models;

/**
 * Represents a public Instagram post parsed from a supported Instagram URL.
 */
class InstagramPost
{
    public const TYPE_POST = 'p';
    public const TYPE_REEL = 'reel';
    public const TYPE_TV = 'tv';

    private const SUPPORTED_TYPES = [
        'p' => self::TYPE_POST,
        'reel' => self::TYPE_REEL,
        'tv' => self::TYPE_TV,
    ];

    private const EMBED_BASE_URL = 'https://www.instagram.com/';

    /**
     * @var string Media type path segment: p, reel or tv.
     */
    public $type;

    /**
     * @var string Instagram media shortcode.
     */
    public $code;

    public function __construct(string $type, string $code)
    {
        $this->type = $type;
        $this->code = $code;
    }

    /**
     * Parses an Instagram post URL into an InstagramPost instance.
     *
     * Supports:
     *  - https://www.instagram.com/p/<shortcode>/
     *  - https://www.instagram.com/reel/<shortcode>/
     *  - https://www.instagram.com/tv/<shortcode>/
     *  - https://www.instagram.com/<username>/p/<shortcode>/
     *  - https://instagr.am/p/<shortcode>/
     *  - Already-embedded URLs with /embed/... suffixes
     *
     * Returns null for unsupported URLs, stories, profiles or non-Instagram hosts.
     */
    public static function fromUrl(string $url): ?self
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $isInstagramHost = $host === 'instagram.com'
            || $host === 'instagr.am'
            || str_ends_with($host, '.instagram.com')
            || str_ends_with($host, '.instagr.am');

        if (!$isInstagramHost) {
            return null;
        }

        $path = rawurldecode($parts['path']);
        if (!preg_match('~^/(?:[^/]+/)?(p|reel|tv)/([A-Za-z0-9_-]{5,30})(?:/|$)~i', $path, $matches)) {
            return null;
        }

        $type = self::SUPPORTED_TYPES[strtolower($matches[1])] ?? null;
        if ($type === null) {
            return null;
        }

        return new self($type, $matches[2]);
    }

    public function getEmbedUrl(): string
    {
        return self::EMBED_BASE_URL . $this->type . '/' . $this->code . '/embed/captioned/';
    }
}
