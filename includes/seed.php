<?php
declare(strict_types=1);

/** First-run content: what the static site said before it became editable. */
function seed_content(PDO $pdo): void
{
    $venue = 'Cenon Pavilion 181 Bakori Road, PW, Opp Allington Hotel, Kubwa, Abuja.';
    $body = fn(string $name) => file_get_contents(__DIR__ . "/seed/$name.html");
    $bg = fn(string $name) => "images/header-bgs/$name-header-bg-2000.jpg";

    $pages = [
        ['title' => 'We Are Embassy of God', 'menu_label' => 'About', 'slug' => 'about', 'body' => $body('about'), 'image' => $bg('about'), 'show_team' => 1, 'in_menu' => 1, 'in_footer' => 1, 'sort' => 10],
        ['title' => 'Join the Team', 'menu_label' => 'Volunteer', 'slug' => 'volunteer', 'body' => $body('volunteer'), 'image' => $bg('volunteer'), 'form' => 'volunteer', 'in_footer' => 1, 'sort' => 12],
        ['title' => 'Connect Groups', 'menu_label' => '', 'slug' => 'connect-group', 'body' => $body('connect-group'), 'image' => $bg('connect'), 'form' => 'connect', 'in_footer' => 1, 'sort' => 14],
        ['title' => 'Contact Us', 'menu_label' => 'Contact', 'slug' => 'contact', 'body' => $body('contact'), 'image' => $bg('contact'), 'form' => 'contact', 'in_menu' => 1, 'in_footer' => 1, 'sort' => 40],
    ];
    foreach ($pages as $p) {
        insert_row($pdo, 'pages', $p);
    }
    foreach (require __DIR__ . '/seed/team.php' as $member) {
        insert_row($pdo, 'team', $member);
    }

    insert_row($pdo, 'services', ['title' => 'Boiling Point Revival Service', 'time' => 'Sunday - 4:00 PM', 'location' => $venue, 'sort' => 10]);
    insert_row($pdo, 'services', ['title' => '12hours Prayer Meeting', 'time' => 'Friday - 8:00 PM', 'location' => $venue, 'sort' => 20]);

    $text = 'Et consequatur nihil odio odit voluptatem qui. Dolores doloribus cupiditate totam esse dolores quod. Magni aut incidunt fugiat labore est ut non ipsam nihil. Voluptate rerum dolores unde voluptas. Et similique praesentium dolor. Et quod eius sint at quae est dolores. Beatae quo facere hic.';
    insert_row($pdo, 'events', [
        'title' => 'Experiencing Boiling Point Revival Service.', 'slug' => 'boiling-point-revival-service',
        'start_date' => '2024-07-28', 'repeats' => 'weekly', 'start_time' => '16:00', 'location' => $venue,
        'summary' => $text, 'body' => "<p>$text</p>",
    ]);

    $settings = [
        'site_name' => 'Embassy of God',
        'logo' => 'images/logo.png',
        'address' => "Cenon Pavilion 181 Bakori Road, PW,\nOpp Allington Hotel, Kubwa, Abuja.",
        'footer_text' => 'Laborum ad explicabo. Molestiae voluptates est. Quisquam labore tenetur et assumenda voluptatibus a beatae. Rerum odio ducimus reprehenderit sit animi laborum nostrum dolorum animi voluptates est voluptatibus a beatae.',
        'ministries' => "Ushering & Security\nKids Church\nMusic Team\nPrayer Team\nAdministrative Support\nProduction Design\nTechnical & Stage Management\nCommunications",
        'hero_heading' => "We Exist To\nHonor God And\nMake Disciples",
        'hero_image' => 'images/hero-bg-3000.jpg',
        'welcome_heading' => 'Welcome to Embassy of God',
        'welcome_text' => 'Vero autem et officiis officia sint in odio in iusto. Blanditiis tempore ipsa saepe quaerat quas sed. Ut velit necessitatibus est repellat sunt quia fuga doloremque. Nostrum et ut optio suscipit eos quisquam et. Nulla molestiae voluptates hic et accusantium occaecati recusandae veniam cum.',
        'welcome_link' => 'page.php?slug=about',
        'block1_heading' => 'Partner With Us.',
        'block1_text' => 'Delectus distinctio fuga commodi quod temporibus consequatur. Voluptatem dolor vel impedit. Totam ut vel nihil ab. Nostrum ipsa necessitatibus. Iste voluptatibus qui velit et voluptatem laudantium et explicabo. Dignissimos ut voluptatum laboriosam nisi fugiat. Nulla dolores voluptate sit unde in doloribus est. Eveniet qui et quia pariatur consequatur officia facere aut.',
        'block1_button' => "I'm Interested",
        'block1_link' => 'page.php?slug=volunteer',
        'block2_heading' => 'Become a member.',
        'block2_text' => 'Officia earum at quia recusandae. Tempora beatae est aliquam fugiat sed et. Exercitationem vitae molestiae officia eos aut id ad. Et exercitationem quae perspiciatis mollitia. Laborum quasi inventore eaque quia non. Ipsa dignissimos ipsum nisi qui eos et iste magnam. Aut dolorum mollitia illum. Iste iure similique nobis fuga est amet.',
        'block2_button' => 'Learn More',
        'block2_link' => 'page.php?slug=connect-group',
        'messages_heading' => 'Shape Your Life with the Words of Life.',
        'messages_text' => 'Aut sed amet et quis aliquid laborum minus consequatur. Animi repellendus quas. Est voluptates minima ut dolorum aliquid sint. Ratione et et molestias rerum quibusdam. Deserunt suscipit ut expedita. Non numquam aut eum perferendis molestiae praesentium aliquid voluptatum numquam dolorum aliquid sint minima.',
        'messages_image' => 'images/series-2000.jpg',
    ];
    foreach ($settings as $name => $value) {
        insert_row($pdo, 'settings', ['name' => $name, 'value' => $value]);
    }
}
