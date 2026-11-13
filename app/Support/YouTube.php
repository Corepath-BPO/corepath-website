<?php

namespace App\Support;

/**
 * YouTube links as people paste them, turned into something the site can play.
 */
class YouTube
{
    /**
     * A watch, youtu.be, Shorts, live or embed link, captured up to its 11-character video id.
     */
    private const string LINK = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?![\w-])~i';

    /**
     * Whether a link is one YouTube serves a single video from.
     */
    public static function isVideoLink(?string $url): bool
    {
        return self::videoId($url) !== null;
    }

    /**
     * The privacy-enhanced embed URL for a link, or null when there is no
     * link or it is not a YouTube video. The player loads only when someone
     * opens it, and youtube-nocookie.com sets no cookies until it plays.
     */
    public static function embedUrl(?string $url): ?string
    {
        $id = self::videoId($url);

        return $id === null ? null : "https://www.youtube-nocookie.com/embed/{$id}?autoplay=1&rel=0";
    }

    /**
     * The video's 480x360 YouTube thumbnail, or null when the link is not a video.
     *
     * hqdefault is the largest size every video is guaranteed to have. It is
     * 4:3, so a 16:9 video arrives letterboxed; show it cropped to 16:9.
     */
    public static function thumbnailUrl(?string $url): ?string
    {
        $id = self::videoId($url);

        return $id === null ? null : "https://i.ytimg.com/vi/{$id}/hqdefault.jpg";
    }

    private static function videoId(?string $url): ?string
    {
        if (blank($url) || ! preg_match(self::LINK, $url, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
