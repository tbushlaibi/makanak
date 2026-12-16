<?php
// index.php - Home page: list approved halls with search, filter and sorting
include 'includes/connect.php';
include 'includes/auth.php';

// Lists for the filter form (fixed queries with no user input)
$all_facilities = $conn->query("SELECT * FROM facilities ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$all_occasions  = $conn->query("SELECT * FROM occasion_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Read filter values from the URL (GET is used for search, as in the lecture)
$search      = trim($_GET['search'] ?? '');
$governorate = $_GET['governorate'] ?? '';
$max_price   = $_GET['max_price'] ?? '';
$min_guests  = $_GET['min_guests'] ?? '';
$occasion    = $_GET['occasion'] ?? '';
$venue_type  = $_GET['venue_type'] ?? '';
$sort        = $_GET['sort'] ?? 'newest';

// Ticked facilities: keep only whole numbers
$facilities = [];
if (isset($_GET['facilities']) && is_array($_GET['facilities'])) {
    foreach ($_GET['facilities'] as $f) {
        if (is_string($f) && ctype_digit($f)) {
            $facilities[] = (int)$f;
        }
    }
}

// Build the query step by step. Values always go through ? placeholders.
$sql    = "SELECT * FROM halls WHERE status = 'approved'";
$params = [];

if ($search != '') {
    $sql .= " AND (name LIKE ? OR area LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (in_array($governorate, ['Capital', 'Muharraq', 'Northern', 'Southern'])) {
    $sql .= " AND governorate = ?";
    $params[] = $governorate;
}
if (is_numeric($max_price)) {
    $sql .= " AND price <= ?";
    $params[] = $max_price;
}
if (is_numeric($min_guests)) {
    $sql .= " AND capacity >= ?";
    $params[] = $min_guests;
}
if (ctype_digit($occasion)) {
    // The hall must accept this occasion
    $sql .= " AND id IN (SELECT hall_id FROM hall_occasions WHERE occasion_id = ?)";
    $params[] = $occasion;
}
if (in_array($venue_type, $venue_types)) {
    $sql .= " AND venue_type = ?";
    $params[] = $venue_type;
}
if (count($facilities) > 0) {
    // The hall must have ALL the ticked facilities:
    // count how many of them it has and compare with how many were ticked.
    // One ? is added for each ticked facility, e.g. IN (?, ?, ?)
    $placeholders = implode(', ', array_fill(0, count($facilities), '?'));
    $sql .= " AND id IN (SELECT hall_id FROM hall_facilities
                         WHERE facility_id IN ($placeholders)
                         GROUP BY hall_id
                         HAVING COUNT(*) = ?)";
    foreach ($facilities as $f) {
        $params[] = $f;
    }
    $params[] = count($facilities);
}

// Sorting: only these fixed options are allowed (never put user text in ORDER BY)
$sort_options = [
    'newest'     => 'created_at DESC',
    'price_low'  => 'price ASC',
    'price_high' => 'price DESC',
    'capacity'   => 'capacity DESC',
];
if (!isset($sort_options[$sort])) {
    $sort = 'newest';
}
$sql .= " ORDER BY " . $sort_options[$sort];
$sql .= " LIMIT 50";   // do not load too many halls at once

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$halls = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Find a hall";
include 'includes/header.php';
?>
<?php show_flash(); ?>

