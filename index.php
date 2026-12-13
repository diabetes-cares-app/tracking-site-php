<?php
require 'db.php';
$shipment = null;
$history = [];
$error = '';

if (!empty($_GET['tracking_number'])) {
    $code = trim($_GET['tracking_number']);
    
    $stmt = $pdo->prepare("SELECT * FROM shipments WHERE tracking_number = ?");
    $stmt->execute([$code]);
    $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($shipment) {
        $histStmt = $pdo->prepare("SELECT * FROM tracking_history WHERE shipment_id = ? ORDER BY updated_at DESC");
        $histStmt->execute([$shipment['id']]);
        $history = $histStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "No package found with tracking number: " . htmlspecialchars($code);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Your Package</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f6f8; margin: 0; padding: 2rem; color: #1f2937; }
        .container { max-width: 650px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        form { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; }
        input { flex: 1; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem; }
        button { padding: 0.75rem 1.5rem; background: #2563eb; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        button:hover { background: #1d4ed8; }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; background: #dbeafe; color: #1e40af; border-radius: 999px; font-weight: 600; font-size: 0.875rem; }
        .timeline { border-left: 2px solid #2563eb; margin-top: 1.5rem; padding-left: 1.25rem; }
        .event { margin-bottom: 1.25rem; }
        .event small { color: #64748b; display: block; }
        .error { color: #dc2626; background: #fee2e2; padding: 0.75rem; border-radius: 6px; }
    </style>
</head>
<body>
<div class="container">
    <h2>Track Your Delivery</h2>
    <form method="GET">
        <input type="text" name="tracking_number" placeholder="Enter Tracking Number (e.g., TRK-1001)" value="<?= htmlspecialchars($_GET['tracking_number'] ?? '') ?>" required>
        <button type="submit">Track</button>
    </form>

    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($shipment): ?>
        <div>
            <p><strong>Tracking ID:</strong> <?= htmlspecialchars($shipment['tracking_number']) ?> <span class="badge"><?= htmlspecialchars($shipment['current_status']) ?></span></p>
            <p><strong>Route:</strong> <?= htmlspecialchars($shipment['origin']) ?> &rarr; <?= htmlspecialchars($shipment['destination']) ?></p>
            <p><strong>Receiver:</strong> <?= htmlspecialchars($shipment['receiver_name']) ?></p>
        </div>

        <h3>Shipment History</h3>
        <div class="timeline">
            <?php foreach ($history as $item): ?>
                <div class="event">
                    <strong><?= htmlspecialchars($item['location']) ?></strong> — <?= htmlspecialchars($item['status_note']) ?>
                    <small><?= date('M d, Y h:i A', strtotime($item['updated_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
