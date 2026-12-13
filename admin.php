<?php
require 'db.php';
$message = '';

// Create a new shipment
if (isset($_POST['create_shipment'])) {
    $tracking_number = 'TRK-' . strtoupper(substr(uniqid(), -6));
    $stmt = $pdo->prepare("INSERT INTO shipments (tracking_number, sender_name, receiver_name, origin, destination, current_status) VALUES (?, ?, ?, ?, ?, 'In Transit')");
    $stmt->execute([
        $tracking_number,
        $_POST['sender_name'],
        $_POST['receiver_name'],
        $_POST['origin'],
        $_POST['destination']
    ]);

    $shipment_id = $pdo->lastInsertId();
    $hist = $pdo->prepare("INSERT INTO tracking_history (shipment_id, location, status_note) VALUES (?, ?, ?)");
    $hist->execute([$shipment_id, $_POST['origin'], 'Package received at origin facility']);

    $message = "Shipment created! Tracking Number: <strong>$tracking_number</strong>";
}

// Add a tracking checkpoint update
if (isset($_POST['add_update'])) {
    $stmt = $pdo->prepare("SELECT id FROM shipments WHERE tracking_number = ?");
    $stmt->execute([trim($_POST['tracking_number'])]);
    $shipment = $stmt->fetch();

    if ($shipment) {
        $pdo->prepare("UPDATE shipments SET current_status = ? WHERE id = ?")
            ->execute([$_POST['status'], $shipment['id']]);

        $pdo->prepare("INSERT INTO tracking_history (shipment_id, location, status_note) VALUES (?, ?, ?)")
            ->execute([$shipment['id'], $_POST['location'], $_POST['status_note']]);

        $message = "Updated tracking for <strong>" . htmlspecialchars($_POST['tracking_number']) . "</strong>";
    } else {
        $message = "Tracking number not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Courier Admin Panel</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f6f8; padding: 2rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; max-width: 900px; margin: 0 auto; }
        .card { background: #fff; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        input, select, button { width: 100%; padding: 0.65rem; margin-bottom: 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        button { background: #0f172a; color: #fff; border: none; font-weight: 600; cursor: pointer; }
        .msg { max-width: 900px; margin: 0 auto 1rem; padding: 1rem; background: #dcfce7; color: #166534; border-radius: 6px; }
    </style>
</head>
<body>
<?php if ($message): ?><div class="msg"><?= $message ?></div><?php endif; ?>

<div class="grid">
    <div class="card">
        <h3>Create New Shipment</h3>
        <form method="POST">
            <input type="text" name="sender_name" placeholder="Sender Name" required>
            <input type="text" name="receiver_name" placeholder="Receiver Name" required>
            <input type="text" name="origin" placeholder="Origin City (e.g., Lagos)" required>
            <input type="text" name="destination" placeholder="Destination City (e.g., Benin City)" required>
            <button type="submit" name="create_shipment">Generate Tracking ID</button>
        </form>
    </div>

    <div class="card">
        <h3>Update Shipment Status</h3>
        <form method="POST">
            <input type="text" name="tracking_number" placeholder="Tracking Number (e.g., TRK-A1B2C3)" required>
            <input type="text" name="location" placeholder="Current Location" required>
            <select name="status">
                <option value="In Transit">In Transit</option>
                <option value="Out for Delivery">Out for Delivery</option>
                <option value="Delivered">Delivered</option>
                <option value="On Hold">On Hold</option>
            </select>
            <input type="text" name="status_note" placeholder="Status Note (e.g., Arrived at sorting hub)" required>
            <button type="submit" name="add_update">Add Checkpoint</button>
        </form>
    </div>
</div>
</body>
</html>
