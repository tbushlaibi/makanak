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
<section class="hero">
    <h1>Find the right hall in Bahrain</h1>
    <p>Compare halls for weddings, condolences, graduations and family gatherings, then book online.</p>
</section>
<?php show_flash(); ?>

<form method="GET" action="" class="filter-bar">
    <input type="text" name="search" placeholder="Hall name or area" value="<?= e($search) ?>">
    <select name="governorate">
        <option value="">All governorates</option>
        <?php foreach (['Capital', 'Muharraq', 'Northern', 'Southern'] as $g): ?>
            <option value="<?= $g ?>" <?= $governorate == $g ? 'selected' : '' ?>><?= $g ?></option>
        <?php endforeach; ?>
    </select>
    <select name="occasion">
        <option value="">Any occasion</option>
        <?php foreach ($all_occasions as $o): ?>
            <option value="<?= (int)$o['id'] ?>" <?= $occasion == $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="venue_type">
        <option value="">Any venue type</option>
        <?php foreach ($venue_types as $t): ?>
            <option value="<?= $t ?>" <?= $venue_type == $t ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="max_price" placeholder="Max price (BHD)" min="0" value="<?= e($max_price) ?>">
    <input type="number" name="min_guests" placeholder="Number of guests" min="1" value="<?= e($min_guests) ?>">
    <select name="sort">
        <option value="newest"     <?= $sort == 'newest'     ? 'selected' : '' ?>>Newest first</option>
        <option value="price_low"  <?= $sort == 'price_low'  ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
        <option value="capacity"   <?= $sort == 'capacity'   ? 'selected' : '' ?>>Biggest capacity</option>
    </select>

    <div class="check-list">
        <strong>Facilities:</strong>
        <?php foreach ($all_facilities as $f): ?>
            <label>
                <input type="checkbox" name="facilities[]" value="<?= (int)$f['id'] ?>" <?= in_array($f['id'], $facilities) ? 'checked' : '' ?>>
                <?= e($f['name']) ?>
            </label>
        <?php endforeach; ?>
    </div>

    <button type="submit" class="btn">Search</button>
    <a href="index.php" class="btn btn-light">Clear filters</a>
</form>

<p class="results-count">
    <?= count($halls) ?> <?= count($halls) == 1 ? 'hall' : 'halls' ?> found
</p>

<section class="cards">
    <?php if (count($halls) == 0): ?>
        <p>No halls match your search. Try removing some filters.</p>
    <?php endif; ?>

    <?php foreach ($halls as $hall): ?>
        <article class="card">
            <img src="<?= $hall['image'] ? 'uploads/' . e($hall['image']) : 'img/placeholder.svg' ?>" alt="<?= e($hall['name']) ?>">
            <div class="card-body">
                <span class="badge badge-venue"><?= e($hall['venue_type']) ?></span>
                <h2><?= e($hall['name']) ?></h2>
                <p class="muted"><?= e($hall['area']) ?>, <?= e($hall['governorate']) ?></p>
                <p>Up to <?= (int)$hall['capacity'] ?> guests</p>
                <p class="price"><?= number_format($hall['price'], 3) ?> BHD</p>
                <a class="btn" href="hall.php?id=<?= (int)$hall['id'] ?>">View details</a>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php include 'includes/footer.php'; ?>
