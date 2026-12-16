<?php
// owner/hall_form.php - Add a new hall, or edit one (hall_form.php?id=3)
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['owner']);

$owner_id     = $_SESSION['user_id'];
$governorates = ['Capital', 'Muharraq', 'Northern', 'Southern'];

// Lists for the checkboxes (fixed queries with no user input)
$all_facilities = $conn->query("SELECT * FROM facilities ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$all_occasions  = $conn->query("SELECT * FROM occasion_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Ids of the facilities and occasions that exist, used to check the ticked boxes
$facility_ids = [];
foreach ($all_facilities as $f) {
    $facility_ids[] = $f['id'];
}
$occasion_ids = [];
foreach ($all_occasions as $o) {
    $occasion_ids[] = $o['id'];
}

// Empty values for a new hall
$hall = false;
$name = $governorate = $area = $capacity = $price = $description = "";
$venue_type = 'Events Hall';
$phone = $map_url = "";
$facilities = [];
$occasions  = [];
$message    = "";

// ---------- Edit mode: load the hall (only if it belongs to this owner) ----------
$editing = isset($_GET['id']);
if ($editing) {
    $id = $_GET['id'];
    if (ctype_digit($id)) {
        $stmt = $conn->prepare("SELECT * FROM halls WHERE id = ? AND owner_id = ?");
        $stmt->execute([$id, $owner_id]);
        $hall = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$hall) {
        $page_title = "Hall not found";
        include '../includes/header.php';
        echo '<h1>Hall not found</h1>';
        echo '<p>This hall does not exist or it is not yours. <a href="dashboard.php">Back to my halls</a></p>';
        include '../includes/footer.php';
        exit;
    }

    // Fill the form with the saved values
    $name        = $hall['name'];
    $governorate = $hall['governorate'];
    $area        = $hall['area'];
    $capacity    = $hall['capacity'];
    $price       = $hall['price'];
    $description = $hall['description'];
    $venue_type  = $hall['venue_type'];
    $phone       = $hall['phone'] ?? '';
    $map_url     = $hall['map_url'] ?? '';

    $stmt = $conn->prepare("SELECT facility_id FROM hall_facilities WHERE hall_id = ?");
    $stmt->execute([$hall['id']]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $facilities[] = $row['facility_id'];
    }

    $stmt = $conn->prepare("SELECT occasion_id FROM hall_occasions WHERE hall_id = ?");
    $stmt->execute([$hall['id']]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $occasions[] = $row['occasion_id'];
    }
}

// ---------- Save the form (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $governorate = $_POST['governorate'] ?? '';
    $area        = trim($_POST['area'] ?? '');
    $capacity    = trim($_POST['capacity'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $venue_type  = $_POST['venue_type'] ?? '';
    $phone       = trim($_POST['phone'] ?? '');
    $map_url     = trim($_POST['map_url'] ?? '');
    $facilities  = $_POST['facilities'] ?? [];
    $occasions   = $_POST['occasions'] ?? [];
    if (!is_array($facilities)) { $facilities = []; }
    if (!is_array($occasions))  { $occasions = []; }

    // Validation
    $flag = true;
    if (empty($name) || strlen($name) > 100) {
        $flag = false;
        $message .= "Hall name is required (at most 100 characters).<br/>";
    }
    if (!in_array($governorate, $governorates)) {
        $flag = false;
        $message .= "Please choose a governorate.<br/>";
    }
    if (!in_array($venue_type, $venue_types)) {
        $flag = false;
        $message .= "Please choose a venue type.<br/>";
    }
    if (empty($area) || strlen($area) > 100) {
        $flag = false;
        $message .= "Area is required (at most 100 characters).<br/>";
    }
    if (!ctype_digit($capacity) || $capacity < 1 || $capacity > 10000) {
        $flag = false;
        $message .= "Capacity must be a whole number between 1 and 10000.<br/>";
    }
    // Price in BHD with up to 3 decimals, e.g. 250 or 250.500
    if (!preg_match('/^[0-9]{1,7}(\.[0-9]{1,3})?$/', $price) || $price <= 0) {
        $flag = false;
        $message .= "Price must be a positive amount in BHD with up to 3 decimals.<br/>";
    }
    // Phone (optional): a Bahrain number with 8 digits, optionally starting
    // with +973 or 973. Spaces are allowed. It is saved as +973 1234 5678.
    if ($phone != '') {
        $digits = str_replace(' ', '', $phone);
        if (preg_match('/^(\+973|973)?([0-9]{8})$/', $digits, $match)) {
            $phone = '+973 ' . substr($match[2], 0, 4) . ' ' . substr($match[2], 4);
        } else {
            $flag = false;
            $message .= "Phone must be a Bahrain number with 8 digits, e.g. 1712 3456 or +973 1712 3456.<br/>";
        }
    }
    // Google Maps link (optional): must be a real link to Google Maps
    if ($map_url != '') {
        $parts = parse_url($map_url);
        $host  = strtolower($parts['host'] ?? '');
        $path  = $parts['path'] ?? '';
        $ok = filter_var($map_url, FILTER_VALIDATE_URL)
              && strlen($map_url) <= 500
              && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'])
              && (in_array($host, ['maps.app.goo.gl', 'goo.gl', 'maps.google.com'])
                  || ($host == 'www.google.com' && strpos($path, '/maps') === 0));
        if (!$ok) {
            $flag = false;
            $message .= "Please paste a Google Maps link.<br/>";
        }
    }
    if (mb_strlen($description) > 2000) {
        $flag = false;
        $message .= "Description must be at most 2000 characters.<br/>";
    }
    // Every ticked box must be a real facility / occasion
    foreach ($facilities as $f) {
        if (!in_array($f, $facility_ids)) {
            $flag = false;
            $message .= "Unknown facility selected.<br/>";
            break;
        }
    }
    if (count($occasions) == 0) {
        $flag = false;
        $message .= "Choose at least one occasion.<br/>";
    }
    foreach ($occasions as $o) {
        if (!in_array($o, $occasion_ids)) {
            $flag = false;
            $message .= "Unknown occasion selected.<br/>";
            break;
        }
    }

    // ----- Picture upload checks -----
    // Optional when editing, required when adding a new hall.
    $new_image = null;
    $file = $_FILES['image'] ?? null;
    $has_file = $file && $file['error'] != UPLOAD_ERR_NO_FILE;

    if (!$has_file && !$editing) {
        $flag = false;
        $message .= "Please choose a picture of the hall.<br/>";
    }
    if ($has_file) {
        if ($file['error'] != UPLOAD_ERR_OK) {
            $flag = false;
            $message .= "The picture could not be uploaded. Please try again.<br/>";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $flag = false;
            $message .= "The picture must be 2 MB or smaller.<br/>";
        } else {
            // getimagesize() reads the file itself, so a renamed non-image file is refused
            $info = getimagesize($file['tmp_name']);
            $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
            if ($info === false || !isset($allowed[$info[2]])) {
                $flag = false;
                $message .= "The picture must be a JPG, PNG or WEBP image.<br/>";
            } else {
                // A new random name, so users cannot choose the file name
                $new_image = uniqid('hall_') . '.' . $allowed[$info[2]];
            }
        }
    }

    if ($flag) {
        // Move the picture into uploads/ only after all checks passed
        if ($new_image) {
            if (!move_uploaded_file($file['tmp_name'], '../uploads/' . $new_image)) {
                $flag = false;
                $message .= "The picture could not be saved. Please try again.<br/>";
            }
        }
    }

    if ($flag) {
        if ($editing) {
            // A rejected hall goes back to "pending" so the admin reviews it again
            $status = $hall['status'] == 'rejected' ? 'pending' : $hall['status'];
            $image  = $new_image ? $new_image : $hall['image'];

            $stmt = $conn->prepare("UPDATE halls SET name = ?, governorate = ?, area = ?, venue_type = ?, capacity = ?, price = ?,
                                    phone = ?, map_url = ?, description = ?, image = ?, status = ?
                                    WHERE id = ? AND owner_id = ?");
            $stmt->execute([$name, $governorate, $area, $venue_type, $capacity, $price, $phone ?: null, $map_url ?: null, $description, $image, $status, $hall['id'], $owner_id]);
            $hall_id = $hall['id'];

            // Delete the old picture file when it was replaced
            if ($new_image && $hall['image'] && file_exists('../uploads/' . $hall['image'])) {
                unlink('../uploads/' . $hall['image']);
            }
            set_flash($status == 'pending' && $hall['status'] == 'rejected'
                ? "Hall updated and sent to the admin for review again."
                : "Hall updated.");
        } else {
            // New halls start as "pending" until an admin approves them
            $stmt = $conn->prepare("INSERT INTO halls (owner_id, name, governorate, area, venue_type, capacity, price, phone, map_url, description, image, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$owner_id, $name, $governorate, $area, $venue_type, $capacity, $price, $phone ?: null, $map_url ?: null, $description, $new_image]);
            $hall_id = $conn->lastInsertId();
            set_flash("Hall added. It will appear on the website after an admin approves it.");
        }

        // Rewrite the facilities and occasions of this hall:
        // delete the old rows, then insert the ticked ones
        $stmt = $conn->prepare("DELETE FROM hall_facilities WHERE hall_id = ?");
        $stmt->execute([$hall_id]);
        $stmt = $conn->prepare("INSERT INTO hall_facilities (hall_id, facility_id) VALUES (?, ?)");
        foreach (array_unique($facilities) as $f) {
            $stmt->execute([$hall_id, $f]);
        }

        $stmt = $conn->prepare("DELETE FROM hall_occasions WHERE hall_id = ?");
        $stmt->execute([$hall_id]);
        $stmt = $conn->prepare("INSERT INTO hall_occasions (hall_id, occasion_id) VALUES (?, ?)");
        foreach (array_unique($occasions) as $o) {
            $stmt->execute([$hall_id, $o]);
        }

        header("Location: dashboard.php");
        exit;
    }
}

$page_title = $editing ? "Edit hall" : "Add a hall";
include '../includes/header.php';
?>
<section class="form-box wide">
    <h1><?= $editing ? 'Edit ' . e($hall['name']) : 'Add a new hall' ?></h1>

    <?php if ($editing && $hall['status'] == 'rejected'): ?>
        <div class="alert alert-warning">This hall was rejected by the admin. After you save your changes it will be reviewed again.</div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="alert alert-error"><?= $message ?></div>
    <?php endif; ?>

    <!-- enctype is needed to upload a file -->
    <form method="POST" action="" enctype="multipart/form-data" class="validate-form" novalidate>
        <label for="name">Hall name</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>

        <label for="governorate">Governorate</label>
        <select id="governorate" name="governorate" required>
            <option value="">-- Choose --</option>
            <?php foreach ($governorates as $g): ?>
                <option value="<?= $g ?>" <?= $governorate == $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>

        <label for="area">Area (e.g. Riffa, Saar, Juffair)</label>
        <input type="text" id="area" name="area" value="<?= e($area) ?>" maxlength="100" required>

        <label for="venue_type">Venue type</label>
        <select id="venue_type" name="venue_type" required>
            <?php foreach ($venue_types as $t): ?>
                <option value="<?= $t ?>" <?= $venue_type == $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>

        <label for="capacity">Capacity (number of guests)</label>
        <input type="number" id="capacity" name="capacity" value="<?= e($capacity) ?>" min="1" max="10000" required>

        <label for="price">Price per slot, Morning or Evening (BHD). A full day costs 1.5 &times; this price.</label>
        <input type="number" id="price" name="price" value="<?= e($price) ?>" min="0.001" step="0.001" required>

        <label for="phone">Hall phone (optional)</label>
        <input type="tel" id="phone" name="phone" value="<?= e($phone) ?>" maxlength="20" placeholder="+973 1712 3456">

        <label for="map_url">Google Maps link (optional)</label>
        <input type="url" id="map_url" name="map_url" value="<?= e($map_url) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="2000"><?= e($description) ?></textarea>

        <label>Facilities</label>
        <div class="check-list">
            <?php foreach ($all_facilities as $f): ?>
                <label>
                    <input type="checkbox" name="facilities[]" value="<?= (int)$f['id'] ?>" <?= in_array($f['id'], $facilities) ? 'checked' : '' ?>>
                    <?= e($f['name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <label>Suitable occasions (choose at least one)</label>
        <div class="check-list" data-required-group="occasions">
            <?php foreach ($all_occasions as $o): ?>
                <label>
                    <input type="checkbox" name="occasions[]" value="<?= (int)$o['id'] ?>" <?= in_array($o['id'], $occasions) ? 'checked' : '' ?>>
                    <?= e($o['name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <label for="image">Picture (JPG, PNG or WEBP, max 2 MB)<?= $editing ? ' - leave empty to keep the current one' : '' ?></label>
        <?php if ($editing && $hall['image']): ?>
            <img class="current-image" src="../uploads/<?= e($hall['image']) ?>" alt="Current picture">
        <?php endif; ?>
        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-max-size="2097152" <?= $editing ? '' : 'required' ?>>

        <button type="submit" class="btn"><?= $editing ? 'Save changes' : 'Add hall' ?></button>
    </form>
    <p><a href="dashboard.php">&larr; Back to my halls</a></p>
</section>
<?php include '../includes/footer.php'; ?>
