<?php
/**
 * RequestDesk Blog - Podcast Player
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast;

/**
 * Turns the video or audio link an editor pastes into something playable.
 *
 * YouTube, Vimeo and Transistor links become their own players. A direct file
 * plays in the browser's player. Any other address stays a plain link.
 */
class Player
{
    public const TYPE_IFRAME = 'iframe';
    public const TYPE_FILE = 'file';
    public const TYPE_LINK = 'link';

    /**
     * Player for a video link; null when there is no usable link.
     *
     * @param string $url
     * @return array{type:string, src:string}|null
     */
    public function video(string $url): ?array
    {
        $youtubeId = $this->youtubeId($url);
        if ($youtubeId !== '') {
            return ['type' => self::TYPE_IFRAME, 'src' => 'https://www.youtube.com/embed/' . $youtubeId];
        }
        if (preg_match('#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)#i', $url, $match)) {
            return ['type' => self::TYPE_IFRAME, 'src' => 'https://player.vimeo.com/video/' . $match[1]];
        }

        return $this->fileOrLink($url, 'mp4|webm|m4v|mov');
    }

    /**
     * Player for an audio link; null when there is no usable link.
     *
     * @param string $url
     * @return array{type:string, src:string}|null
     */
    public function audio(string $url): ?array
    {
        if (preg_match('#^https?://share\.transistor\.fm/[se]/([a-z0-9]+)#i', $url, $match)) {
            return ['type' => self::TYPE_IFRAME, 'src' => 'https://share.transistor.fm/e/' . $match[1]];
        }

        return $this->fileOrLink($url, 'mp3|m4a|ogg|wav|aac');
    }

    /**
     * The video id in a YouTube address, or empty.
     *
     * @param string $url
     * @return string
     */
    public function youtubeId(string $url): string
    {
        return preg_match(
            '#(?:youtube(?:-nocookie)?\.com/(?:embed/|shorts/|live/|watch\?(?:[^\s"\']*&(?:amp;)?)?v=)|youtu\.be/)([A-Za-z0-9_-]{11})#i',
            $url,
            $match
        ) ? $match[1] : '';
    }

    /**
     * Drop the frame that already plays this video from a post body.
     *
     * Episodes written before the podcast section carry their own player in
     * the text. The page shows one at the top, so the second is left out. Only
     * the output changes, never the stored post.
     *
     * @param string $html
     * @param string $url
     * @return string
     */
    public function removeEmbedded(string $html, string $url): string
    {
        $youtubeId = $this->youtubeId($url);
        if ($youtubeId === '') {
            return $html;
        }

        return (string) (preg_replace(
            '#<iframe\b[^>]*' . preg_quote($youtubeId, '#') . '[^>]*>\s*</iframe>#i',
            '',
            $html
        ) ?? $html);
    }

    /**
     * Whether an address is a web address, the only kind stored and printed.
     *
     * @param string $url
     * @return bool
     */
    public function isWebAddress(string $url): bool
    {
        return (bool) preg_match('#^https?://[^\s"\'<>]+$#i', $url);
    }

    /**
     * A direct media file, or a plain link for anything else.
     *
     * @param string $url
     * @param string $extensions
     * @return array{type:string, src:string}|null
     */
    private function fileOrLink(string $url, string $extensions): ?array
    {
        if (!$this->isWebAddress($url)) {
            return null;
        }
        $isFile = (bool) preg_match('#^[^?\#]+\.(' . $extensions . ')(?:[?\#]|$)#i', $url);

        return ['type' => $isFile ? self::TYPE_FILE : self::TYPE_LINK, 'src' => $url];
    }
}
