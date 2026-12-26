<?php
declare(strict_types=1);

/**
 * Everything the admin can list and edit. The list and edit screens are built
 * from this, so a new column only needs adding here and in the database.
 * Field: [label, kind, help text, options]. Kinds: text, textarea, rich, image, date, time, number, check, select, slug, url, images.
 */
function content_types(): array
{
    $published = ['Published', 'check', 'Untick to keep this as a draft that visitors cannot see.'];
    $sort = ['Order', 'number', 'Lower numbers come first.'];
    $slug = ['Web address', 'slug', 'The last part of the link. Leave empty to make it from the title.'];

    return [
        'pages' => ['one' => 'page', 'many' => 'Pages', 'view' => 'page.php', 'order' => 'sort, title', 'column' => ['Shown in', fn($r) => implode(', ', array_filter([$r['in_menu'] ? 'Menu' : '', $r['in_footer'] ? 'Footer' : '']))], 'fields' => [
            'title' => ['Title', 'text'],
            'body' => ['Content', 'rich'],
            'image' => ['Header image', 'image', 'A wide photo behind the page title. Leave empty to show the stage wall.'],
            'form' => ['Form on this page', 'select', 'What people send appears under Messages.', ['' => 'None', 'contact' => 'Contact form', 'connect' => 'Connect group form', 'volunteer' => 'Volunteer form', 'partner' => 'Partnership form']],
            'show_team' => ['Show the team on this page', 'check'],
            'published' => $published,
            'in_menu' => ['Show in the top menu', 'check'],
            'in_footer' => ['Show in the footer links', 'check'],
            'menu_label' => ['Menu name', 'text', 'A shorter name for the menu. Leave empty to use the title.'],
            'sort' => ['Menu position', 'number', 'Lower numbers come first. Events sits at 20, Live 25, Give 26, Gallery 27, Centres 28 and News 30.'],
            'slug' => $slug,
            'description' => ['Search description', 'text', 'One sentence that search engines can show.'],
        ]],
        'posts' => ['one' => 'post', 'many' => 'Posts', 'view' => 'post.php', 'order' => 'post_date DESC, id DESC', 'column' => ['Date', fn($r) => date('M j, Y', strtotime($r['post_date']))], 'fields' => [
            'title' => ['Title', 'text'],
            'summary' => ['Summary', 'textarea', 'A sentence or two for the news list.'],
            'body' => ['Content', 'rich'],
            'image' => ['Photo', 'image'],
            'published' => $published,
            'post_date' => ['Date', 'date', 'A future date keeps the post hidden until that day.'],
            'author' => ['Author', 'text'],
            'slug' => $slug,
        ]],
        'events' => ['one' => 'event', 'many' => 'Events', 'view' => 'event.php', 'order' => 'start_date DESC', 'column' => ['When', fn($r) => $r['repeats'] ? 'Every ' . date('l', strtotime($r['start_date'])) : date('M j, Y', strtotime($r['start_date']))], 'fields' => [
            'title' => ['Title', 'text'],
            'summary' => ['Summary', 'textarea', 'Shown on the home page and events list.'],
            'body' => ['Details', 'rich', 'Shown on the event\'s own page. Leave empty to use the summary.'],
            'image' => ['Flyer or photo', 'image'],
            'published' => $published,
            'start_date' => ['Date', 'date'],
            'end_date' => ['Last day', 'date', 'Optional. For a weekly event, the day the series stops.'],
            'repeats' => ['Repeats', 'select', '', ['' => 'Does not repeat', 'weekly' => 'Every week']],
            'start_time' => ['Starts', 'time'],
            'end_time' => ['Ends', 'time'],
            'location' => ['Location', 'text'],
            'age' => ['Age', 'text', 'Optional, for example 7-12 years.'],
            'cost' => ['Cost', 'text', 'Optional.'],
            'registration' => ['Registration', 'select', 'The form collects names on this website. See them under Messages.', ['' => 'No registration', 'form' => 'Registration form on this website', 'link' => 'Link to another website']],
            'register_link' => ['Registration link', 'url', 'Only for a link to another website.'],
            'slug' => $slug,
        ]],
        'services' => ['one' => 'service time', 'many' => 'Service times', 'order' => 'sort, id', 'column' => ['When', fn($r) => $r['time']], 'fields' => [
            'title' => ['Name', 'text'],
            'time' => ['Day and time', 'text', 'For example: Sunday - 4:00 PM'],
            'location' => ['Location', 'textarea'],
            'published' => $published, 'sort' => $sort,
        ]],
        'team' => ['one' => 'team member', 'many' => 'Team', 'order' => 'sort, id', 'column' => ['Position', fn($r) => $r['position']], 'fields' => [
            'title' => ['Name', 'text'],
            'position' => ['Position', 'text'],
            'bio' => ['About', 'textarea'],
            'image' => ['Photo', 'image', 'A square photo works best.'],
            'published' => $published, 'sort' => $sort,
        ]],
        'slides' => ['one' => 'banner', 'many' => 'Home banners', 'order' => 'sort, id', 'column' => ['Order', fn($r) => $r['sort']], 'fields' => [
            'title' => ['Heading', 'text'],
            'text' => ['Text', 'textarea', 'A sentence under the heading. Optional.'],
            'image' => ['Photo', 'image', 'A wide photo works best.'],
            'link' => ['Link', 'url', 'Optional. Adds a Learn more button.'],
            'published' => $published, 'sort' => $sort,
        ]],
        'albums' => ['one' => 'album', 'many' => 'Gallery', 'order' => 'album_date DESC, id DESC', 'column' => ['Photos', fn($r) => count(photo_list($r['photos']))], 'fields' => [
            'title' => ['Album name', 'text', 'For example: Easter Conference 2027'],
            'photos' => ['Photos', 'images', 'You can choose many photos at once. The first one is the album cover.'],
            'published' => $published,
            'album_date' => ['Date', 'date', 'Newest albums come first.'],
        ]],
        'centres' => ['one' => 'centre', 'many' => 'Centres', 'order' => 'region, sort, title', 'column' => ['Group', fn($r) => $r['region']], 'fields' => [
            'title' => ['Name', 'text', 'For example: Kubwa'],
            'address' => ['Address', 'textarea'],
            'image' => ['Photo or flyer', 'image'],
            'published' => $published,
            'region' => ['Group', 'text', 'Centres with the same group are shown together, for example Nigeria or International.'],
            'leader' => ['Pastor or leader', 'text'],
            'times' => ['Meeting times', 'text'],
            'phone' => ['Phone', 'text'],
            'link' => ['Link', 'url', 'Optional, for example its Facebook page.'],
            'sort' => $sort,
        ]],
        'accounts' => ['one' => 'giving account', 'many' => 'Giving', 'order' => 'kind, sort, id', 'column' => ['Number', fn($r) => $r['number']], 'fields' => [
            'title' => ['Name', 'text', 'For example: Naira, Dollar, PayPal or Bitcoin'],
            'details' => ['Extra details', 'textarea', 'Optional, for example Swift code, sort code and bank address.'],
            'kind' => ['Type', 'select', '', ['bank' => 'Bank account', 'other' => 'PayPal or other', 'crypto' => 'Crypto wallet']],
            'number' => ['Account number or address', 'text', 'Check this twice. People send money to exactly what you type.'],
            'holder' => ['Account name', 'text'],
            'bank' => ['Bank or network', 'text'],
            'published' => $published, 'sort' => $sort,
        ]],
    ];
}

