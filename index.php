<?php
// index.php - Home page: list approved halls with search and filter
include 'includes/connect.php';
include 'includes/auth.php';

// Read filter values from the URL (GET is used for search, as in the lecture)
$search      = trim($_GET['search'] ?? '');
$governorate = $_GET['governorate'] ?? '';
$max_price   = $_GET['max_price'] ?? '';
$min_guests  = $_GET['min_guests'] ?? '';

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
$sql .= " ORDER BY created_at DESC";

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

<form method="GET" action="" class="filter-bar">
    <input type="text" name="search" placeholder="Hall name or area" value="<?= e($search) ?>">
    <select name="governorate">
        <option value="">All governorates</option>
        <?php foreach (['Capital', 'Muharraq', 'Northern', 'Southern'] as $g): ?>
            <option value="<?= $g ?>" <?= $governorate == $g ? 'selected' : '' ?>><?= $g ?></option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="max_price" placeholder="Max price (BHD)" min="0" value="<?= e($max_price) ?>">
    <input type="number" name="min_guests" placeholder="Number of guests" min="1" value="<?= e($min_guests) ?>">
    <button type="submit" class="btn">Search</button>
</form>

<section class="cards">
    <?php if (count($halls) == 0): ?>
        <p>No halls match your search. Try removing some filters.</p>
    <?php endif; ?>

    <?php foreach ($halls as $hall): ?>
        <article class="card">
            <img src="<?= $hall['image'] ? 'uploads/' . e($hall['image']) : 'img/placeholder.svg' ?>" alt="<?= e($hall['name']) ?>">
            <div class="card-body">
                <h2><?= e($hall['name']) ?></h2>
                <p class="muted"><?= e($hall['area']) ?>, <?= e($hall['governorate']) ?></p>
                <p>Up to <?= (int)$hall['capacity'] ?> guests</p>
                <p class="price"><?= number_format($hall['price'], 3) ?> BHD</p>
                <!-- hall.php (details + calendar + booking) is the next page to build -->
                <a class="btn" href="hall.php?id=<?= (int)$hall['id'] ?>">View details</a>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php include 'includes/footer.php'; ?>
