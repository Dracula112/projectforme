<?php
session_start();
include 'connect.php';

// Check if user is logged in
$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : null;
$isLoggedIn = !empty($user_email);
$user_id = null;
$userName = '';
$sid = session_id();

// Get user_id from database if logged in
if($isLoggedIn){
    $suid = $conn->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
    if($suid){
        $suid->bind_param('s',$user_email);
        $suid->execute();
        $suid->store_result();
        if($suid->num_rows>0){
            $suid->bind_result($user_id);
            $suid->fetch();
        }
        $suid->close();
    }
    
    $sfn = $conn->prepare('SELECT first_name FROM users WHERE email=? LIMIT 1');
    if($sfn){
        $sfn->bind_param('s',$user_email);
        $sfn->execute();
        $sfn->store_result();
        if($sfn->num_rows>0){
            $sfn->bind_result($userName);
            $sfn->fetch();
        }
        $sfn->close();
    }
}

// Fetch product catalog from database
$PRODUCTS = [];
$pres = $conn->query('SELECT id, title, price, image FROM products ORDER BY id ASC');
if($pres){
  while($pr = $pres->fetch_assoc()){
    $PRODUCTS[$pr['id']] = [
      'title' => $pr['title'],
      'price' => (float)$pr['price'],
      'image' => $pr['image'] ?? 'placeholder.png'
    ];
  }
}

// Ensure DB connection
if(!isset($conn) || $conn->connect_error){
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'message'=>'DB connection failed: '.($conn->connect_error ?? 'unknown')]);
    exit;
}

// Helper to return JSON and exit
function res($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }

$method = $_SERVER['REQUEST_METHOD'];
if($method === 'POST'){
    $action = $_POST['action'] ?? '';
    $product_id = intval($_POST['id'] ?? 0);
    $qty = intval($_POST['qty'] ?? 1);

    // Upsert cart item
    if($action === 'add'){
        // Validate product
        if(!$product_id || !isset($PRODUCTS[$product_id])){
            res(['success'=>false,'message'=>'Invalid product id']);
        }
        // Find existing cart item
        if($user_id){
            $stmt = $conn->prepare('SELECT id,quantity FROM cart_items WHERE user_id=? AND product_id=? LIMIT 1');
            $stmt->bind_param('ii',$user_id,$product_id);
        } else {
            $stmt = $conn->prepare('SELECT id,quantity FROM cart_items WHERE session_id=? AND product_id=? LIMIT 1');
            $stmt->bind_param('ss',$sid,$product_id);
        }
        $stmt->execute();
        $stmt->store_result();
        $foundId = null; $foundQty = 0;
        if($stmt->num_rows > 0){
            $stmt->bind_result($foundId,$foundQty);
            $stmt->fetch();
        }
        $stmt->close();

        if($foundId){
            $newQty = $foundQty + $qty;
            $u = $conn->prepare('UPDATE cart_items SET quantity=? WHERE id=?');
            $u->bind_param('ii',$newQty,$foundId);
            $u->execute();
            $u->close();
        } else {
            if($user_id){
                $ins = $conn->prepare('INSERT INTO cart_items (user_id,product_id,quantity) VALUES (?,?,?)');
                $ins->bind_param('iii',$user_id,$product_id,$qty);
            } else {
                $ins = $conn->prepare('INSERT INTO cart_items (session_id,product_id,quantity) VALUES (?,?,?)');
                $ins->bind_param('sii',$sid,$product_id,$qty);
            }
            $ins->execute();
            $ins->close();
        }

        // Return total items count
        if($user_id){
            $c = $conn->prepare('SELECT COALESCE(SUM(quantity),0) as c FROM cart_items WHERE user_id=?');
            $c->bind_param('i',$user_id);
        } else {
            $c = $conn->prepare('SELECT COALESCE(SUM(quantity),0) as c FROM cart_items WHERE session_id=?');
            $c->bind_param('s',$sid);
        }
        $c->execute();
        $c->bind_result($count);
        $c->fetch();
        $c->close();
        res(['success'=>true,'message'=>'Added to cart','count'=>intval($count)]);
    }

    if($action === 'remove'){
        $id = intval($_POST['cart_id'] ?? 0);
        if(!$id) res(['success'=>false,'message'=>'Invalid cart id']);
        $d = $conn->prepare('DELETE FROM cart_items WHERE id=?');
        $d->bind_param('i',$id);
        $d->execute();
        $d->close();
        res(['success'=>true,'message'=>'Removed']);
    }

    if($action === 'update'){
        $id = intval($_POST['cart_id'] ?? 0);
        $qty = intval($_POST['qty'] ?? 1);
        if(!$id || $qty<1) res(['success'=>false,'message'=>'Invalid parameters']);
        $u = $conn->prepare('UPDATE cart_items SET quantity=? WHERE id=?');
        $u->bind_param('ii',$qty,$id);
        $u->execute();
        $u->close();
        res(['success'=>true,'message'=>'Updated']);
    }

    if($action === 'count'){
        if($user_id){
            $c = $conn->prepare('SELECT COALESCE(SUM(quantity),0) as c FROM cart_items WHERE user_id=?');
            $c->bind_param('i',$user_id);
        } else {
            $c = $conn->prepare('SELECT COALESCE(SUM(quantity),0) as c FROM cart_items WHERE session_id=?');
            $c->bind_param('s',$sid);
        }
        $c->execute();
        $c->bind_result($count);
        $c->fetch();
        $c->close();
        res(['success'=>true,'count'=>intval($count)]);
    }

    res(['success'=>false,'message'=>'Unknown action']);
}

