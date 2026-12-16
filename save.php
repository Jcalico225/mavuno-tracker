<?php
// save.php - validates the submitted harvest and saves it to MySQL
require 'config.php';

// Only accept form submissions, not people typing the address directly
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

function show_error_page(array $messages) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Could not save | Mavuno Tracker</title>
      <link rel="stylesheet" href="style.css">
    </head>
    <body>
      <header><h1>Mavuno Tracker</h1><p>Something needs fixing</p></header>
      <main>
        <div class="notice bad">
          <h2>Your record was not saved</h2>
          <ul>
            <?php foreach ($messages as $m): ?>
              <li><?= h($m) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <a class="btn-link" href="javascript:history.back()">Go back and fix</a>
      </main>
    </body>
    </html>
    <?php
    exit;
}

$errors = [];

// ---------- 1. Read and clean the harvest details ----------
$farmer = trim($_POST['farmer_name'] ?? '');
$phone  = trim($_POST['phone'] ?? '');
$plot   = trim($_POST['plot_name'] ?? '');
$date   = trim($_POST['harvest_date'] ?? '');
$notes  = trim($_POST['notes'] ?? '');

if (strlen($farmer) < 2 || strlen($farmer) > 100
    || !preg_match("/^[A-Za-z][A-Za-z\s'.-]*$/", $farmer)) {
    $errors[] = "Enter a valid farmer name (letters, spaces, apostrophes, dots or hyphens).";
}
if ($phone !== '' && !preg_match('/^(07|01)\d{8}$/', $phone)) {
    $errors[] = "The phone number must be 10 digits starting with 07 or 01.";
}
if (!preg_match("/^[A-Za-z0-9\s'-]{1,50}$/", $plot)) {
    $errors[] = "Enter a valid plot name (letters, numbers, spaces or hyphens, up to 50 characters).";
}
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    $errors[] = "Choose a valid harvest date.";
} elseif ($date > date('Y-m-d')) {
    $errors[] = "The harvest date cannot be in the future.";
}
if (strlen($notes) > 500) {
    $errors[] = "Notes must be 500 characters or fewer.";
}

// ---------- 2. Read and clean each produce item ----------
$allowedProduce = ['Maize','Beans','Tomatoes','Potatoes','Milk','Eggs','Kales','Cabbages','Other'];
$allowedUnits   = ['bags','crates','trays','litres','kg'];
$allowedGrades  = ['A','B','C'];

$items = $_POST['items'] ?? [];
$clean = [];

if (!is_array($items) || count($items) === 0) {
    $errors[] = "Add at least one produce item.";
} elseif (count($items) > 30) {
    $errors[] = "A single record can have at most 30 produce items.";
} else {
    $n = 0;
    foreach ($items as $item) {
        $n++;
        if (!is_array($item)) { $errors[] = "Item $n is invalid."; continue; }

        $type  = trim($item['produce_type'] ?? '');
        $qty   = $item['quantity'] ?? '';
        $unit  = trim($item['unit'] ?? '');
        $price = $item['price_per_unit'] ?? '';
        $grade = trim($item['quality_grade'] ?? '');
        $organic = isset($item['is_organic']) ? 1 : 0;

        if (!in_array($type, $allowedProduce, true)) $errors[] = "Item $n: choose valid produce.";
        if (!is_numeric($qty) || $qty <= 0)           $errors[] = "Item $n: quantity must be more than zero.";
        if (!in_array($unit, $allowedUnits, true))    $errors[] = "Item $n: choose a valid unit.";
        if (!is_numeric($price) || $price < 0)        $errors[] = "Item $n: price cannot be negative.";
        if (!in_array($grade, $allowedGrades, true))  $errors[] = "Item $n: choose a quality grade.";

        $clean[] = [
            'type' => $type, 'qty' => (float)$qty, 'unit' => $unit,
            'price' => (float)$price, 'grade' => $grade, 'organic' => $organic
        ];
    }
}

if ($errors) {
    show_error_page($errors);
}

// ---------- 3. Save everything (all or nothing) ----------
try {
    $conn->begin_transaction();

    $phoneVal = ($phone === '') ? null : $phone;
    $notesVal = ($notes === '') ? null : $notes;

    $stmt = $conn->prepare(
        "INSERT INTO harvests (farmer_name, phone, plot_name, harvest_date, notes)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssss', $farmer, $phoneVal, $plot, $date, $notesVal);
    $stmt->execute();
    $harvestId = $conn->insert_id;   // the id MySQL just created
    $stmt->close();

    $stmt = $conn->prepare(
        "INSERT INTO produce_items
           (harvest_id, produce_type, quantity, unit, price_per_unit, quality_grade, is_organic)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('isdsdsi', $harvestId, $type, $qty, $unit, $price, $grade, $organic);
    foreach ($clean as $it) {
        $type = $it['type'];   $qty = $it['qty'];     $unit = $it['unit'];
        $price = $it['price']; $grade = $it['grade']; $organic = $it['organic'];
        $stmt->execute();
    }
    $stmt->close();

    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    error_log($e->getMessage());
    show_error_page(["We could not save your record. Please try again."]);
}

// Redirect so that refreshing the page cannot save the record twice
header('Location: success.php?id=' . $harvestId);
exit;