<?php
declare(strict_types=1);

/** Public forms: [button text, [field => [label, type]]]. Name, email are always asked and required. */
function public_forms(): array
{
    return [
        'contact' => ['Send Message', [
            'website' => ['Website', 'text'],
            'message' => ['Your Message', 'textarea'],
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
            'ministry' => ['Ministry to volunteer', array_values(array_filter(array_map('trim', explode("\n", setting('ministries')))))],
            'first_time' => ['This is my first time to serve', ['Yes', 'No']],
            'comments' => ['Comments & Questions', 'textarea'],
        ]],
    ];
}

/** Saves a submission. Returns an error message, or null when it was accepted. */
function handle_form(string $form): ?string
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
    if ($form === 'contact' && ($post['message'] ?? '') === '') {
        return 'Please write a message.';
    }
    $ip = $_SERVER['REMOTE_ADDR'];
    if ((int) query('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > ?', [$ip, time() - 3600])->fetchColumn() >= 10) {
        return 'Too many messages from your connection. Please try again later.';
    }

    $fields = [];
    foreach (public_forms()[$form][1] as $key => [$label]) {
        if (($post[$key] ?? '') !== '') {
            $fields[$label] = mb_substr($post[$key], 0, 5000);
        }
    }
    insert_row(db(), 'messages', [
        'form' => $form, 'name' => $name, 'email' => $email, 'ip' => $ip, 'created_at' => time(),
        'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);

    // The message is already saved; the email is only a heads-up, so a failure is just logged.
    if (setting('notify_email')) {
        $text = "Name: $name\nEmail: $email\n";
        foreach ($fields as $label => $value) {
            $text .= "$label: $value\n";
        }
        $ok = @mail(setting('notify_email'), "Website: new $form form message", $text, ['Reply-To' => $email, 'Content-Type' => 'text/plain; charset=UTF-8']);
        if (!$ok) {
            error_log('Could not send the form notification email.');
        }
    }
    return null;
}

function render_form(string $form, ?string $error): void
{
    [$button, $fields] = public_forms()[$form];
    $fields = ['name' => ['Your Name', 'text'], 'email' => ['Your Email', 'email']] + $fields;
    $old = fn($key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    ?>
    <?php if (isset($_GET['sent'])): ?>
    <div class="alert-box alert-box--success" id="form" role="status">Thank you. Your message has been sent.</div>
    <?php return; endif ?>
    <?php if ($error): ?><div class="alert-box alert-box--error" role="alert"><?= e($error) ?></div><?php endif ?>
    <form method="post" id="form" action="#form">
        <fieldset>
            <div class="form-trap" aria-hidden="true"><input type="text" name="nickname" tabindex="-1" autocomplete="off"></div>
            <?php foreach ($fields as $key => [$label, $type]): ?>
            <div class="form-field">
                <?php if (is_array($type)): ?>
                <label for="f-<?= $key ?>"><?= e($label) ?></label>
                <div class="ss-custom-select">
                    <select class="h-full-width h-remove-bottom" name="<?= $key ?>" id="f-<?= $key ?>">
                        <?php foreach ($type as $option): ?><option<?= $old($key) === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach ?>
                    </select>
                </div>
                <?php elseif ($type === 'textarea'): ?>
                <textarea name="<?= $key ?>" class="h-full-width h-remove-bottom" placeholder="<?= e($label) ?>" aria-label="<?= e($label) ?>"><?= e($old($key)) ?></textarea>
                <?php else: ?>
                <input name="<?= $key ?>" type="<?= $type ?>" class="h-full-width h-remove-bottom" placeholder="<?= e($label) ?>" aria-label="<?= e($label) ?>" value="<?= e($old($key)) ?>"<?= in_array($key, ['name', 'email']) ? ' required' : '' ?>>
                <?php endif ?>
            </div>
            <?php endforeach ?>
            <br>
            <input class="btn btn--primary btn--large h-full-width" value="<?= e($button) ?>" type="submit">
        </fieldset>
    </form>
    <?php
}
