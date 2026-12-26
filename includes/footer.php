<?php $social = social_links(); if ($social || setting('email')): ?>
    <section class="s-social">
        <div class="row social-content">
            <div class="column">
                <ul class="social-list">
                    <?php foreach ($social as $key => [$label, $url]): ?>
                    <li class="social-list__item">
                        <a href="<?= href($url) ?>">
                            <span class="social-list__icon social-list__icon--<?= $key ?>"></span>
                            <span class="social-list__text"><?= $label ?></span>
                        </a>
                    </li>
                    <?php endforeach ?>
                    <?php if (setting('email')): ?>
                    <li class="social-list__item">
                        <a href="mailto:<?= e(setting('email')) ?>">
                            <span class="social-list__icon social-list__icon--email"></span>
                            <span class="social-list__text">Email</span>
                        </a>
                    </li>
                    <?php endif ?>
                </ul>
            </div>
        </div>
    </section>
<?php endif ?>

    <footer class="s-footer">
        <div class="row footer-top">
            <div class="column large-4 medium-5 tab-full">
                <div class="footer-logo">
                    <a class="site-footer-logo" href="index.php"><img src="<?= e(setting('logo')) ?>" alt="<?= e(setting('site_name')) ?>"></a>
                </div>
                <p><?= lines(setting('footer_text')) ?></p>
            </div>
            <div class="column large-half tab-full">
                <div class="row">
                    <div class="column large-7 medium-full">
                        <h4 class="h6">Our Location</h4>
                        <p><?= lines(setting('address')) ?></p>
                        <?php if (setting('address')): ?>
                        <p><a href="<?= href(setting('map_link') ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(preg_replace('/\s+/', ' ', setting('address')))) ?>" target="_blank" rel="noopener" class="btn btn--footer">Get Direction</a></p>
                        <?php endif ?>
                    </div>
                    <div class="column large-5 medium-full">
                        <h4 class="h6">Quick Links</h4>
                        <ul class="footer-list">
                            <li><a href="index.php">Home</a></li>
                            <li><a href="events.php">Upcoming Events</a></li>
                            <?php foreach (rows('SELECT * FROM pages WHERE published = 1 AND in_footer = 1 ORDER BY sort, title') as $p): ?>
                            <li><a href="page.php?slug=<?= rawurlencode($p['slug']) ?>"><?= e($p['menu_label'] ?: $p['title']) ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row footer-bottom">
            <div class="column ss-copyright">
                <span>© Copyright <?= e(setting('site_name')) ?> <?= date('Y') ?></span>
                <span>Design by <a href="https://www.styleshout.com/">StyleShout</a></span>
            </div>
        </div>

        <div class="ss-go-top">
            <a class="smoothscroll" title="Back to Top" href="#top">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path d="M12 0l8 9h-6v15h-4v-15h-6z"/></svg>
            </a>
        </div>
    </footer>

    <script src="js/jquery-3.2.1.min.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/main.js"></script>
    <script src="js/site.js"></script>
</body>
</html>
