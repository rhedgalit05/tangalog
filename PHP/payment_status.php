<?php
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$id]);
$payment = $stmt->fetch();

echo "<h4>Payment Status</h4>";
echo "<p>Method: {$payment['payment_method']}</p>";
echo "<p>Status: {$payment['status']}</p>";

if ($payment['status'] === 'queued') {
    echo "<p>You are currently <strong>#{$payment['queue_position']}</strong> in line.</p>";
}

if ($payment['status'] === 'completed') {
    echo "<p>✅ Payment completed. You are now fully enrolled.</p>";
}
