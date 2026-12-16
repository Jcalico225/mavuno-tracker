<?php
// success.php - shows a saved harvest record
require 'config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: index.html'); exit; }

$stmt = $conn->prepare("SELECT * FROM harvests WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$harvest = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$harvest) { http_response_code(404); exit('Record not found.'); }

$stmt = $conn->prepare("SELECT * FROM produce_items WHERE harvest_id = ? ORDER BY id");
$stmt->bind_param('i', $id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$grand = 0;
foreach ($items as $it) { $grand += $it['quantity'] * $it['price_per_unit']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Record saved | Mavuno Tracker</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header><h1>Mavuno Tracker</h1><p>Your harvest has been recorded</p></header>
  <main>
    <div class="notice ok">
      <h2>Record #<?= h($harvest['id']) ?> saved successfully</h2>
      <p><strong>Farmer:</strong> <?= h($harvest['farmer_name']) ?><br>
         <strong>Phone:</strong> <?= h($harvest['phone'] ?? 'Not given') ?><br>
         <strong>Plot:</strong> <?= h($harvest['plot_name']) ?><br>
         <strong>Harvest date:</strong> <?= h(date('j F Y', strtotime($harvest['harvest_date']))) ?></p>
      <?php if (!empty($harvest['notes'])): ?>
        <p><strong>Notes:</strong> <?= nl2br(h($harvest['notes'])) ?></p>
      <?php endif; ?>
    </div>

    <div class="table-wrap">
      <table class="summary">
        <tr>
          <th>#</th><th>Produce</th><th>Quantity</th><th>Unit</th>
          <th>Price (KES)</th><th>Grade</th><th>Organic</th><th>Line total (KES)</th>
        </tr>
        <?php foreach ($items as $i => $it): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= h($it['produce_type']) ?></td>
          <td class="num"><?= h(number_format($it['quantity'], 2)) ?></td>
          <td><?= h($it['unit']) ?></td>
          <td class="num"><?= h(number_format($it['price_per_unit'], 2)) ?></td>
          <td><?= h($it['quality_grade']) ?></td>
          <td><?= $it['is_organic'] ? 'Yes' : 'No' ?></td>
          <td class="num"><?= h(number_format($it['quantity'] * $it['price_per_unit'], 2)) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>

    <p class="grand-total">Estimated total value: <strong>KES <?= h(number_format($grand, 2)) ?></strong></p>
    <a class="btn-link" href="index.html">Record another harvest</a>
  </main>
</body>
</html>