// If GET: render cart page (simple HTML). We switch to HTML output.
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Cart — Jazz Music</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body{font-family:Inter,system-ui,Arial;background:#0d0e10;color:#fff;padding:24px}
    .wrap{max-width:900px;margin:24px auto}
    .card{background:linear-gradient(180deg,#0e0f10,#131415);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.04)}
    .cart-list{display:flex;flex-direction:column;gap:12px}
    .cart-item{display:flex;gap:12px;align-items:center}
    .cart-item img{width:84px;height:64px;object-fit:cover;border-radius:8px}
    .qty{display:flex;gap:6px;align-items:center}
    .btn{padding:8px 12px;border-radius:8px;border:0;cursor:pointer}
    .muted{color:#9aa1a6}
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
        <h2>Shopping Cart</h2>
    <div class="card">
<?php
// fetch cart items
if($user_id){
    $q = $conn->prepare('SELECT id,product_id,quantity FROM cart_items WHERE user_id=?');
    $q->bind_param('i',$user_id);
} else {
    $q = $conn->prepare('SELECT id,product_id,quantity FROM cart_items WHERE session_id=?');
    $q->bind_param('s',$sid);
}
$q->execute();
$q->bind_result($cid,$pid,$cqty);
$items = [];
while($q->fetch()){
    if(isset($PRODUCTS[$pid])){
        $items[] = ['cart_id'=>$cid,'product_id'=>$pid,'qty'=>$cqty,'title'=>$PRODUCTS[$pid]['title'],'price'=>$PRODUCTS[$pid]['price'],'image'=>$PRODUCTS[$pid]['image']];
    }
}
$q->close();
?>

<?php
if(empty($items)){
    echo "<div class=\"muted\">Your cart is empty.</div>\n";
} else {
    echo "<div class=\"cart-list\">\n";
    $total = 0;
    foreach($items as $it){
        $subtotal = $it['price'] * $it['qty'];
        $total += $subtotal;
        echo "<div class=\"cart-item\">\n";
        echo "<img src=\"{$it['image']}\" alt=\"\">\n";
        echo "<div style=\"flex:1\">\n<strong>{$it['title']}</strong>\n<div class=\"muted\">NPR " . number_format($it['price']) . "</div>\n</div>\n";
        echo "<div style=\"text-align:right\">\n<div class=\"qty\">\n<button class=\"btn\" onclick=\"updateQty({$it['cart_id']},{$it['qty']}-1)\">-</button>\n<span style=\"min-width:36px;display:inline-block;text-align:center\">{$it['qty']}</span>\n<button class=\"btn\" onclick=\"updateQty({$it['cart_id']},{$it['qty']}+1)\">+</button>\n</div>\n<div style=\"font-weight:800;margin-top:8px\">NPR " . number_format($subtotal) . "</div>\n<button class=\"btn\" onclick=\"removeItem({$it['cart_id']})\">Remove</button>\n</div>\n";
        echo "</div>\n";
    }
    echo "</div>\n";
    echo "<hr style=\"margin:12px 0;border-color:rgba(255,255,255,0.04)\">\n";
    echo "<div style=\"display:flex;justify-content:space-between;align-items:center\"><div class=\"muted\">Total</div><div style=\"font-weight:900;color:#d4a862\">NPR " . number_format($total) . "</div></div>\n";
    echo "<div style=\"margin-top:16px;display:flex;gap:8px\">\n<a href=\"checkout.php\" class=\"btn\" style=\"background:#d4a862;color:#0b0c0d;border-radius:8px;\">Proceed to Checkout</a>\n<a href=\"home.php\" class=\"btn\" style=\"background:transparent;border:1px solid rgba(255,255,255,0.06);border-radius:8px;color:#fff\">Continue shopping</a>\n</div>\n";
}
?>
?>
    </div>
  </div>

<script>
async function removeItem(id){
  if(!confirm('Remove this item?')) return;
  const res = await fetch('cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body:new URLSearchParams({action:'remove',cart_id:id})});
  const d = await res.json().catch(()=>null);
  if(d && d.success) location.reload(); else alert(d && d.message ? d.message : 'Failed');
}
async function updateQty(id, qty){
  if(qty<1) return removeItem(id);
  const res = await fetch('cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body:new URLSearchParams({action:'update',cart_id:id,qty:qty})});
  const d = await res.json().catch(()=>null);
  if(d && d.success) location.reload(); else alert(d && d.message ? d.message : 'Failed');
}
</script>
</body>
</html>