/** Settings screen: group heading => [name => field]. */
function setting_groups(): array
{
    $link = 'A full address, or a page on this site such as page.php?slug=about';
    return [
        'Church details' => [
            'site_name' => ['Church name', 'text'],
            'logo' => ['Logo', 'image'],
            'address' => ['Address', 'textarea'],
            'map_link' => ['Map link', 'url', 'Leave empty to search Google Maps for the address.'],
            'email' => ['Public email', 'email', 'Shown on the contact page and in the social bar. Leave empty to hide.'],
            'phone' => ['Phone', 'text'],
            'office_hours' => ['Office hours', 'text'],
            'footer_text' => ['Footer text', 'textarea'],
            'site_description' => ['Search description', 'text', 'One sentence that search engines can show for the home page.'],
        ],
        'Home page' => [
            'hero_heading' => ['Main heading', 'textarea', 'Each line you type is a line on the page.'],
            'hero_image' => ['Main photo', 'image', 'At least 2000 pixels wide.'],
            'welcome_heading' => ['Welcome heading', 'text'],
            'welcome_text' => ['Welcome text', 'textarea'],
            'welcome_link' => ['"About us" link', 'url', $link],
            'pillars' => ['What we stand for', 'textarea', 'One word or short phrase per line, shown under the welcome text.'],
            'verse_text' => ['Verse', 'textarea', 'Shown large on the home page. Leave empty to hide.'],
            'verse_ref' => ['Verse reference', 'text'],
            'block1_heading' => ['Left block heading', 'text', 'Leave empty to hide the block.'],
            'block1_text' => ['Left block text', 'textarea'],
            'block1_button' => ['Left block button', 'text'],
            'block1_link' => ['Left block link', 'url', $link],
            'block2_heading' => ['Right block heading', 'text', 'Leave empty to hide the block.'],
            'block2_text' => ['Right block text', 'textarea'],
            'block2_button' => ['Right block button', 'text'],
            'block2_link' => ['Right block link', 'url', $link],
            'messages_heading' => ['Messages heading', 'text'],
            'messages_text' => ['Messages text', 'textarea'],
            'messages_image' => ['Messages photo', 'image'],
            'videos_link' => ['"Watch our videos" link', 'url', 'Leave empty to hide the button.'],
            'audio_link' => ['"Listen to messages" link', 'url', 'Leave empty to hide the button.'],
        ],
        'Church leader' => [
            'leader_name' => ['Name', 'text', 'Leave empty to hide this section of the home page.'],
            'leader_title' => ['Title', 'text', 'For example: General Overseer'],
            'leader_photo' => ['Photo', 'image', 'A tall photo works best.'],
            'leader_bio' => ['Biography', 'textarea', 'The first paragraph is always shown. The rest opens with Read more.'],
            'leader_video' => ['Video link', 'url'],
            'leader_facebook' => ['Personal Facebook', 'url'],
            'leader_instagram' => ['Personal Instagram', 'url'],
            'leader_twitter' => ['Personal X (Twitter)', 'url'],
            'leader_tiktok' => ['Personal TikTok', 'url'],
        ],
        'Group invitation' => [
            'group_link' => ['Telegram or WhatsApp group link', 'url', 'Leave empty to hide this section of the home page.'],
            'group_text' => ['Invitation', 'text', 'For example: Join our Telegram group to download messages.'],
            'group_button' => ['Button', 'text'],
        ],
        'Giving' => [
            'giving_text' => ['Giving message', 'textarea', 'Shown above the accounts. Add the accounts under Giving in the menu.'],
        ],
        'Social and podcast links' => [
            'facebook' => ['Facebook', 'url', 'Links left empty are hidden on the site.'],
            'instagram' => ['Instagram', 'url'],
            'twitter' => ['Twitter', 'url'],
            'youtube' => ['YouTube', 'url'],
            'telegram' => ['Telegram', 'url'],
            'tiktok' => ['TikTok', 'url'],
            'apple_podcast' => ['Apple Podcasts', 'url'],
            'spotify' => ['Spotify', 'url'],
            'soundcloud' => ['SoundCloud', 'url'],
        ],
        'Live stream' => [
            'youtube_channel_id' => ['YouTube channel ID', 'channel', 'Starts with UC. Find it signed in to YouTube at youtube.com/account_advanced. It adds a Live page to the menu.'],
        ],
        'Forms' => [
            'notify_email' => ['Email new messages to', 'email', 'Messages are always kept under Messages. This also sends a copy, if your web host can send email.'],
            'ministries' => ['Ministries to volunteer for', 'textarea', 'One per line. These are the choices on the volunteer form.'],
        ],
    ];
}

