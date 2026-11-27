<?php
/** @var array $data  Provided by Controller::view() */
require APPROOT . '/views/inc/header.php';

$filters = $data['filters'];
$count = count($data['reservations']);
?>

<?php $data['section'] = 'bookings'; require APPROOT . '/views/inc/admin_bar.php'; ?>

<main class="admin-container admin-main">
    <div class="admin-head">
        <h1>Bookings</h1>
        <div class="admin-head-actions">
            <p class="admin-count"><?= $count ?> <?= $count === 1 ? 'booking' : 'bookings' ?></p>
            <?php if ($count) : ?>
                <?php $exportQuery = http_build_query(array_filter($filters)); ?>
                <a class="btn btn--ghost-dark btn--small"
                    href="<?= URLROOT ?>/admin/export<?= $exportQuery ? '?' . e($exportQuery) : '' ?>">Export CSV</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters (GET, so the filtered view can be bookmarked / refreshed) -->
    <form class="filters" method="get" action="<?= URLROOT ?>/admin">
        <div class="field">
            <label for="filter-date">Date</label>
            <input id="filter-date" type="date" name="date" value="<?= e($filters['date']) ?>">
        </div>
        <div class="field">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($data['statuses'] as $status) : ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>>
                        <?= e(ucfirst($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn--primary">Filter</button>
            <?php if ($filters['date'] || $filters['status']) : ?>
                <a class="btn btn--ghost-dark" href="<?= URLROOT ?>/admin">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Seats used per slot for the selected date -->
    <?php if ($data['slotTotals']) : ?>
        <section class="capacity" aria-label="Seats booked per time slot">
            <?php foreach ($data['slotTotals'] as $slot => $total) :
                $percent = min(100, round($total / SLOT_CAPACITY * 100)); ?>
                <div class="capacity-item">
                    <div class="capacity-label">
                        <strong><?= e($slot) ?></strong>
                        <span><?= $total ?> / <?= SLOT_CAPACITY ?> guests</span>
                    </div>
                    <div class="capacity-bar <?= $total >= SLOT_CAPACITY ? 'is-full' : '' ?>">
                        <span style="width: <?= $percent ?>%"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if (!$count) : ?>
        <p class="empty">No bookings found<?= ($filters['date'] || $filters['status']) ? ' for these filters' : ' yet' ?>.</p>
    <?php else : ?>
        <div class="table-wrap">
            <table class="bookings">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Guest</th>
                        <th scope="col">Brunch</th>
                        <th scope="col">Guests</th>
                        <th scope="col">Message</th>
                        <th scope="col">Received</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['reservations'] as $r) : ?>
                        <tr>
                            <td data-label="#"><?= (int) $r->id ?></td>
                            <td data-label="Guest">
                                <strong><?= e($r->full_name) ?></strong>
                                <a href="tel:<?= e($r->phone) ?>"><?= e($r->phone) ?></a>
                                <a href="mailto:<?= e($r->email) ?>"><?= e($r->email) ?></a>
                            </td>
                            <td data-label="Brunch">
                                <?= e(date('D j M Y', strtotime($r->booking_date))) ?>
                                <span class="muted">at <?= e(substr($r->time_slot, 0, 5)) ?></span>
                            </td>
                            <td data-label="Guests"><?= (int) $r->guests ?></td>
                            <td data-label="Message" class="cell-message">
                                <?= $r->message !== null ? nl2br(e($r->message)) : '<span class="muted">—</span>' ?>
                            </td>
                            <td data-label="Received" class="muted"><?= e(date('j M, H:i', strtotime($r->created_at))) ?></td>
                            <td data-label="Status">
                                <span class="badge badge--<?= e($r->status) ?>"><?= e(ucfirst($r->status)) ?></span>
                            </td>
                            <td class="cell-actions">
                                <?php foreach (['confirmed' => 'Confirm', 'cancelled' => 'Cancel'] as $status => $label) : ?>
                                    <?php if ($r->status !== $status) : ?>
                                        <form method="post" action="<?= URLROOT ?>/admin/status/<?= (int) $r->id ?>"
                                            <?= $status === 'cancelled' ? 'data-confirm="Cancel booking #' . (int) $r->id . ' for ' . e($r->full_name) . '?"' : '' ?>>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="new_status" value="<?= $status ?>">
                                            <!-- keep the current filters after the redirect -->
                                            <input type="hidden" name="date" value="<?= e($filters['date']) ?>">
                                            <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
                                            <button type="submit" class="btn btn--small <?= $status === 'confirmed' ? 'btn--confirm' : 'btn--cancel' ?>">
                                                <?= $label ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<script src="<?= URLROOT ?>/public/js/admin.js" defer></script>
<?php require APPROOT . '/views/inc/scripts.php'; ?>
