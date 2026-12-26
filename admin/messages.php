<?php
require __DIR__ . '/_layout.php';
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$m = $id ? row('SELECT * FROM messages WHERE id = ?', [$id]) : null;
if ($id && !$m) {
    redirect('messages.php');
}
if ($m && $_SERVER['REQUEST_METHOD'] === 'POST') {
    query('DELETE FROM messages WHERE id = ?', [$id]);
    flash('Message deleted.');
    redirect('messages.php');
}
if ($m) {
    query('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]);
}

// The list can be narrowed to one form or one event, and downloaded for Excel.
$form = isset(FORM_NAMES[$_GET['form'] ?? '']) ? $_GET['form'] : '';
$event = (int) ($_GET['event'] ?? 0);
[$where, $args, $filter] = $event ? ['event_id = ?', [$event], "event=$event"] : ($form ? ['form = ?', [$form], "form=$form"] : ['1', [], '']);
if (isset($_GET['csv'])) {
    $items = rows("SELECT * FROM messages WHERE $where ORDER BY created_at", $args);
    $labels = [];
    foreach ($items as &$r) {
        $r['fields'] = json_decode($r['fields'], true);
        $labels += $r['fields'];
    }
    unset($r);
    $labels = array_keys($labels);
    // A leading = + - @ would run as a formula when the file is opened.
    $cell = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) && !preg_match('/^\+?[\d ()-]+$/', (string) $v) ? "'$v" : (string) $v;
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="messages-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Received', 'Form', 'Event', 'Name', 'Email', ...array_map($cell, $labels)], ',', '"', '');
    foreach ($items as $r) {
        fputcsv($out, array_map($cell, [date('Y-m-d H:i', $r['created_at']), FORM_NAMES[$r['form']] ?? $r['form'], $r['event_title'], $r['name'], $r['email'], ...array_map(fn($l) => $r['fields'][$l] ?? '', $labels)]), ',', '"', '');
    }
    exit;
}
admin_top('Messages', 'messages');
if ($m): ?>
<p class="crumb"><a href="messages.php">Messages</a></p>
<div class="bar"><h1><?= e($m['name']) ?></h1><a class="button primary" href="mailto:<?= e($m['email']) ?>">Reply by email</a></div>
<dl>
    <dt>Form</dt><dd><?= e(FORM_NAMES[$m['form']] ?? $m['form']) ?></dd>
    <?php if ($m['event_title']): ?><dt>Event</dt><dd><?= e($m['event_title']) ?></dd><?php endif ?>
    <dt>Received</dt><dd><?= date('l, F j, Y, g:i A', $m['created_at']) ?></dd>
    <dt>Email</dt><dd><?= e($m['email']) ?></dd>
    <?php foreach (json_decode($m['fields'], true) as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= lines($value) ?></dd><?php endforeach ?>
</dl>
<form method="post"><?= csrf_field() ?><button class="danger" data-confirm="Delete this message? This cannot be undone.">Delete</button></form>
<?php else:
    $total = (int) query("SELECT COUNT(*) FROM messages WHERE $where", $args)->fetchColumn();
    $pages = max(1, (int) ceil($total / 50));
    $page = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
    $items = rows("SELECT * FROM messages WHERE $where ORDER BY created_at DESC, id DESC LIMIT 50 OFFSET " . ($page - 1) * 50, $args);
    ?>
<div class="bar"><h1><?= $event ? 'Registrations' : 'Messages' ?></h1><?php if ($items): ?><a class="button" href="?csv=1&amp;<?= $filter ?>">Download for Excel</a><?php endif ?></div>
<p class="filters"><a href="messages.php"<?= $filter ? '' : ' aria-current="true"' ?>>All</a><?php foreach (FORM_NAMES as $key => $name): ?> <a href="?form=<?= $key ?>"<?= $form === $key ? ' aria-current="true"' : '' ?>><?= $name ?></a><?php endforeach ?></p>
<?php if ($event && $items): ?><p><?= $total ?> registered for <?= e($items[0]['event_title']) ?></p><?php endif ?>
<?php if (!$items): ?><p class="empty">Nothing yet. What people send through the website forms appears here.</p><?php else: ?>
<table>
    <thead><tr><th scope="col">From</th><th scope="col">Form</th><th scope="col">Received</th></tr></thead>
    <tbody>
        <?php foreach ($items as $r): ?>
        <tr><td><a href="messages.php?id=<?= $r['id'] ?>"><?= e($r['name']) ?></a><?= $r['is_read'] ? '' : ' <span class="tag">New</span>' ?></td><td><?= e(FORM_NAMES[$r['form']] ?? $r['form']) ?><?= $r['event_title'] ? ': ' . e($r['event_title']) : '' ?></td><td><?= date('M j, Y, g:i A', $r['created_at']) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>
<p class="pager"><?php if ($page > 1): ?><a href="?<?= $filter ?>&amp;p=<?= $page - 1 ?>">Newer</a> <?php endif ?><?php if ($page < $pages): ?><a href="?<?= $filter ?>&amp;p=<?= $page + 1 ?>">Older</a><?php endif ?></p>
<?php endif; endif;
admin_bottom();
