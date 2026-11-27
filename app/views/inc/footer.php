<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="logo logo--footer"><?= SITENAME ?></p>
            <p>Slow Sundays by the sea in Tanger.</p>
        </div>
        <div>
            <h2 class="footer-title">Visit us</h2>
            <address>
                <?= e(RESTAURANT_ADDRESS) ?><br>
                Sundays, 12:00 – 17:00
            </address>
        </div>
        <div>
            <h2 class="footer-title">Contact</h2>
            <p>
                <a href="tel:<?= e(str_replace(' ', '', RESTAURANT_PHONE)) ?>"><?= e(RESTAURANT_PHONE) ?></a><br>
                <a href="mailto:<?= e(RESTAURANT_EMAIL) ?>"><?= e(RESTAURANT_EMAIL) ?></a>
            </p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= SITENAME ?>. All rights reserved.</p>
    </div>
</footer>