/** Turns posted values into column values. Returns [data, errors]. */
function read_fields(array $fields, array $required): array
{
    $data = $errors = [];
    foreach ($fields as $name => $f) {
        $raw = $_POST[$name] ?? '';
        $v = is_string($raw) ? trim(mb_scrub(str_replace("\r\n", "\n", $raw))) : '';
        $bad = null;
        switch ($f[1]) {
            case 'check':
                $v = $v === '' ? 0 : 1;
                break;
            case 'number':
                $v = (int) $v;
                break;
            case 'select':
                $v = isset($f[3][$v]) ? $v : '';
                break;
            case 'slug':
                $v = slugify($v);
                break;
            case 'date':
                $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
                $bad = $v !== '' && (!$d || $d->format('Y-m-d') !== $v) ? 'is not a valid date' : null;
                break;
            case 'time':
                $bad = $v !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? 'is not a valid time' : null;
                break;
            case 'images':
                $v = implode("\n", array_filter(photo_list($v), fn($p) => preg_match('~^(uploads|images)/[\w./-]+$~', $p) && !str_contains($p, '..')));
                break;
            case 'email':
                $bad = $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL) ? 'is not a valid email address' : null;
                break;
            case 'channel':
                $v = preg_match('~(?:^|/channel/)(UC[\w-]{22})(?![\w-])~', $v, $m) ? $m[1] : $v;
                $bad = $v !== '' && !preg_match('/^UC[\w-]{22}$/', $v) ? 'should start with UC and be 24 characters long' : null;
                break;
            case 'url':
                if (preg_match('~^(www\.|[a-z0-9-]+\.(com|org|net|ng)(/|$))~i', $v)) {
                    $v = "https://$v";
                }
                $bad = $v !== '' && href($v) === '#' ? 'is not a valid link' : null;
                break;
        }
        if ($v === '' && in_array($name, $required, true)) {
            $bad = 'cannot be empty';
        }
        if ($bad) {
            $errors[] = "$f[0] $bad.";
        }
        $data[$name] = $v;
    }
    return [$data, $errors];
}

function unique_slug(string $table, string $slug, int $id): string
{
    $slug = $slug ?: 'item';
    for ($try = $slug, $n = 2; row("SELECT id FROM $table WHERE slug = ? AND id <> ?", [$try, $id]); $n++) {
        $try = "$slug-$n";
    }
    return $try;
}
