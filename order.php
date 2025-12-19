<?php
session_start();
include 'connect.php';

// Require login
$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : null;
if(!$user_email){
    header('Location: index.php');
    exit;
}

$user_id = null;
$s = $conn->prepare('SELECT id, first_name FROM users WHERE email=? LIMIT 1');
if($s){
    $s->bind_param('s', $user_email);
    $s->execute();
    $s->store_result();
    if($s->num_rows>0){
        $s->bind_result($user_id, $first_name);
        $s->fetch();
    }
    $s->close();
}

if(!$user_id){
    echo "<p>Unable to identify user.</p>";
    exit;
}

// Fetch orders for this user
$orders = [];
$oq = $conn->prepare('SELECT id, total, created_at, status FROM orders WHERE user_id=? ORDER BY created_at DESC');
if($oq){
    $oq->bind_param('i', $user_id);
  $oq->execute();
  $oq->bind_result($oid, $ototal, $odate, $ostatus);
  while($oq->fetch()){
    $orders[] = ['id'=>$oid, 'total'=>$ototal, 'created_at'=>$odate, 'status'=>$ostatus];
    }
    $oq->close();
}

$order_count = count($orders);

// Helper to fetch items for an order
function get_order_items($conn, $order_id){
    $items = [];
    $stmt = $conn->prepare('SELECT product_id, title, quantity, price, subtotal FROM order_items WHERE order_id=?');
    if($stmt){
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $stmt->bind_result($pid, $title, $qty, $price, $subtotal);
        while($stmt->fetch()){
            $items[] = ['product_id'=>$pid,'title'=>$title,'quantity'=>$qty,'price'=>$price,'subtotal'=>$subtotal];
        }
        $stmt->close();
    }
    return $items;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>My Orders — Jazz Music</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body{font-family:Inter,system-ui,Arial;background:#0d0e10;color:#fff;padding:24px}
    .wrap{max-width:960px;margin:24px auto}
    .card{background:linear-gradient(180deg,#0e0f10,#131415);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.04)}
    .order{border:1px solid rgba(255,255,255,0.03);padding:12px;border-radius:10px;margin-bottom:12px}
    .muted{color:#9aa1a6}
    .status{display:inline-block;padding:6px 8px;border-radius:6px;font-weight:700;text-transform:capitalize}
    .status.pending{background:#3b2b1b;color:#ffd8b0}
    .status.shipped{background:#173d1f;color:#b7f0c6}
    .status.cancelled{background:#4a1f1f;color:#ffd0d0}
    .orders-badge{background:#d4a862;color:#0b0c0d;padding:4px 8px;border-radius:999px;font-weight:800;margin-left:6px}
    table{width:100%;border-collapse:collapse;margin-top:8px}
    th,td{padding:8px;border-bottom:1px solid rgba(255,255,255,0.03);text-align:left}
  </style>
</head>
<body>
<div class="wrap">
  <header style="margin-bottom:18px">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px">
      <div style="display:flex;align-items:center;gap:12px">
        <img src="oppo.png" alt="Jazz Music" style="width:48px;height:48px;border-radius:8px">
        <div>
          <div style="font-weight:800">Jazz Music</div>
          <div style="font-size:12px;color:#9aa1a6">Audio Excellence</div>
        </div>
      </div>
      <nav style="display:flex;gap:12px;align-items:center">
        <a href="home.php" style="color:#9aa1a6;text-decoration:none">Home</a>
        <a href="about.php" style="color:#9aa1a6;text-decoration:none">About</a>
        <a href="cart.php" style="color:#9aa1a6;text-decoration:none">Cart</a>
        <a href="order.php" style="color:#d4a862;text-decoration:none;font-weight:700">My Orders <span class="orders-badge"><?php echo $order_count; ?></span></a>
      </nav>
      <div>
        <a href="logout.php" style="color:#d4a862;text-decoration:none;font-weight:700">Logout</a>
      </div>
    </div>
  </header>

  <h2>My Orders</h2>

  <div class="card">
    <?php if(empty($orders)): ?>
      <div class="order">
        <div class="muted">You have no orders yet.</div>
        <div style="margin-top:8px"><a href="home.php" style="color:#d4a862;text-decoration:none">Continue shopping</a></div>
      </div>
    <?php else: ?>
      <?php foreach($orders as $o): ?>
        <div class="order">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <div>
              <div style="font-weight:800">Order #<?php echo htmlspecialchars($o['id']); ?></div>
              <div class="muted">Placed on <?php echo htmlspecialchars($o['created_at']); ?></div>
            </div>
            <div style="text-align:right">
              <?php $st = isset($o['status']) ? htmlspecialchars($o['status']) : 'pending'; ?>
              <div class="status"><?php echo ucfirst($st); ?></div>
              <div class="muted">Total: NPR <?php echo number_format($o['total'],2); ?></div>
            </div>
          </div>

          <?php $items = get_order_items($conn, $o['id']); ?>
          <?php if(!empty($items)): ?>
            <table>
              <thead>
                <tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
              </thead>
              <tbody>
                <?php foreach($items as $it): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($it['title']); ?></td>
                    <td><?php echo (int)$it['quantity']; ?></td>
                    <td>NPR <?php echo number_format($it['price'],2); ?></td>
                    <td>NPR <?php echo number_format($it['subtotal'],2); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div style="margin-top:8px" class="muted">No items found for this order.</div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
