<?php
// hall.php - Hall details, availability calendar and booking form
include 'includes/connect.php';
include 'includes/auth.php';
include 'includes/booking_rules.php';

$hall  = false;
$today = date('Y-m-d');

// ---------- 1. Load the hall ----------
$id = $_GET['id'] ?? '';
if (ctype_digit($id)) {
    // The owner's name and phone are not loaded: the public page only shows the hall's own phone
    $stmt = $conn->prepare("SELECT * FROM halls WHERE id = ?");
    $stmt->execute([$id]);
    $hall = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Only approved halls are public. The owner of the hall and admins can
// still preview a pending or rejected hall.
if ($hall && $hall['status'] != 'approved') {
    $can_preview = is_logged_in() &&
                   ($_SESSION['role'] == 'admin' || $_SESSION['user_id'] == $hall['owner_id']);
    if (!$can_preview) {
        $hall = false;
    }
}

// Stop here with a friendly message if the hall was not found
if (!$hall) {
    http_response_code(404);
    $page_title = "Hall not found";
    include 'includes/header.php';
    echo '<h1>Hall not found</h1>';
    echo '<p>This hall does not exist or is not available. <a href="index.php">Back to all halls</a></p>';
    include 'includes/footer.php';
    exit;
}

// ---------- 2. Facilities and occasions of this hall ----------
$stmt = $conn->prepare("SELECT facilities.name
                        FROM hall_facilities
                        INNER JOIN facilities ON hall_facilities.facility_id = facilities.id
                        WHERE hall_facilities.hall_id = ?
                        ORDER BY facilities.name");
$stmt->execute([$hall['id']]);
$facilities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT occasion_types.id, occasion_types.name
                        FROM hall_occasions
                        INNER JOIN occasion_types ON hall_occasions.occasion_id = occasion_types.id
                        WHERE hall_occasions.hall_id = ?
                        ORDER BY occasion_types.id");
$stmt->execute([$hall['id']]);
$occasions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ids of the allowed occasions, used to check the booking form
$occasion_ids = [];
foreach ($occasions as $o) {
    $occasion_ids[] = $o['id'];
}

// Only customers can book, and only approved halls
$can_book = is_logged_in() && $_SESSION['role'] == 'customer' && $hall['status'] == 'approved';

// ---------- 3. Booking form (POST) ----------
$message    = "";
$event_date = $time_slot = $occasion_id = $guests = $notes = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $can_book) {
    $event_date  = $_POST['event_date'] ?? '';
    $time_slot   = $_POST['time_slot'] ?? '';
    $occasion_id = $_POST['occasion_id'] ?? '';
    $guests      = trim($_POST['guests'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');

    // Validation
    $flag = true;

    // The date must be a real date (YYYY-MM-DD) after today
    $parts = explode('-', $event_date);
    if (count($parts) != 3 || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
        $flag = false;
        $message .= "Please choose a valid date.<br/>";
    } elseif ($event_date <= $today) {
        $flag = false;
        $message .= "The date must be after today.<br/>";
    }
    if (!in_array($time_slot, $all_slots)) {
        $flag = false;
        $message .= "Please choose Morning, Evening or Full Day.<br/>";
    }
    if (!in_array($occasion_id, $occasion_ids)) {
        $flag = false;
        $message .= "Please choose an occasion this hall accepts.<br/>";
    }
    if (!ctype_digit($guests) || $guests < 1 || $guests > $hall['capacity']) {
        $flag = false;
        $message .= "Number of guests must be between 1 and " . (int)$hall['capacity'] . ".<br/>";
    }
    if (mb_strlen($notes) > 500) {
        $flag = false;
        $message .= "Notes must be at most 500 characters.<br/>";
    }

    // Is the day blocked by the owner?
    if ($flag) {
        $stmt = $conn->prepare("SELECT * FROM blocked_dates WHERE hall_id = ? AND blocked_date = ?");
        $stmt->execute([$hall['id'], $event_date]);
        if ($stmt->fetch()) {
            $flag = false;
            $message .= "The hall is closed on this date. Please choose another day.<br/>";
        }
    }

    // Does a pending or accepted booking on this day clash with the chosen slot?
    // (Full Day clashes with Morning and Evening, see includes/booking_rules.php)
    if ($flag) {
        foreach (bookings_on_day($conn, $hall['id'], $event_date) as $other) {
            if (slots_clash($time_slot, $other['time_slot'])) {
                $flag = false;
                $message .= "The " . e($time_slot) . " slot on this date is not free (there is already a "
                          . e($other['time_slot']) . " booking). Please choose another slot or day.<br/>";
                break;
            }
        }
    }

    // Save the booking request. The total price is worked out here on the
    // server and saved, so a later price change does not change old bookings.
    if ($flag) {
        $total_price = booking_price($hall['price'], $time_slot);
        $stmt = $conn->prepare("INSERT INTO bookings (hall_id, customer_id, occasion_id, event_date, time_slot, guests, notes, total_price, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$hall['id'], $_SESSION['user_id'], $occasion_id, $event_date, $time_slot, $guests, $notes, $total_price]);
        set_flash("Your booking request for " . $hall['name'] . " was sent. The owner will accept or reject it.");
        header("Location: customer/dashboard.php");
        exit;
    }
}

// ---------- 4. Calendar for one month ----------
// The month comes from the URL, e.g. hall.php?id=3&month=2027-01
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^[0-9]{4}-[0-9]{2}$/', $month) || !checkdate((int)substr($month, 5, 2), 1, (int)substr($month, 0, 4))) {
    $month = date('Y-m');
}

$first_day     = strtotime($month . '-01');
$days_in_month = (int)date('t', $first_day);
$start_weekday = (int)date('w', $first_day);    // 0 = Sunday
$prev_month    = date('Y-m', strtotime('-1 month', $first_day));
$next_month    = date('Y-m', strtotime('+1 month', $first_day));
$month_start   = $month . '-01';
$month_end     = $month . '-' . $days_in_month;

// Bookings in this month that hold a slot
$stmt = $conn->prepare("SELECT event_date, time_slot, status FROM bookings
                        WHERE hall_id = ? AND event_date BETWEEN ? AND ?
                        AND status IN ('pending', 'accepted')");
$stmt->execute([$hall['id'], $month_start, $month_end]);
$month_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// $slots['2027-01-15']['Evening'] = 'booked' or 'pending'
// A Full Day booking clashes with both Morning and Evening, so it fills both.
// $full_days['2027-01-15'] = true when that day has a Full Day booking.
$slots     = [];
$full_days = [];
foreach ($month_bookings as $b) {
    if ($b['time_slot'] == 'Full Day') {
        $full_days[$b['event_date']] = true;
    }
    foreach (['Morning', 'Evening'] as $slot) {
        if (!slots_clash($slot, $b['time_slot'])) {
            continue;
        }
        if ($b['status'] == 'accepted') {
            $slots[$b['event_date']][$slot] = 'booked';
        } elseif (!isset($slots[$b['event_date']][$slot])) {
            $slots[$b['event_date']][$slot] = 'pending';
        }
    }
}

$full_day_price = booking_price($hall['price'], 'Full Day');

// Days closed by the owner in this month
$stmt = $conn->prepare("SELECT blocked_date FROM blocked_dates WHERE hall_id = ? AND blocked_date BETWEEN ? AND ?");
$stmt->execute([$hall['id'], $month_start, $month_end]);
$blocked = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $blocked[] = $row['blocked_date'];
}

$page_title = $hall['name'];
include 'includes/header.php';
?>
<p class="back-link"><a href="index.php">&larr; Back to all halls</a></p>

<?php if ($hall['status'] != 'approved'): ?>
    <div class="alert alert-warning">
        Preview only: this hall is <strong><?= e($hall['status']) ?></strong> and is not shown to the public.
    </div>
<?php endif; ?>

<div class="hall-photo">
    <img src="<?= $hall['image'] ? 'uploads/' . e($hall['image']) : 'img/placeholder.svg' ?>" alt="<?= e($hall['name']) ?>" width="1200" height="900">
</div>

<div class="hall-layout">
    <!-- Left column: details and calendar -->
    <div class="hall-main">
        <span class="badge badge-venue"><?= e($hall['venue_type']) ?></span>
        <h1><?= e($hall['name']) ?></h1>
        <p class="meta"><?= icon('location') ?> <?= e($hall['area']) ?>, <?= e($hall['governorate']) ?> Governorate</p>
        <p class="meta"><?= icon('people') ?> Up to <?= (int)$hall['capacity'] ?> guests</p>

        <p class="hall-description"><?= nl2br(e($hall['description'])) ?></p>

        <h2>Facilities</h2>
        <?php if (count($facilities) == 0): ?>
            <p class="muted">No facilities listed.</p>
        <?php else: ?>
            <ul class="chips">
                <?php foreach ($facilities as $f): ?>
                    <li><?= facility_icon($f['name']) ?> <?= e($f['name']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2>Suitable for</h2>
        <ul class="chips chips-plain">
            <?php foreach ($occasions as $o): ?>
                <li><?= e($o['name']) ?></li>
            <?php endforeach; ?>
        </ul>

        <!-- Availability calendar (one month) -->
        <section class="calendar-box">
            <div class="calendar-nav">
                <?php if ($month > date('Y-m')): ?>
                    <a class="month-btn" href="hall.php?id=<?= (int)$hall['id'] ?>&month=<?= $prev_month ?>" aria-label="Previous month">&lsaquo;</a>
                <?php else: ?>
                    <span class="month-btn disabled" aria-hidden="true">&lsaquo;</span>
                <?php endif; ?>
                <h2><?= date('F Y', $first_day) ?></h2>
                <a class="month-btn" href="hall.php?id=<?= (int)$hall['id'] ?>&month=<?= $next_month ?>" aria-label="Next month">&rsaquo;</a>
            </div>

            <div class="table-wrap">
            <table class="calendar">
                <thead>
                    <tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr>
                </thead>
                <tbody>
                <tr>
                <?php
                // Empty cells before the 1st day of the month
                for ($i = 0; $i < $start_weekday; $i++) {
                    echo '<td class="empty"></td>';
                }

                for ($day = 1; $day <= $days_in_month; $day++) {
                    $date = $month . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);

                    if ($date <= $today) {
                        // Past days (and today) cannot be booked
                        echo '<td class="past"><span class="day-number">' . $day . '</span></td>';
                    } elseif (in_array($date, $blocked)) {
                        echo '<td class="blocked"><span class="day-number">' . $day . '</span><span class="slot closed">Closed</span></td>';
                    } else {
                        echo '<td><span class="day-number">' . $day . '</span>';
                        if (isset($full_days[$date])) {
                            // A Full Day booking: one bar for the whole day
                            // (booked if any part of the day is accepted, otherwise pending)
                            $state = in_array('booked', $slots[$date]) ? 'booked' : 'pending';
                            echo '<span class="slot full ' . $state . '" title="Full day: ' . $state . '">Full day</span>';
                        } else {
                            // One line for each slot: free, pending or booked
                            foreach (['Morning' => 'AM', 'Evening' => 'PM'] as $slot => $label) {
                                $state = $slots[$date][$slot] ?? 'free';
                                echo '<span class="slot ' . $state . '" title="' . $slot . ': ' . $state . '">' . $label . '</span>';
                            }
                        }
                        echo '</td>';
                    }

                    // Start a new row after Saturday
                    if (($start_weekday + $day) % 7 == 0 && $day != $days_in_month) {
                        echo '</tr><tr>';
                    }
                }

                // Empty cells after the last day
                $remaining = (7 - ($start_weekday + $days_in_month) % 7) % 7;
                for ($i = 0; $i < $remaining; $i++) {
                    echo '<td class="empty"></td>';
                }
                ?>
                </tr>
                </tbody>
            </table>
            </div>

            <ul class="legend">
                <li><span class="key free"></span> Free</li>
                <li><span class="key pending"></span> Pending request</li>
                <li><span class="key booked"></span> Booked</li>
                <li><span class="key closed"></span> Closed by owner</li>
                <li><span class="key past"></span> Past</li>
            </ul>
            <p class="legend-note">AM = Morning, PM = Evening, Full day = both slots.</p>
        </section>
    </div>

    <!-- Right column: price, contact and booking form -->
    <aside class="book-card">
        <h2>Book this hall</h2>
        <p class="book-price"><strong><?= number_format($hall['price'], 3) ?> BHD</strong> per slot (Morning or Evening)</p>
        <p class="book-fullday">Full day: <strong><?= number_format($full_day_price, 3) ?> BHD</strong> (<?= FULL_DAY_MULTIPLIER ?>&times; price)</p>

        <div class="contact-links">
            <?php if ($hall['phone']): ?>
                <!-- tel: links open the phone app on mobiles (spaces removed from the number) -->
                <a class="btn btn-light btn-small" href="tel:<?= e(str_replace(' ', '', $hall['phone'])) ?>"><?= icon('phone') ?> <?= e($hall['phone']) ?></a>
            <?php else: ?>
                <span class="no-phone"><?= icon('phone') ?> Phone not listed</span>
            <?php endif; ?>
            <?php if ($hall['map_url']): ?>
                <a class="btn btn-light btn-small" href="<?= e($hall['map_url']) ?>" target="_blank" rel="noopener"><?= icon('map') ?> View on Google Maps</a>
            <?php endif; ?>
        </div>

        <?php if (!$can_book): ?>
            <div class="book-note">
                <?php if ($hall['status'] != 'approved'): ?>
                    <p>This hall cannot be booked until it is approved.</p>
                <?php elseif (is_logged_in()): ?>
                    <p>Only customer accounts can send booking requests.</p>
                <?php else: ?>
                    <p>Log in with a customer account to send a booking request.</p>
                    <a class="btn" href="login.php">Log in to book</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php if ($message): ?>
                <div class="alert alert-error"><?= $message ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="booking-form" class="validate-form stack-form" novalidate
                  data-hall-id="<?= (int)$hall['id'] ?>"
                  data-price="<?= e($hall['price']) ?>"
                  data-multiplier="<?= FULL_DAY_MULTIPLIER ?>">
                <label for="event_date">Date</label>
                <input type="date" id="event_date" name="event_date" value="<?= e($event_date) ?>"
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                <div id="availability-message"></div>

                <label for="time_slot">Time slot</label>
                <select id="time_slot" name="time_slot" required>
                    <option value="">-- Choose --</option>
                    <option value="Morning" <?= $time_slot == 'Morning' ? 'selected' : '' ?>>Morning</option>
                    <option value="Evening" <?= $time_slot == 'Evening' ? 'selected' : '' ?>>Evening</option>
                    <option value="Full Day" <?= $time_slot == 'Full Day' ? 'selected' : '' ?>>Full Day (morning and evening)</option>
                </select>

                <label for="occasion_id">Occasion</label>
                <select id="occasion_id" name="occasion_id" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($occasions as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= $occasion_id == $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="guests">Number of guests (max <?= (int)$hall['capacity'] ?>)</label>
                <input type="number" id="guests" name="guests" value="<?= e($guests) ?>"
                       min="1" max="<?= (int)$hall['capacity'] ?>" required>

                <label for="notes">Notes (optional)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="500"><?= e($notes) ?></textarea>

                <!-- Updated by js/booking.js when the slot changes. The server works out the real price. -->
                <p id="total-price" class="total-price">Total: choose a time slot</p>

                <button type="submit" class="btn" id="booking-submit">Send booking request</button>
            </form>
        <?php endif; ?>
    </aside>
</div>

<script src="js/booking.js"></script>
<?php include 'includes/footer.php'; ?>