<!-- One GET form: the search in the hero and the filters under it are sent together -->
<form method="GET" action="" class="search-form">
    <section class="hero">
        <h1>Find the right hall for your occasion</h1>
        <p>Weddings, condolences, graduations and family gatherings in halls across Bahrain. See the free dates and send a booking request online.</p>

        <div class="hero-search">
            <div class="field field-grow">
                <label for="search">Hall name or area</label>
                <input type="text" id="search" name="search" placeholder="For example Riffa" value="<?= e($search) ?>">
            </div>
            <div class="field">
                <label for="governorate">Governorate</label>
                <select id="governorate" name="governorate">
                    <option value="">All governorates</option>
                    <?php foreach (['Capital', 'Muharraq', 'Northern', 'Southern'] as $g): ?>
                        <option value="<?= $g ?>" <?= $governorate == $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-gold"><?= icon('search') ?> Search</button>
        </div>
    </section>

    <div class="filter-panel">
        <div class="filter-fields">
            <div class="field">
                <label for="occasion">Occasion</label>
                <select id="occasion" name="occasion">
                    <option value="">Any occasion</option>
                    <?php foreach ($all_occasions as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" <?= $occasion == $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="venue_type">Venue type</label>
                <select id="venue_type" name="venue_type">
                    <option value="">Any venue type</option>
                    <?php foreach ($venue_types as $t): ?>
                        <option value="<?= $t ?>" <?= $venue_type == $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="max_price">Max price (BHD)</label>
                <input type="number" id="max_price" name="max_price" min="0" value="<?= e($max_price) ?>">
            </div>
            <div class="field">
                <label for="min_guests">Number of guests</label>
                <input type="number" id="min_guests" name="min_guests" min="1" value="<?= e($min_guests) ?>">
            </div>
        </div>

        <div class="filter-tools">
            <!-- Facilities dropdown: <details> opens and closes without any JavaScript.
                 The ticked boxes are still sent as facilities[] -->
            <details class="dropdown">
                <summary class="control-small">
                    Facilities<?= count($facilities) > 0 ? ' (' . count($facilities) . ')' : '' ?>
                    <span aria-hidden="true">&#9662;</span>
                </summary>
                <div class="dropdown-panel">
                    <p class="muted">Show halls that have all of these:</p>
                    <?php foreach ($all_facilities as $f): ?>
                        <label>
                            <input type="checkbox" name="facilities[]" value="<?= (int)$f['id'] ?>" <?= in_array($f['id'], $facilities) ? 'checked' : '' ?>>
                            <?= facility_icon($f['name']) ?> <?= e($f['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </details>

            <label for="sort" class="visually-hidden">Sort halls</label>
            <select id="sort" name="sort" class="control-small">
                <option value="newest"     <?= $sort == 'newest'     ? 'selected' : '' ?>>Newest first</option>
                <option value="price_low"  <?= $sort == 'price_low'  ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
                <option value="capacity"   <?= $sort == 'capacity'   ? 'selected' : '' ?>>Biggest capacity</option>
            </select>

            <div class="filter-buttons">
                <a href="index.php" class="btn btn-light btn-small">Clear filters</a>
                <button type="submit" class="btn btn-small">Apply filters</button>
            </div>
        </div>
    </div>
</form>

<p class="results-count">
    <strong><?= count($halls) ?></strong> <?= count($halls) == 1 ? 'hall' : 'halls' ?> found
</p>

<?php if (count($halls) == 0): ?>
    <div class="empty-state">
        <?= icon('hall') ?>
        <h2>No halls match these filters</h2>
        <p>Try a higher price, fewer facilities or another governorate.</p>
        <a class="btn" href="index.php">Show all halls</a>
    </div>
<?php else: ?>
    <section class="cards">
        <?php foreach ($halls as $hall): ?>
            <article class="card">
                <div class="card-image">
                    <img src="<?= $hall['image'] ? 'uploads/' . e($hall['image']) : 'img/placeholder.svg' ?>" alt="" loading="lazy" width="400" height="300">
                    <span class="price-badge"><?= number_format($hall['price'], 3) ?> BHD <small>per slot</small></span>
                </div>
                <div class="card-body">
                    <span class="badge badge-venue"><?= e($hall['venue_type']) ?></span>
                    <!-- The link covers the whole card (see .card-link in style.css) -->
                    <h2><a class="card-link" href="hall.php?id=<?= (int)$hall['id'] ?>"><?= e($hall['name']) ?></a></h2>
                    <p class="meta"><?= icon('location') ?> <?= e($hall['area']) ?>, <?= e($hall['governorate']) ?></p>
                    <p class="meta"><?= icon('people') ?> Up to <?= (int)$hall['capacity'] ?> guests</p>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
