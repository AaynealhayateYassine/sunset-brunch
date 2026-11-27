<?php
/** @var array $data  Provided by Controller::view() */
require APPROOT . '/views/inc/header.php';
?>

<a class="skip-link" href="#booking">Skip to booking form</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= URLROOT ?>"><?= SITENAME ?></a>
        <nav class="nav" aria-label="Main">
            <a href="#menu">Menu</a>
            <a href="#booking">Booking</a>
            <a class="btn btn--primary btn--small" href="#booking">Book a table</a>
        </nav>
    </div>
</header>

<main>
    <!-- Hero -->
    <section class="hero">
        <picture class="hero-media">
            <source media="(max-width: 640px)" srcset="<?= URLROOT ?>/public/img/hero-800.webp">
            <img
                src="<?= URLROOT ?>/public/img/hero-1280.webp"
                srcset="<?= URLROOT ?>/public/img/hero-1280.webp 1280w, <?= URLROOT ?>/public/img/hero-1920.webp 1920w"
                sizes="100vw"
                width="1920" height="1080"
                alt=""
                fetchpriority="high">
        </picture>

        <div class="container hero-content">
            <p class="eyebrow eyebrow--light">Every Sunday · Tanger</p>
            <h1><?= SITENAME ?></h1>
            <p class="hero-tagline">Slow Sundays, sea breeze and a table full of good things.</p>
            <a class="btn btn--primary btn--large" href="#booking">Book a table</a>
        </div>
    </section>

    <!-- Practical info -->
    <section class="info-strip" aria-label="Practical information">
        <ul class="container info-list">
            <li><strong>3 seatings</strong> <?= e(implode(' · ', $data['timeSlots'])) ?></li>
            <li><strong>Sundays only</strong> 12:00 – 17:00</li>
            <li><strong>On the Corniche</strong> <?= e(RESTAURANT_ADDRESS) ?></li>
        </ul>
    </section>

    <!-- Menu -->
    <section class="section" id="menu" aria-labelledby="menu-title">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">The Sunday menu</p>
                <h2 id="menu-title">Made for slow mornings</h2>
                <p>Fresh, local and generous — our favourites from the kitchen.</p>
            </div>

            <?php if (!$data['menu']) : ?>
                <p class="menu-empty">Our new menu is coming soon. Book your table and let us surprise you!</p>
            <?php else : ?>
                <div class="menu-grid">
                    <?php foreach ($data['menu'] as $dish) : ?>
                        <article class="dish">
                            <img
                                src="<?= URLROOT ?>/public/img/menu/<?= e($dish->image) ?>"
                                width="600" height="450"
                                alt="<?= e($dish->name) ?>"
                                loading="lazy" decoding="async">
                            <div class="dish-body">
                                <div class="dish-head">
                                    <h3><?= e($dish->name) ?></h3>
                                    <p class="price"><?= e(format_mad($dish->price)) ?></p>
                                </div>
                                <p class="dish-desc"><?= e($dish->description) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Booking -->
    <section class="section section--tinted" id="booking" aria-labelledby="booking-title">
        <div class="container booking-layout">
            <div class="booking-intro">
                <p class="eyebrow">Reservations</p>
                <h2 id="booking-title">Book your Sunday table</h2>
                <p>Choose a Sunday and one of our three seatings. We'll confirm your booking by phone or email.</p>
                <ul class="booking-facts">
                    <li>Seatings at <?= e(implode(', ', $data['timeSlots'])) ?></li>
                    <li>From 1 to <?= e($data['maxGuests']) ?> guests per booking</li>
                    <li>Larger group? Call us on <a href="tel:<?= e(str_replace(' ', '', RESTAURANT_PHONE)) ?>"><?= e(RESTAURANT_PHONE) ?></a></li>
                </ul>
            </div>

            <div class="form-card">
                <div class="form-status" id="form-status" role="status" aria-live="polite" tabindex="-1"></div>

                <form
                    id="booking-form"
                    class="form-grid"
                    action="<?= URLROOT ?>/reservations/store"
                    method="post"
                    novalidate
                    data-max-guests="<?= e($data['maxGuests']) ?>">

                    <div class="field field--full" data-field="full_name">
                        <label for="full_name">Full name</label>
                        <input id="full_name" name="full_name" type="text" autocomplete="name"
                            maxlength="100" required aria-describedby="err-full_name">
                        <p class="field-error" id="err-full_name"></p>
                    </div>

                    <div class="field" data-field="phone">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="tel"
                            placeholder="06 12 34 56 78" maxlength="20" required aria-describedby="err-phone">
                        <p class="field-error" id="err-phone"></p>
                    </div>

                    <div class="field" data-field="email">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" autocomplete="email"
                            placeholder="you@example.com" maxlength="150" required aria-describedby="err-email">
                        <p class="field-error" id="err-email"></p>
                    </div>

                    <div class="field" data-field="booking_date">
                        <label for="booking_date">Date</label>
                        <!-- min = next Sunday + step 7 lets browsers that support it only offer Sundays -->
                        <input id="booking_date" name="booking_date" type="date"
                            min="<?= e($data['firstSunday']) ?>" step="7" required
                            aria-describedby="hint-booking_date err-booking_date">
                        <p class="field-hint" id="hint-booking_date">Sundays only</p>
                        <p class="field-error" id="err-booking_date"></p>
                    </div>

                    <div class="field" data-field="guests">
                        <label for="guests">Guests</label>
                        <select id="guests" name="guests" required aria-describedby="err-guests">
                            <option value="">Select</option>
                            <?php for ($i = 1; $i <= $data['maxGuests']; $i++) : ?>
                                <option value="<?= $i ?>"><?= $i ?> <?= $i === 1 ? 'guest' : 'guests' ?></option>
                            <?php endfor; ?>
                        </select>
                        <p class="field-error" id="err-guests"></p>
                    </div>

                    <fieldset class="field field--full" data-field="time_slot" aria-describedby="err-time_slot">
                        <legend>Time slot</legend>
                        <div class="slots">
                            <?php foreach ($data['timeSlots'] as $slot) : ?>
                                <label class="slot">
                                    <input type="radio" name="time_slot" value="<?= e($slot) ?>" required>
                                    <span><?= e($slot) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="field-error" id="err-time_slot"></p>
                    </fieldset>

                    <div class="field field--full" data-field="message">
                        <label for="message">Message <span class="optional">(optional)</span></label>
                        <textarea id="message" name="message" rows="3" maxlength="<?= MESSAGE_MAX_LENGTH ?>"
                            placeholder="Allergies, high chair, special occasion…" aria-describedby="err-message"></textarea>
                        <p class="field-error" id="err-message"></p>
                    </div>

                    <!-- Honeypot: hidden from people (off-screen, skipped by keyboard and screen readers).
                         Bots that fill every field get caught by the server. -->
                    <div class="hp-field" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="field--full">
                        <button type="submit" class="btn btn--primary btn--block btn--large">Confirm my booking</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</main>

<?php require APPROOT . '/views/inc/footer.php'; ?>
<script src="<?= URLROOT ?>/public/js/booking.js" defer></script>
<?php require APPROOT . '/views/inc/scripts.php'; ?>