<?php
declare(strict_types=1);

/**
 * Public forms: [button text, [field => [label, type, required]]]. Name and email are always asked.
 * Type is an input type, 'textarea', 'check', or a list of choices.
 */
function public_forms(): array
{
    $ministries = array_values(array_filter(array_map('trim', explode("\n", setting('ministries')))));
    return [
        'contact' => ['Send Message', [
            'website' => ['Website', 'text'],
            'message' => ['Your Message', 'textarea', true],
        ]],
        'connect' => ['Get Connected', [
            'phone' => ['Mobile Number', 'tel'],
            'facebook' => ['Facebook URL', 'text'],
            'age' => ['Your Age', 'text'],
            'availability' => ['Availability (Day & Time)', 'text'],
            'comments' => ['Comments & Questions', 'textarea'],
        ]],
        'volunteer' => ['Submit Form', [
            'phone' => ['Mobile Number', 'tel'],
            'facebook' => ['Facebook URL', 'text'],
            'ministry' => ['Ministry to volunteer', $ministries, true],
            'first_time' => ['This is my first time to serve', ['Yes', 'No']],
            'comments' => ['Comments & Questions', 'textarea'],
        ]],
        'partner' => ['Become a Partner', [
            'phone' => ['Mobile Number', 'tel'],
            'location' => ['City and Country', 'text', true],
            'status' => ['Partnership status', ['I am a new partner', 'I am a current or returning partner'], true],
            'since' => ['How long have you been partnering with us?', ['Just starting', 'Less than a year', '1-2 years', '3 years or more']],
            'currency' => ['Currency', ['Naira', 'Dollars', 'Pounds', 'Euro'], true],
            'amount' => ['Partnership Amount', 'number', true],
            'frequency' => ['How often', ['Weekly', 'Monthly', 'Quarterly', 'Yearly', 'One time'], true],
            'method' => ['How you will give', ['Bank transfer', 'At church', 'Other']],
            'prayer' => ['Prayer Requests', 'textarea'],
            'comments' => ['Comments', 'textarea'],
            'consent' => ['I am choosing freely to partner with the ministry, and I agree to be contacted about it.', 'check', true],
        ]],
        'register' => ['Register', [
            'phone' => ['Phone Number', 'tel', true],
            'gender' => ['Gender', ['Male', 'Female'], true],
            'city' => ['City or State', 'text', true],
            'country' => ['Country', 'text', true],
            'attending' => ['I am attending as', ['A member', 'A first-time guest', 'A minister or pastor', 'A student', 'Other']],
            'serve' => ['Would you like to serve?', array_merge(['Not this time'], $ministries)],
            'expectations' => ['What are you expecting from God at this program?', 'textarea'],
        ]],
    ];
}

/** Names of the forms, for the admin. */
const FORM_NAMES = ['contact' => 'Contact', 'connect' => 'Connect group', 'volunteer' => 'Volunteer', 'partner' => 'Partnership', 'register' => 'Registration'];

