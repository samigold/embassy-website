<?php
declare(strict_types=1);

// A forgotten "live" switch turns itself off after this long. Longer than the 12-hour prayer meeting.
const LIVE_HOURS = 14;

function is_live(): bool
{
    return (int) setting('live_until') > time();
}

/** The 11-character video ID from any usual YouTube link, or ''. */
function youtube_video_id(string $url): string
{
    return preg_match('~^(?:https?://)?(?:www\.|m\.)?(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|live/|embed/|shorts/))([\w-]{11})(?![\w-])~i', trim($url), $m) ? $m[1] : '';
}

/** Address of the player: the stream while live, otherwise the channel's latest videos. '' if there is nothing to show. */
function live_player_url(): string
{
    $channel = setting('youtube_channel_id');
    if (is_live()) {
        $video = setting('live_video');
        return $video !== ''
            ? "https://www.youtube.com/embed/$video"
            : "https://www.youtube.com/embed/live_stream?channel=$channel";
    }
    // Every channel's uploads playlist has the channel's ID with UU in place of UC.
    return $channel !== '' ? 'https://www.youtube.com/embed/videoseries?list=UU' . substr($channel, 2) : '';
}

function save_setting(string $name, string $value): void
{
    query('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$name, $value]);
}
