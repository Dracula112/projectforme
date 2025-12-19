<?php
session_start();
include 'connect.php';

// Simple checkout handler: GET -> show form, POST -> create order from cart_items
if(!isset($conn) || $conn->connect_error){
    die('DB connection failed: '.($conn->connect_error ?? 'unknown'));
}

$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : null;
$user_id = null;
$sid = session_id();

// get user_id and display name if available
$isLoggedIn = !empty($user_email);
$userName = '';
if($isLoggedIn){
    $suid = $conn->prepare('SELECT id, first_name FROM users WHERE email=? LIMIT 1');
    if($suid){
        $suid->bind_param('s',$user_email);
        $suid->execute();
        $suid->store_result();
        if($suid->num_rows>0){
            $suid->bind_result($user_id, $userName);
            $suid->fetch();
        }
        $suid->close();
    }
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if(!$name || !$address || !$city || !$phone){
        $error = 'Please provide name, address, city and phone.';
    } else {
        // Fetch cart items for this user/session
        if($user_id){
            $q = $conn->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id=?');
            $q->bind_param('i', $user_id);
        } else {
            $q = $conn->prepare('SELECT product_id, quantity FROM cart_items WHERE session_id=?');
            $q->bind_param('s', $sid);
        }
        $q->execute();
        $q->bind_result($pid, $pqty);
        $cart = [];
        while($q->fetch()){
            $cart[] = ['product_id'=>$pid, 'quantity'=>$pqty];
        }
        $q->close();

        if(empty($cart)){
            $error = 'Your cart is empty.';
        } else {
            // Create orders and order_items tables if missing
            $conn->query("CREATE TABLE IF NOT EXISTS orders (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED,
                session_id VARCHAR(128),
                shipping_name VARCHAR(255) NOT NULL,
                shipping_address TEXT NOT NULL,
                shipping_city VARCHAR(128) NOT NULL,
                shipping_zip VARCHAR(32),
                shipping_phone VARCHAR(64) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_user_id (user_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $conn->query("CREATE TABLE IF NOT EXISTS order_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                title VARCHAR(255),
                quantity INT NOT NULL DEFAULT 1,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");


            $total = 0.0;
            $items = [];
            $pstmt = $conn->prepare('SELECT title, price FROM products WHERE id = ? LIMIT 1');
            foreach($cart as $c){
                $pstmt->bind_param('i', $c['product_id']);
                $pstmt->execute();
               
                $pstmt->store_result();
                $pstmt->bind_result($ptitle, $pprice);
                if($pstmt->num_rows > 0 && $pstmt->fetch()){
                    $qty = (int)$c['quantity'];
                    $subtotal = $pprice * $qty;
                    $items[] = ['product_id'=>$c['product_id'],'title'=>$ptitle,'quantity'=>$qty,'price'=>$pprice,'subtotal'=>$subtotal];
                    $total += $subtotal;
                }
                
                $pstmt->free_result();
            }
            $pstmt->close();

            if(empty($items)){
                $error = 'Could not resolve products for your cart.';
            } else {
                
                $conn->begin_transaction();
                try{
                    $status = 'pending';
                    $ins = $conn->prepare('INSERT INTO orders (user_id, session_id, shipping_name, shipping_address, shipping_city, shipping_zip, shipping_phone, status, total) VALUES (?,?,?,?,?,?,?,?,?)');
                    $ins->bind_param('isssssssd', $user_id, $sid, $name, $address, $city, $zip, $phone, $status, $total);
                    $ins->execute();
                    $order_id = $conn->insert_id;
                    $ins->close();

                    $oi = $conn->prepare('INSERT INTO order_items (order_id, product_id, title, quantity, price, subtotal) VALUES (?,?,?,?,?,?)');
                    foreach($items as $it){
                        $oi->bind_param('iisiid', $order_id, $it['product_id'], $it['title'], $it['quantity'], $it['price'], $it['subtotal']);
                        $oi->execute();
                    }
                    $oi->close();

                   
                    if($user_id){
                        $d = $conn->prepare('DELETE FROM cart_items WHERE user_id=?');
                        $d->bind_param('i',$user_id);
                    } else {
                        $d = $conn->prepare('DELETE FROM cart_items WHERE session_id=?');
                        $d->bind_param('s',$sid);
                    }
                    $d->execute();
                    $d->close();

                    $conn->commit();
                  
                    header('Content-Type: text/html; charset=utf-8');
                    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Order Confirmed</title><style>body{font-family:Inter,system-ui,Arial;background:#0b0c0d;color:#fff;padding:28px} .wrap{max-width:900px;margin:24px auto} .card{background:linear-gradient(180deg,#0e0f10,#131415);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.04)}</style></head><body><div class=\"wrap\"><div class=\"card\"><h2>Thank you — order placed</h2><p>Your order #".htmlspecialchars($order_id)." has been placed.</p><p><strong>Total:</strong> NPR ".number_format($total,2)."</p><p><a href=\"home.php\">Continue shopping</a></p></div></div></body></html>";
                    exit;
                } catch(Exception $e){
                    $conn->rollback();
                    $error = 'Failed to place order: ' . $e->getMessage();
                }
            }
        }
    }
}


header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Checkout — Jazz Music</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>body{font-family:Inter,system-ui,Arial;background:#0d0e10;color:#fff;padding:24px} .wrap{max-width:900px;margin:24px auto} .card{background:linear-gradient(180deg,#0e0f10,#131415);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.04)} label{display:block;margin-top:10px;color:#9aa1a6} input,textarea{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:#fff}</style>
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
            </nav>
            <div>
                <?php if($isLoggedIn): ?>
                    <a href="logout.php" style="color:#d4a862;text-decoration:none;font-weight:700">Logout</a>
                <?php else: ?>
                    <a href="index.php" style="color:#9aa1a6;text-decoration:none;font-weight:700">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <h2>Checkout</h2>
  <div class="card">
    <?php if(!empty(
$error ?? '')): ?>
      <div style="background:#4a1f0a;padding:10px;border-radius:8px;color:#ffd8b0;margin-bottom:12px"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post">
      <label>Full name<input type="text" name="name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"></label>
      <label>Address<textarea name="address"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea></label>
      <label>City<input type="text" name="city" value="<?php echo isset($city) ? htmlspecialchars($city) : ''; ?>"></label>
      <label>Postal / ZIP<input type="text" name="zip" value="<?php echo isset($zip) ? htmlspecialchars($zip) : ''; ?>"></label>
      <label>Phone<input type="text" name="phone" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>"></label>
      <div style="margin-top:12px;display:flex;gap:8px">
        <button class="btn" style="background:#d4a862;color:#0b0c0d;padding:10px 14px;border-radius:8px;border:0;font-weight:800">Place Order</button>
        <a href="cart.php" style="padding:10px 14px;border-radius:8px;background:transparent;border:1px solid rgba(255,255,255,0.06);text-decoration:none;color:#fff">Back to cart</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>

