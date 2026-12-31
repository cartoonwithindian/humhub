<?php

namespace humhub\modules\youtubeEmbed\models;

/**
 * Represents a public YouTube video parsed from a supported YouTube URL.
 */
class YouTubeVideo
{
    /**
     * @var string YouTube video identifier.
     */
    public $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    /**
     * Parses a YouTube video URL into a YouTubeVideo instance.
     *
     * Supports:
     *  - https://www.youtube.com/watch?v=<id>
     *  - https://youtu.be/<id>
     *  - https://www.youtube.com/shorts/<id>
     *  - https://www.youtube.com/live/<id>
     *  - https://www.youtube.com/embed/<id>
     *  - https://www.youtube.com/v/<id>
     *  - https://www.youtube-nocookie.com/embed/<id>
     *  - m., music. and other *.youtube.com subdomains
     *
     * Returns null for unsupported URLs, channels, playlists or non-YouTube hosts.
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

        // Short links use the video id directly as the path.
        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            if (preg_match('~^/([A-Za-z0-9_-]{11})(?:/|$)~', $parts['path'], $matches)) {
                return new self($matches[1]);
            }
            return null;
        }

        $isYouTubeHost = $host === 'youtube.com'
            || $host === 'youtube-nocookie.com'
            || str_ends_with($host, '.youtube.com')
            || str_ends_with($host, '.youtube-nocookie.com');

        if (!$isYouTubeHost) {
            return null;
        }

        // watch?v=<id> links allow any query parameter ordering.
        if (preg_match('~^/watch/?$~i', $parts['path'])) {
            $query = [];
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;
            if (is_string($videoId) && self::isValidId($videoId)) {
                return new self($videoId);
            }
            return null;
        }

        // Path-based video links: /shorts/<id>, /live/<id>, /embed/<id>, /v/<id>.
        if (preg_match('~^/(?:shorts|live|embed|v)/([A-Za-z0-9_-]{11})(?:/|$)~i', $parts['path'], $matches)) {
            return new self($matches[1]);
        }

        return null;
    }

    private static function isValidId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1;
    }

    public function getEmbedUrl(): string
    {
        return 'https://www.youtube.com/embed/' . $this->id;
    }
}
