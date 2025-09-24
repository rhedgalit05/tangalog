<?php
$clientKey = $_GET['client_key'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Pay Tuition - PayMongo</title>
  <script src="https://js.paymongo.com/v1/paymongo.js"></script>
</head>
<body>
  <h2>Redirecting to PayMongo Secure Payment...</h2>
  <script>
    PayMongo.redirectToCheckout("<?= htmlspecialchars($clientKey) ?>");
  </script>
</body>
</html>