/** Saves a submission, for an event if one is given. Returns an error message, or null when it was accepted. */
function handle_form(string $form, ?array $event = null): ?string
{
    $post = array_map(fn($v) => is_string($v) ? trim(mb_scrub($v)) : '', $_POST);
    if (($post['nickname'] ?? '') !== '') {
        return null; // Hidden field: only bots fill it in. Pretend it worked.
    }
    $name = mb_substr(preg_replace('/\s+/', ' ', $post['name'] ?? ''), 0, 120);
    $email = $post['email'] ?? '';
    if ($name === '') {
        return 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }

    $fields = [];
    foreach (public_forms()[$form][1] as $key => $f) {
        [$label, $type] = $f;
        $value = $post[$key] ?? '';
        if (is_array($type) && !in_array($value, $type, true)) {
            $value = '';
        }
        if ($type === 'number' && $value !== '' && !is_numeric($value)) {
            return "Please enter a number for \"$label\".";
        }
        if ($value === '') {
            if ($f[2] ?? false) {
                return $type === 'check' ? 'Please tick the box to confirm.' : "Please fill in \"$label\".";
            }
            continue;
        }
        $fields[$label] = $type === 'check' ? 'Yes' : mb_substr($value, 0, 5000);
    }

    // Generous, because many phones on one mobile network or church Wi-Fi share an address.
    $ip = $_SERVER['REMOTE_ADDR'];
    if ((int) query('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > ?', [$ip, time() - 3600])->fetchColumn() >= 60) {
        return 'Too many messages from your connection. Please try again later.';
    }
    if ($event && row('SELECT id FROM messages WHERE event_id = ? AND email = ? COLLATE NOCASE AND name = ? COLLATE NOCASE', [$event['id'], $email, $name])) {
        return 'You are already registered for this event.';
    }
    insert_row(db(), 'messages', [
        'form' => $form, 'name' => $name, 'email' => $email, 'ip' => $ip, 'created_at' => time(),
        'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'event_id' => $event['id'] ?? null, 'event_title' => $event['title'] ?? '',
    ]);

    // The message is already saved; the email is only a heads-up, so a failure is just logged.
    if (setting('notify_email')) {
        $text = ($event ? "Event: {$event['title']}\n" : '') . "Name: $name\nEmail: $email\n";
        foreach ($fields as $label => $value) {
            $text .= "$label: $value\n";
        }
        $ok = @mail(setting('notify_email'), 'Website: new ' . FORM_NAMES[$form] . ' form', $text, ['Reply-To' => $email, 'Content-Type' => 'text/plain; charset=UTF-8']);
        if (!$ok) {
            error_log('Could not send the form notification email.');
        }
    }
    return null;
}

function render_form(string $form, ?string $error, string $thanks = 'Thank you. Your message has been sent.'): void
{
    if (isset($_GET['sent'])) {
        echo '<div class="alert-box alert-box--success" id="form" role="status">' . e($thanks) . '</div>';
        return;
    }
    [$button, $fields] = public_forms()[$form];
    $fields = ['name' => ['Your Name', 'text', true], 'email' => ['Your Email', 'email', true]] + $fields;
    $old = fn($key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    ?>
    <form method="post" id="form" action="#form">
        <?php if ($error): ?><div class="alert-box alert-box--error" role="alert"><?= e($error) ?></div><?php endif ?>
        <fieldset>
            <div class="form-trap" aria-hidden="true"><input type="text" name="nickname" tabindex="-1" autocomplete="off"></div>
            <?php foreach ($fields as $key => $f): [$label, $type] = $f; $required = ($f[2] ?? false) ? ' required' : '' ?>
            <div class="form-field">
                <?php if (is_array($type)): ?>
                <label for="f-<?= $key ?>"><?= e($label) ?></label>
                <div class="ss-custom-select">
                    <select class="h-full-width h-remove-bottom" name="<?= $key ?>" id="f-<?= $key ?>"<?= $required ?>>
                        <option value="">Choose…</option>
                        <?php foreach ($type as $option): ?><option<?= $old($key) === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach ?>
                    </select>
                </div>
                <?php elseif ($type === 'check'): ?>
                <label class="form-check"><input type="checkbox" name="<?= $key ?>" value="1"<?= $old($key) ? ' checked' : '' ?><?= $required ?>> <span><?= e($label) ?></span></label>
                <?php elseif ($type === 'textarea'): ?>
                <textarea name="<?= $key ?>" class="h-full-width h-remove-bottom" placeholder="<?= e($label) ?>" aria-label="<?= e($label) ?>"<?= $required ?>><?= e($old($key)) ?></textarea>
                <?php else: ?>
                <input name="<?= $key ?>" type="<?= $type ?>"<?= $type === 'number' ? ' min="0" step="any"' : '' ?> class="h-full-width h-remove-bottom" placeholder="<?= e($label) ?>" aria-label="<?= e($label) ?>" value="<?= e($old($key)) ?>"<?= $required ?>>
                <?php endif ?>
            </div>
            <?php endforeach ?>
            <br>
            <input class="btn btn--primary btn--large h-full-width" value="<?= e($button) ?>" type="submit">
        </fieldset>
    </form>
    <?php
}
