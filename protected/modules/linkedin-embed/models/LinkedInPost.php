<?php

namespace humhub\modules\linkedinEmbed\models;

/**
 * Represents a public LinkedIn post parsed from a supported LinkedIn URL.
 */
class LinkedInPost
{
    public const TYPE_ACTIVITY = 'activity';
    public const TYPE_SHARE = 'share';
    public const TYPE_UGC_POST = 'ugcPost';

    private const SUPPORTED_TYPES = [
        'activity' => self::TYPE_ACTIVITY,
        'share' => self::TYPE_SHARE,
        'ugcpost' => self::TYPE_UGC_POST,
    ];

    private const EMBED_BASE_URL = 'https://www.linkedin.com/embed/feed/update/';

    /**
     * @var string URN type: activity, share or ugcPost.
     */
    public $type;

    /**
     * @var string Numeric LinkedIn post identifier.
     */
    public $id;

    public function __construct(string $type, string $id)
    {
        $this->type = $type;
        $this->id = $id;
    }

    /**
     * Parses a LinkedIn post URL into a LinkedInPost instance.
     *
     * Supports:
     *  - https://www.linkedin.com/feed/update/urn:li:share:1234567890123456789
     *  - https://www.linkedin.com/feed/update/urn:li:activity:1234567890123456789
     *  - https://www.linkedin.com/feed/update/urn:li:ugcPost:1234567890123456789
     *  - https://www.linkedin.com/embed/feed/update/urn:li:share:1234567890123456789
     *  - https://www.linkedin.com/posts/<slug>-activity-1234567890123456789-abcd/
     *
     * Returns null for unsupported URLs or non-LinkedIn hosts.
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
        if ($host !== 'linkedin.com' && !str_ends_with($host, '.linkedin.com')) {
            return null;
        }

        // Decode encoded URN separators such as %3A used in copied embed URLs.
        $path = rawurldecode($parts['path']);

        if (preg_match('~urn:li:(activity|share|ugcPost):(\d+)~i', $path, $matches)) {
            return self::create($matches[1], $matches[2]);
        }

        if (preg_match('~-(activity|share|ugcPost)-(\d+)(?:-[A-Za-z0-9_-]+)?/?$~i', $path, $matches)) {
            return self::create($matches[1], $matches[2]);
        }

        return null;
    }

    private static function create(string $type, string $id): ?self
    {
        $normalizedType = self::SUPPORTED_TYPES[strtolower($type)] ?? null;
        if ($normalizedType === null || !preg_match('/^\d{5,25}$/', $id)) {
            return null;
        }

        return new self($normalizedType, $id);
    }

    public function getUrn(): string
    {
        return 'urn:li:' . $this->type . ':' . $this->id;
    }

    public function getEmbedUrl(): string
    {
        return self::EMBED_BASE_URL . $this->getUrn();
    }
}
