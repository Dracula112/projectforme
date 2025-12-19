<?php
session_start();
include("connect.php");

// Check if user is logged in
$isLoggedIn = isset($_SESSION['email']);
$userEmail = $isLoggedIn ? $_SESSION['email'] : '';
$userName = '';
$firstName = '';
$lastName = '';

// Get user's full name if logged in
if($isLoggedIn) {
  $email = $_SESSION['email'];
  $stmt = $conn->prepare('SELECT first_name, last_name FROM users WHERE email = ? LIMIT 1');
  if($stmt){
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if($stmt->num_rows > 0){
      $stmt->bind_result($firstName, $lastName);
      $stmt->fetch();
      $userName = $firstName;
    }
    $stmt->close();
  }
}

// Fetch products for the product grid from DB so UI matches stored product data
$products_for_js = [];
$res = $conn->query('SELECT id, title, price, image, description FROM products ORDER BY id ASC');
if($res && $res->num_rows > 0){
  while($r = $res->fetch_assoc()){
    // Determine category from product title
    $title = strtolower($r['title']);
    $type = 'all';
    if(strpos($title, 'bass') !== false){
      $type = 'bass';
    } elseif(strpos($title, 'acoustic') !== false){
      $type = 'acoustic';
    } elseif(strpos($title, 'electric') !== false){
      $type = 'electric';
    }
    
    $products_for_js[] = [
      'id' => (int)$r['id'],
      'title' => $r['title'],
      'type' => $type,
      'price' => (float)$r['price'],
      'image' => $r['image'] ?? '',
      'desc' => $r['description'] ?? '',
      'specs' => (object)[]
    ];
  }
} else {
  // Log error if needed
  error_log('Error fetching products or no products found: ' . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Jazz Music</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    /* High-level, production-ready styles for CAPE & Co. ("Jazz Music") - inlined */
    :root{
      --bg: #1e2327;
      --surface: #0f1113;
      --card: #141617;
      --muted: #9aa1a6;
      --accent: #c99a5b;
      --wood: #6d3f1a;
      --glass: rgba(255,255,255,0.04);
      --glass-strong: rgba(255,255,255,0.06);
      --radius: 12px;
      --max-width: 1100px;
      --ease: cubic-bezier(.2,.9,.3,1);
      --shadow-lg: 0 18px 50px rgba(0,0,0,0.6);
      --shadow-sm: 0 6px 18px rgba(0,0,0,0.5);
    }

    /* Reset + base */
    *{box-sizing:border-box}
    html,body{height:100%;}
    body{
      margin:0;
      font-family:Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
      /* base: local fixed background image + ambient gradients (background stays fixed while content scrolls) */
      background-image:
        linear-gradient(135deg, rgba(106,0,244,0.12), rgba(0,102,255,0.10), rgba(255,51,102,0.06)),
        radial-gradient(1200px 600px at 10% 10%, rgba(255,255,255,0.03), transparent 5%),
        url('background.png');
      background-repeat: no-repeat, no-repeat, no-repeat;
      background-position: center top, 10% 10%, center center;
      background-size: cover, 1200px 600px, cover;
      background-attachment: fixed, fixed, fixed; /* ensure the visual background stays fixed */
      color: #e6e6e6;
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
      font-feature-settings: "ss01" on;
      -webkit-font-feature-settings: "ss01" on;
    }

    /* Subtle translucent overlay to darken the page content without moving — keep as an overlay only (no image here) */
    body::before{
      content:'';
      position:fixed;inset:0;pointer-events:none;z-index:0;
      background: linear-gradient(rgba(11,12,13,0.62), rgba(11,12,13,0.78));
      mix-blend-mode: normal;
      opacity:1;
      transform: translateZ(0);
    }

    .wrap{
      width:100%;max-width:var(--max-width);padding:28px;position:relative;z-index:10;margin:0 auto;
    }

    /* Header / Nav */
    header{position:sticky;top:0;z-index:40;padding:12px 0;backdrop-filter:blur(8px);background:transparent;border-bottom:0}
    /* Make nav bar solid black for stronger contrast */
    .nav{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:18px;
      padding:12px 16px;
      margin:10px auto;
      max-width:calc(var(--max-width) - 32px);
      /* lighter black / dark charcoal for softer contrast */
      background: rgba(16,18,20,0.92);
      border-radius:16px;
      border:1px solid rgba(255,255,255,0.04);
      box-shadow:0 8px 24px rgba(0,0,0,0.5);
      flex-wrap: wrap;
    }
    .brand{display:flex;align-items:center;gap:12px}
    .logo{width:52px;height:52px;border-radius:10px;background:linear-gradient(135deg,var(--wood),#48260f);display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:20px;box-shadow:var(--shadow-sm)}
    .brand h1{font-size:16px;margin:0;letter-spacing:0.6px}
    .brand .tag{font-size:12px;color:var(--muted)}

    .nav-links{display:flex;align-items:center;gap:8px}
    .nav-links a{color:var(--muted);text-decoration:none;padding:10px 12px;border-radius:10px;transition:all .18s var(--ease);font-weight:600}
    .nav-links a:hover, .nav-links a:focus{color:var(--accent);background:rgba(201,154,91,0.03);outline:none}

    .nav-right{display:flex;align-items:center;gap:12px;position:relative}
    .signin{background:transparent;border:1px solid rgba(255,255,255,0.06);padding:8px 12px;border-radius:10px;color:var(--accent);display:flex;align-items:center;gap:8px;cursor:pointer;text-decoration:none;transition:all .18s var(--ease);font-weight:600}
    .signin:hover{transform:translateY(-1px);box-shadow:var(--shadow-sm);background:rgba(201,154,91,0.04)}

    /* User Profile Dropdown */
    .user-profile-btn{
      display:flex;
      align-items:center;
      gap:8px;
      cursor:pointer;
      background:rgba(201,154,91,0.08);
      border:1px solid rgba(201,154,91,0.18);
      padding:8px 12px;
      border-radius:10px;
      color:var(--accent);
      font-weight:600;
      transition:all .18s var(--ease);
    }
    .user-profile-btn:hover{
      background:rgba(201,154,91,0.12);
      transform:translateY(-1px);
    }
    .profile-avatar{
      width:28px;
      height:28px;
      border-radius:50%;
      background:linear-gradient(135deg, var(--accent), #d4a862);
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      font-size:13px;
      color:#0b0c0d;
    }

    /* Dropdown Menu */
    .profile-dropdown{
      position:absolute;
      top:calc(100% + 8px);
      right:0;
      background:linear-gradient(180deg, #0e0f10, #131415);
      border:1px solid rgba(255,255,255,0.04);
      border-radius:12px;
      box-shadow:0 12px 40px rgba(0,0,0,0.8);
      min-width:280px;
      opacity:0;
      pointer-events:none;
      transform:translateY(-8px) scale(.95);
      transition:all .22s var
      z-index:50;
    }
    .profile-dropdown.open{
      opacity:1;
      pointer-events:auto;
      transform:translateY(0) scale(1);
    }

    .dropdown-header{
      padding:16px;
      border-bottom:1px solid rgba(255,255,255,0.04);
      display:flex;
      align-items:center;
      gap:12px;
    }
    .dropdown-avatar{
      width:44px;
      height:44px;
      border-radius:50%;
      background:linear-gradient(135deg, var(--accent), #d4a862);
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      font-size:18px;
      color:#0b0c0d;
    }
    .dropdown-user-info h4{
      margin:0;
      font-size:14px;
      color:#fff;
      font-weight:700;
    }
    .dropdown-user-info p{
      margin:2px 0 0;
      font-size:12px;
      color:var(--muted);
    }

    .dropdown-menu{
      padding:8px 0;
    }
    .dropdown-item{
      padding:12px 16px;
      color:var(--muted);
      text-decoration:none;
      display:flex;
      align-items:center;
      gap:12px;
      cursor:pointer;
      transition:all .18s var(--ease);
      border:none;
      background:transparent;
      width:100%;
      text-align:left;
      font-size:14px;
      font-weight:600;
    }
    .dropdown-item:hover{
      background:rgba(201,154,91,0.08);
      color:var(--accent);
      padding-left:20px;
    }
    .dropdown-item i{
      min-width:20px;
      text-align:center;
    }

    .dropdown-divider{
      height:1px;
      background:rgba(255,255,255,0.04);
      margin:8px 0;
    }

    .dropdown-logout{
      color:#ff6b6b !important;
    }
    .dropdown-logout:hover{
      background:rgba(255,107,107,0.1) !important;
      color:#ff8888 !important;
    }

    /* Hero */
    .hero{display:flex;flex-direction:column;gap:14px;padding:18px 6px}
    .eyebrow{font-size:13px;color:var(--muted)}
    .hero h2{font-size:28px;margin:0;line-height:1.02;letter-spacing:0.2px}
    .lead{color:var(--muted);max-width:70ch}

    /* Filters */
    .filters{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}
    .filter-btn{background:linear-gradient(180deg, rgba(255,255,255,0.02), var(--glass));border:1px solid rgba(255,255,255,0.04);padding:8px 12px;border-radius:999px;color:var(--muted);font-weight:700;cursor:pointer;transition:all .18s var(--ease)}
    .filter-btn.active{background:linear-gradient(90deg, rgba(201,154,91,0.12), rgba(201,154,91,0.06));color:var(--accent);border-color:rgba(201,154,91,0.18);box-shadow:0 6px 30px rgba(201,154,91,0.04)}

    /* Grid and cards */
    .grid{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;margin-top:12px}
    @media(min-width:780px){.grid{grid-template-columns:repeat(3,1fr)}}
    /* Product cards: remove translucent gradient and use an opaque surface color for better legibility */
    .card{background:var(--card);border-radius:14px;overflow:hidden;border:1px solid rgba(255,255,255,0.06);box-shadow:var(--shadow-lg);display:flex;flex-direction:column;transition:transform .25s var(--ease),box-shadow .25s var(--ease)}
    .card:hover{transform:translateY(-8px);box-shadow:0 28px 70px rgba(0,0,0,0.8)}
    .card img{width:100%;height:220px;object-fit:cover;display:block;filter:contrast(1.02) saturate(1.05)}
    .card-body{padding:14px;display:flex;flex-direction:column;gap:10px}
    .product-title{font-weight:700;font-size:16px}
    .price{color:var(--accent);font-weight:800}
    .specs{color:var(--muted);font-size:13px}
    .card-actions{display:flex;gap:8px;margin-top:auto}
    .btn{padding:10px 12px;border-radius:10px;border:0;cursor:pointer;font-weight:700;transition:all .18s var(--ease)}
    .btn.primary{background:linear-gradient(180deg,var(--accent),#b78645);color:#0b0c0d;box-shadow:0 8px 30px rgba(201,154,91,0.14)}
    .btn.primary:hover{transform:translateY(-2px);box-shadow:0 12px 40px rgba(201,154,91,0.18)}
    .btn.ghost{background:transparent;border:1px solid rgba(255,255,255,0.06);color:var(--muted)}
    .btn.ghost:hover{background:rgba(255,255,255,0.04);color:#fff}

    /* PDP modal */
    .pdp-overlay{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:linear-gradient(rgba(3,4,5,0.65), rgba(3,4,5,0.85));z-index:120;padding:22px;opacity:0;pointer-events:none;transition:opacity .18s ease}
    .pdp-overlay.open{opacity:1;pointer-events:auto}
    .pdp{width:100%;max-width:980px;background:linear-gradient(180deg,#0e0f10, #131415);border-radius:14px;overflow:hidden;display:grid;grid-template-columns:1fr;gap:12px;box-shadow:0 30px 70px rgba(0,0,0,0.7);transform:translateY(8px) scale(.995);transition:transform .26s var(--ease), opacity .22s ease;opacity:0}
    .pdp-overlay.open .pdp{transform:translateY(0) scale(1);opacity:1}
    @media(min-width:880px){.pdp{grid-template-columns:1fr 420px}}
    .pdp-media{background:linear-gradient(180deg, rgba(255,255,255,0.02), transparent);padding:12px}
    .pdp-media img{width:100%;height:360px;object-fit:cover;border-radius:10px;box-shadow:0 18px 50px rgba(0,0,0,0.6)}
    .pdp-info{padding:18px;color:var(--muted)}
    .pdp-info h3{margin:0;color:#fff}
    .spec-list{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px}
    .spec-item{background:rgba(255,255,255,0.02);padding:10px;border-radius:8px;font-size:13px}

    /* Cart sidebar */
    .cart-sidebar{
      position:fixed;
      left:50%;
      top:50%;
      transform:translate(-50%,-50%) scale(.98);
      width:92%;
      max-width:720px;
      max-height:80vh;
      background:linear-gradient(180deg,#0d0e10,#111214);
      z-index:140;
      box-shadow:0 30px 80px rgba(0,0,0,0.7);
      border-radius:12px;
      opacity:0;
      pointer-events:none;
      transition:opacity .28s var(--ease), transform .28s var(--ease);
      display:flex;
      flex-direction:column;
      overflow:hidden;
    }
    .cart-sidebar.open{ opacity:1; pointer-events:auto; transform:translate(-50%,-50%) scale(1); }
    .cart-header{padding:18px;border-bottom:1px solid rgba(255,255,255,0.03);display:flex;justify-content:space-between;align-items:center}
    .cart-contents{padding:12px;overflow:auto;flex:1;max-height:calc(80vh - 180px)}
    .cart-item{display:flex;gap:12px;align-items:center;padding:10px;border-radius:12px;margin-bottom:12px;background:linear-gradient(180deg, rgba(255,255,255,0.01), rgba(0,0,0,0.02))}
    .cart-item img{width:72px;height:56px;object-fit:cover;border-radius:8px}
    .checkout-footer{padding:14px;border-top:1px solid rgba(255,255,255,0.03)}
    .stepper{display:flex;gap:8px;align-items:center;margin-bottom:12px}
    .step{padding:8px 10px;border-radius:8px;background:rgba(255,255,255,0.03);font-weight:700}
    .secure{display:flex;gap:8px;align-items:center;color:var(--muted);font-size:13px}

    /* Inputs + forms */
    input[type="text"], input[type="password"], input[type="email"], input{-webkit-appearance:none;appearance:none}
    input, textarea{width:100%;padding:10px;border-radius:10px;border:1px solid rgba(255,255,255,0.04);background:transparent;color:#fff}
    input:focus{outline:none;box-shadow:0 0 0 4px rgba(201,154,91,0.06);border-color:rgba(201,154,91,0.18)}

    /* Utility */
    .muted{color:var(--muted)}

    /* Animations */
    @keyframes cardEntrance { from { opacity: 0; transform: translateY(18px) scale(.995); } to   { opacity: 1; transform: translateY(0) scale(1); } }
    @keyframes popIn { from { opacity: 0; transform: scale(.98); } to { opacity: 1; transform: scale(1); } }
    @keyframes slideIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    .animate-card { animation: cardEntrance .56s var(--ease) both; will-change: transform, opacity; }
    .stagger > *{ opacity:0; transform:translateY(10px); }
    .stagger.animate > *{ animation: cardEntrance .5s var(--ease) both; }

    /* Toast notifications */
    #toast-container {
      position: fixed;
      top: 16px;
      right: 16px;
      z-index: 220;
      display: flex;
      flex-direction: column;
      gap: 10px;
      pointer-events: none;
    }
    .toast {
      pointer-events: auto;
      background: rgba(20,22,23,0.96);
      color:#fff;
      padding:10px 14px;
      border-radius:10px;
      box-shadow:0 12px 40px rgba(0,0,0,0.6);
      transform:translateY(-8px) scale(.98);
      opacity:0;
      transition:transform .22s var(--ease),opacity .22s ease;
      max-width:340px;
      font-size:14px;
      border:1px solid rgba(255,255,255,0.03);
      animation: toastShow 0.4s ease-out, toastHide 0.4s ease-in 2.6s forwards;
    }
    @keyframes toastShow {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes toastHide {
      to { opacity: 0; transform: translateY(-10px); }
    }

    /* Footer */
    .site-footer{padding:18px 0;background:linear-gradient(180deg, rgba(255,255,255,0.01), transparent);border-top:1px solid rgba(255,255,255,0.03);color:var(--muted);text-align:center;font-size:14px;margin-top:28px}
    .site-footer .wrap{padding:8px 28px}
    .site-footer a{color:var(--accent);text-decoration:none}

    /* Small screens tweaks */
    @media(max-width:520px){ .logo{width:44px;height:44px;font-size:18px} .hero h2{font-size:22px} .card img{height:180px} .nav{flex-direction:column;gap:12px} .nav-links{width:100%;justify-content:center} }

    /* Focus accessibility */
    :focus{outline:none} :focus-visible{outline:3px solid rgba(201,154,91,0.14);outline-offset:3px}

    /* Nice scrollbar for cart */
    .cart-contents::-webkit-scrollbar{width:10px}
    .cart-contents::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.04);border-radius:999px}
    .cart-contents::-webkit-scrollbar-track{background:transparent}

    .step.active-step{
      background:rgba(201,154,91,0.18) !important;
      color:var(--accent) !important;
      font-weight:800;
    }

    .checkout-form{
      display:flex;
      flex-direction:column;
      gap:12px;
      margin:12px 0;
    }
    .form-group{
      display:flex;
      flex-direction:column;
      gap:6px;
    }
    .form-group label{
      font-size:13px;
      font-weight:600;
      color:var(--muted);
    }
    .form-group input, .form-group select{
      padding:10px;
      border-radius:8px;
      border:1px solid rgba(255,255,255,0.06);
      background:transparent;
      color:#fff;
    }
    .form-group input:focus, .form-group select:focus{
      outline:none;
      border-color:var(--accent);
      box-shadow:0 0 0 3px rgba(201,154,91,0.06);
    }

    /* LIKE / FOLLOW SECTION */
    .like-section {
      margin: 36px auto 22px;
      background: linear-gradient(180deg, rgba(255,255,255,0.01), rgba(255,255,255,0.00));
      border-radius: 12px;
      padding: 28px;
      border: 1px solid rgba(255,255,255,0.03);
      max-width: var(--max-width);
      box-shadow: 0 10px 30px rgba(0,0,0,0.55);
    }
    .like-grid{
      display:grid;
      grid-template-columns:1fr 1fr 1fr;
      gap:20px;
      align-items:start;
    }
    @media(max-width:880px){ .like-grid{grid-template-columns:1fr;gap:12px} }

    .like-col h3{margin:0 0 8px;color:#fff;font-size:16px}
    .like-col p{margin:0;color:var(--muted);line-height:1.5;font-size:14px}
    .like-links{display:flex;flex-direction:column;gap:8px;margin-top:6px}
    .like-links a{color:var(--muted);text-decoration:none;font-weight:600;padding:6px 0;border-radius:6px}
    .like-links a:hover{color:var(--accent);background:rgba(201,154,91,0.04);padding-left:6px}
    .social-row{display:flex;gap:10px;margin-top:10px}
    .social-btn{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.03);color:var(--white);font-weight:700;cursor:pointer}
    .contact-item{color:var(--muted);font-size:14px}
    .like-legal{margin-top:14px;text-align:center;color:var(--muted);font-size:13px}
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="nav">
        <div class="brand">
          <img src="oppo.png" alt="Jazz Music Logo" style="width:52px;height:52px;border-radius:10px;filter:drop-shadow(0 6px 18px rgba(0,0,0,0.5))">
          <div>
            <h1>Jazz Music</h1>
            <span class="tag">Audio Excellence</span>
          </div>
        </div>
        <nav class="nav-links">
          <a href="home.php">Home</a>
          <a href="about.php">About</a>
          <button id="cart-btn" class="nav-link-btn" style="display:flex;align-items:center;gap:6px;background:transparent;border:none;color:var(--muted);cursor:pointer;padding:10px 12px;border-radius:10px;transition:all .18s var(--ease);font-weight:600">
            <i class="fas fa-shopping-bag"></i>
            <span id="cart-count" style="background:var(--accent);color:#0b0c0d;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800">0</span>
          </button>
        </nav>
        <div class="nav-right">
          <?php if($isLoggedIn): ?>
            <!-- User Profile Button -->
            <button class="user-profile-btn" id="profile-btn">
              <div class="profile-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
              <span id="profile-name"><?php echo htmlspecialchars($userName); ?></span>
              <i class="fas fa-chevron-down" style="font-size:11px"></i>
            </button>

            <!-- Profile Dropdown Menu -->
            <div class="profile-dropdown" id="profile-dropdown">
              <div class="dropdown-header">
                <div class="dropdown-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                <div class="dropdown-user-info">
                  <h4><?php echo htmlspecialchars($userName); ?></h4>
                  <p><?php echo htmlspecialchars($userEmail); ?></p>
                </div>
              </div>
              <div class="dropdown-menu">
              
                </a>
                <a href="order.php" class="dropdown-item">
                  <i class="fas fa-box"></i>
                  <span>My Orders</span>
                </a>
                
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item dropdown-logout">
                  <i class="fas fa-sign-out-alt"></i>
                  <span>Logout</span>
                </a>
              </div>
            </div>
          <?php else: ?>
            <a href="index.php" class="signin">
              <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <section class="hero">
      <div class="eyebrow">Handcrafted. Singly tuned. Photographed like art.</div>
      <h2>Sound elevated — guitars as curated pieces.</h2>
      <div class="lead">A minimalist, ambient experience for discovering premium guitars — walnut finishes, exacting tonewoods, and immersive demos. Start with browsing; fall in love with the sound.</div>

      <div class="filters" role="tablist" aria-label="Filter guitars">
        <button class="filter-btn active" data-filter="all">All</button>
        <button class="filter-btn" data-filter="acoustic">Acoustic</button>
        <button class="filter-btn" data-filter="electric">Electric</button>
        <button class="filter-btn" data-filter="bass">Bass</button>
      </div>
    </section>

    <main id="shop">
      <div class="grid" id="product-grid"></div>
    </main>

    <!-- LIKE / FOLLOW / CONTACT section (inserted) -->
    <section class="like-section" aria-labelledby="like-heading">
      <div style="max-width:var(--max-width);margin:0 auto;">
        <div class="like-grid">
          <div class="like-col">
            <h3 id="like-heading">About Jazz Music</h3>
            <p>Handcrafted instruments, curated demos and thoughtful reviews — Jazz Music celebrates the art of tone. Sign up for new arrivals and exclusive demos.</p>
            <div class="social-row">
              <button class="social-btn" onclick="window.open('https://facebook.com','_blank')"><i class="fab fa-facebook-f"></i>Follow</button>
              <button class="social-btn" onclick="window.open('https://instagram.com','_blank')"><i class="fab fa-instagram"></i>Insta</button>
              <button class="social-btn" onclick="window.open('https://youtube.com','_blank')"><i class="fab fa-youtube"></i>Watch</button>
            </div>
          </div>

          <div class="like-col">
            <h3>Company</h3>
            <div class="like-links" role="list">
              <a href="home.php" role="listitem">Home</a>
              <a href="about.php" role="listitem">About us</a>
              <a href="#contact" role="listitem">Contact</a>
              <a href="privacy.php" role="listitem">Privacy policy</a>
            </div>
          </div>

          <div class="like-col" id="contact">
            <h3>Get in touch</h3>
            <div style="margin-top:6px">
              <div class="contact-item">Phone: 9763599507</div>
              <div class="contact-item" style="margin-top:6px">Email: <a href="mailto:jazzmusic@gmail.com" style="color:var(--accent);text-decoration:none">jazzmusic@gmail.com</a></div>
              <div class="contact-item" style="margin-top:10px;color:var(--muted)">Open: Mon–Fri, 09:00–18:00</div>
            </div>
          </div>
        </div>

        <div class="like-legal">© 2025 Jazz Music — Made by Team Jazz Music</div>
      </div>
    </section>

    <!-- PDP overlay -->
    <div id="pdp-overlay" class="pdp-overlay" style="display:none">
      <div class="pdp" role="dialog" aria-modal="true">
        <div class="pdp-media">
          <img id="pdp-image" src="" alt="Guitar image">
        </div>
        <div class="pdp-info">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <div>
              <h3 id="pdp-title">Title</h3>
              <div class="muted" id="pdp-sub">Model • Walnut</div>
            </div>
            <div style="text-align:right">
              <div class="price" id="pdp-price">NPR 0</div>
              <div class="muted" style="font-size:12px">Inclusive of taxes</div>
            </div>
          </div>
          <p class="muted" id="pdp-desc" style="margin-top:12px">Description</p>
          <div class="spec-list" id="spec-list"></div>
          <div style="display:flex;gap:8px;margin-top:12px">
            <button class="btn primary" id="add-to-cart-pdp">Add to Cart</button>
            <button class="btn ghost" id="close-pdp">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Cart moved to separate page: cart.php -->

  

    <script>
      // Cart button functionality
      const cartBtn = document.getElementById('cart-btn');
      const cartCount = document.getElementById('cart-count');

      if(cartBtn) {
        cartBtn.addEventListener('click', ()=> { window.location.href = 'cart.php'; });
        cartBtn.addEventListener('mouseenter', ()=> cartBtn.style.color = 'var(--accent)');
        cartBtn.addEventListener('mouseleave', ()=> cartBtn.style.color = 'var(--muted)');
      }

      // Client-side cart state (minimal) and render helper to fetch server count
      let CART = [];
      async function renderCart(){
        try{
          const res = await fetch('cart.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},
            body: new URLSearchParams({action:'count'})
          });
          const d = await res.json().catch(()=>null);
          const el = document.getElementById('cart-count');
          if(el) el.textContent = (d && d.count) ? d.count : '0';
        }catch(e){
          // ignore
        }
      }

      function closeCart(){ /* stub for compatibility with old handlers */ }

      // Profile Dropdown Toggle
      const profileBtn = document.getElementById('profile-btn');
      const profileDropdown = document.getElementById('profile-dropdown');

      if(profileBtn) {
        profileBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          profileDropdown.classList.toggle('open');
        });

        document.addEventListener('click', (e) => {
          if(!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
            profileDropdown.classList.remove('open');
          }
        });
      }

      // Grid, Cart & PDP functionality
      const grid = document.getElementById('product-grid');
      const pdpOverlay = document.getElementById('pdp-overlay');
      const pdpTitle = document.getElementById('pdp-title');
      const pdpPrice = document.getElementById('pdp-price');
      const pdpDesc = document.getElementById('pdp-desc');
      const pdpImage = document.getElementById('pdp-image');
      const specList = document.getElementById('spec-list');
      // Cart functionality moved to cart.php (server-side). We'll call API endpoints.

      const PRODUCTS = <?php echo json_encode($products_for_js, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); ?>;
      console.log('PRODUCTS array:', PRODUCTS);
      console.log('PRODUCTS length:', PRODUCTS.length);

      // client-side CART array removed; cart is stored server-side via cart.php

      function formatNPR(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
      }

      function imgSrc(path, width){
        if(!path) return '';
        // Handle URLs (http, https, //)
        if(path.startsWith('http') || path.startsWith('//')){
          const sep = path.includes('?') ? '&' : '?';
          const w = width ? `w=${width}` : '';
          const q = 'q=80';
          const fit = 'fit=crop';
          const parts = [fit, w, q].filter(Boolean).join('&');
          return path + sep + parts;
        }
        // Handle absolute paths (starting with /)
        if(path.startsWith('/')){
          return path;
        }
        // Handle relative filenames - assume they're in the root directory
        return path;
      }

      function showToast(msg, timeout = 3000){
        let container = document.getElementById('toast-container');
        if(!container){
          container = document.createElement('div');
          container.id = 'toast-container';
          document.body.appendChild(container);
        }
        const t = document.createElement('div');
        t.className = 'toast';
        t.innerHTML = `<div>${msg}</div>`;
        container.appendChild(t);
        setTimeout(()=> {
          t.classList.remove('show');
          setTimeout(()=> t.remove(), 420);
        }, timeout);
      }

      function renderProducts(filter='all'){
        console.log('renderProducts called with filter:', filter);
        console.log('PRODUCTS:', PRODUCTS);
        grid.innerHTML = '';
        const list = PRODUCTS.filter(p=> filter==='all' ? true : p.type===filter);
        console.log('Filtered list:', list);
        grid.classList.add('stagger');
        list.forEach((p, idx) => {
          const el = document.createElement('div');
          el.className = 'card animate-card';
          el.style.animationDelay = (idx * 80) + 'ms';
          el.tabIndex = 0;
          el.setAttribute('role','button');

          el.innerHTML = `
            <img src="${imgSrc(p.image,1200)}" alt="${p.title}">
            <div class="card-body">
              <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                  <div class="product-title">${p.title}</div>
                  <div class="specs">${p.type.toUpperCase()}</div>
                </div>
                <div class="price">NPR ${formatNPR(p.price)}</div>
              </div>
              <div class="card-actions">
                <button class="btn primary view-btn" aria-label="View ${p.title}">View</button>
                <button class="btn ghost add-btn" aria-label="Add ${p.title} to cart">Add</button>
              </div>
            </div>
          `;

          el.addEventListener('click', ()=> openPDP(p.id));
          el.addEventListener('keydown', (e)=>{ if(e.key==='Enter' || e.key===' '){ e.preventDefault(); openPDP(p.id); } });

          el.querySelector('.add-btn').addEventListener('click', (ev)=>{ ev.stopPropagation(); addToCartApi(p.id); });
          el.querySelector('.view-btn').addEventListener('click', (ev)=>{ ev.stopPropagation(); openPDP(p.id); });

          grid.appendChild(el);
        });
        void grid.offsetWidth;
      }

      let currentPDP = null;
      function openPDP(id){
        const p = PRODUCTS.find(x=>x.id===id); if(!p) return;
        currentPDP = p.id;
        pdpTitle.textContent = p.title;
        pdpPrice.textContent = 'NPR ' + formatNPR(p.price);
        pdpDesc.textContent = p.desc;
        pdpImage.src = imgSrc(p.image,1600);
        specList.innerHTML = '';
        for(const k in p.specs){
          const node = document.createElement('div'); node.className='spec-item'; node.innerHTML = `<strong>${k}</strong><div class="muted">${p.specs[k]}</div>`; specList.appendChild(node);
        }
        pdpOverlay.style.display = 'flex';
        setTimeout(()=> pdpOverlay.classList.add('open'), 10);
      }

      function closePDP(){
        pdpOverlay.classList.remove('open');
        setTimeout(()=>{ pdpOverlay.style.display = 'none'; currentPDP = null; }, 260);
      }

      document.getElementById('close-pdp').addEventListener('click', closePDP);
      pdpOverlay.addEventListener('click', (e)=>{ if(e.target === pdpOverlay) closePDP(); });

      document.getElementById('add-to-cart-pdp').addEventListener('click', (e)=>{
        e.stopPropagation();
        if(currentPDP) addToCartApi(currentPDP);
        closePDP();
      });

      // Add item to server-side cart via cart.php
      async function addToCartApi(id){
        try{
          const resp = await fetch('cart.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},
            body: new URLSearchParams({action:'add', id: id, qty: 1})
          });
          const data = await resp.json().catch(()=>null);
          if(data && data.success){
            showToast(data.message || 'Added to cart');
            const cartCountEl = document.getElementById('cart-count');
            if(cartCountEl) cartCountEl.textContent = data.count ?? cartCountEl.textContent;
          } else {
            showToast((data && data.message) || 'Could not add to cart', 4000);
          }
        }catch(err){
          showToast('Network error adding to cart',4000);
        }
      }

      // Cart interactions (view/edit) are handled on cart.php.
      // Make cart button navigate to cart page instead of opening sidebar.

      // Filter buttons
      document.querySelectorAll('.filter-btn').forEach(btn=>{
        btn.addEventListener('click', ()=>{
          document.querySelectorAll('.filter-btn').forEach(b=>b.classList.remove('active'));
          btn.classList.add('active');
          renderProducts(btn.dataset.filter || 'all');
        });
      });

      let checkoutStep = 1;

      function renderCheckout(){
        const area = document.getElementById('checkout-area');
        area.innerHTML = '';

        if(checkoutStep === 1){
          // Shipping
          document.querySelectorAll('.step').forEach((s,i)=>{ s.classList.toggle('active-step', i===0); });
          area.innerHTML = `
            <div class="checkout-form">
              <h4 style="margin:0;color:#fff">Shipping Address</h4>
              <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="ship-name" placeholder="John Doe">
              </div>
              <div class="form-group">
                <label>Address</label>
                <input type="text" id="ship-address" placeholder="123 Main St">
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div class="form-group">
                  <label>City</label>
                  <input type="text" id="ship-city" placeholder="Kathmandu">
                </div>
                <div class="form-group">
                  <label>Postal Code</label>
                  <input type="text" id="ship-zip" placeholder="44600">
                </div>
              </div>
              <div class="form-group">
                <label>Phone</label>
                <input type="tel" id="ship-phone" placeholder="+977 98xxxxxxxx">
              </div>
              <button class="btn primary" style="width:100%;margin-top:8px" onclick="nextCheckoutStep()">Continue to Payment</button>
            </div>
          `;
        }
        else if(checkoutStep === 2){
          // Payment
          document.querySelectorAll('.step').forEach((s,i)=>{ s.classList.toggle('active-step', i===1); });
          area.innerHTML = `
            <div class="checkout-form">
              <h4 style="margin:0;color:#fff">Payment Method</h4>
              <div class="form-group">
                <label>Card Number</label>
                <input type="text" id="card-number" placeholder="4532 1234 5678 9010" maxlength="19">
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div class="form-group">
                  <label>Expiry (MM/YY)</label>
                  <input type="text" id="card-expiry" placeholder="12/26" maxlength="5">
                </div>
                <div class="form-group">
                  <label>CVV</label>
                  <input type="text" id="card-cvv" placeholder="123" maxlength="3">
                </div>
              </div>
              <div class="form-group">
                <label>Cardholder Name</label>
                <input type="text" id="card-name" placeholder="JOHN DOE">
              </div>
              <div style="display:flex;gap:10px;margin-top:8px">
                <button class="btn ghost" style="flex:1" onclick="prevCheckoutStep()">Back</button>
                <button class="btn primary" style="flex:1" onclick="nextCheckoutStep()">Review Order</button>
              </div>
            </div>
          `;
        }
        else if(checkoutStep === 3){
          // Review
          document.querySelectorAll('.step').forEach((s,i)=>{ s.classList.toggle('active-step', i===2); });
          const shipName = document.getElementById('ship-name')?.value || 'Not provided';
          const shipAddress = document.getElementById('ship-address')?.value || 'Not provided';
          const shipCity = document.getElementById('ship-city')?.value || 'Not provided';
          const cardName = document.getElementById('card-name')?.value || 'Not provided';
          
          area.innerHTML = `
            <div style="color:var(--muted);font-size:13px">
              <h4 style="margin:0 0 12px;color:#fff">Order Review</h4>
              <div style="background:rgba(255,255,255,0.02);padding:12px;border-radius:8px;margin-bottom:12px">
                <div style="margin-bottom:10px"><strong style="color:#fff">Shipping To:</strong></div>
                <div>${shipName}</div>
                <div>${shipAddress}</div>
                <div>${shipCity}</div>
              </div>
              <div style="background:rgba(255,255,255,0.02);padding:12px;border-radius:8px;margin-bottom:12px">
                <div style="margin-bottom:10px"><strong style="color:#fff">Payment Method:</strong></div>
                <div>Card: ${cardName}</div>
              </div>
              <div style="background:rgba(201,154,91,0.08);padding:12px;border-radius:8px;margin-bottom:12px;border:1px solid rgba(201,154,91,0.18)">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                  <span>Items (${CART.length})</span>
                  <span style="color:var(--accent)">NPR ${formatNPR(CART.reduce((sum,item)=>sum+item.price*item.qty,0))}</span>
                </div>
                <div style="display:flex;justify-content:space-between">
                  <span>Shipping</span>
                  <span>Free</span>
                </div>
                <div style="border-top:1px solid rgba(255,255,255,0.04);margin:8px 0;padding-top:8px;display:flex;justify-content:space-between;color:#fff;font-weight:800">
                  <span>Total</span>
                  <span style="color:var(--accent)">NPR ${formatNPR(CART.reduce((sum,item)=>sum+item.price*item.qty,0))}</span>
                </div>
              </div>
              <div style="display:flex;gap:10px">
                <button class="btn ghost" style="flex:1" onclick="prevCheckoutStep()">Back</button>
                <button class="btn primary" style="flex:1" onclick="completeOrder()">Place Order</button>
              </div>
            </div>
          `;
        }
      }

      function nextCheckoutStep(){
        checkoutStep++;
        renderCheckout();
      }

      function prevCheckoutStep(){
        checkoutStep--;
        renderCheckout();
      }

      function completeOrder(){
        showToast('✅ Order placed successfully! Thank you for your purchase.');
        CART = [];
        checkoutStep = 1;
        closeCart();
        renderCart();
      }

      renderCart();
      renderProducts('all');
      renderCheckout();
    </script>
  </div>
</body>
</html>