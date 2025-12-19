<?php
session_start();
include("connect.php");

$isLoggedIn = isset($_SESSION['email']);
$userEmail = $isLoggedIn ? $_SESSION['email'] : '';
$userName = '';

if($isLoggedIn) {
  $email = $_SESSION['email'];
  $stmt = $conn->prepare('SELECT first_name FROM users WHERE email=? LIMIT 1');
  if($stmt){
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if($stmt->num_rows > 0){
      $stmt->bind_result($userName);
      $stmt->fetch();
    }
    $stmt->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>About — Jazz Music</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root{
      --bg:#0b0c0d; --muted:#9aa1a6; --accent:#c99a5b; --wood:#6d3f1a; --radius:12px; --max-width:1100px; --ease: cubic-bezier(.2,.9,.3,1);
    }
    *{box-sizing:border-box}
    body{margin:0;font-family:Inter,system-ui,-apple-system,'Segoe UI',Roboto,Arial;background:#0b0c0d;color:#e6e6e6;min-height:100vh}
    .wrap{width:100%;max-width:var(--max-width);padding:28px;position:relative;z-index:10;margin:0 auto}
    header{position:sticky;top:0;z-index:40;padding:12px 0;background:transparent}
    .nav{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:12px 16px;margin:10px auto;max-width:calc(var(--max-width) - 32px);background:rgba(16,18,20,0.92);border-radius:12px;border:1px solid rgba(255,255,255,0.04);box-shadow:0 8px 24px rgba(0,0,0,0.5);flex-wrap:wrap}
    .brand{display:flex;align-items:center;gap:12px}
    .logo{width:48px;height:48px;border-radius:10px;background:linear-gradient(135deg,var(--wood),#48260f);display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:18px}
    .brand h1{font-size:16px;margin:0}
    .brand .tag{font-size:12px;color:var(--muted)}
    .nav-links{display:flex;align-items:center;gap:8px}
    .nav-links a{color:var(--muted);text-decoration:none;padding:8px 10px;border-radius:8px;transition:all .15s var(--ease);font-weight:600}
    .nav-links a:hover{color:var(--accent);background:rgba(201,154,91,0.03)}
    .nav-right{display:flex;align-items:center;gap:12px;position:relative}
    .signin{background:transparent;border:1px solid rgba(255,255,255,0.06);padding:8px 12px;border-radius:10px;color:var(--accent);display:flex;align-items:center;gap:8px;cursor:pointer;text-decoration:none}
    .user-profile-btn{display:flex;align-items:center;gap:8px;cursor:pointer;background:rgba(201,154,91,0.08);border:1px solid rgba(201,154,91,0.18);padding:8px 12px;border-radius:10px;color:var(--accent);font-weight:600}
    .profile-avatar{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#d4a862);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#0b0c0d}
    .profile-dropdown{position:absolute;top:calc(100% + 8px);right:0;background:linear-gradient(180deg,#0e0f10,#131415);border:1px solid rgba(255,255,255,0.04);border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,0.8);min-width:240px;opacity:0;pointer-events:none;transform:translateY(-8px) scale(.98);transition:all .18s var(--ease);z-index:50}
    .profile-dropdown.open{opacity:1;pointer-events:auto;transform:translateY(0) scale(1)}
    .dropdown-header{padding:12px;border-bottom:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;gap:10px}
    .dropdown-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#d4a862);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;color:#0b0c0d}
    .dropdown-user-info h4{margin:0;font-size:14px;color:#fff}
    .dropdown-user-info p{margin:2px 0 0;font-size:12px;color:var(--muted)}
    .dropdown-menu{padding:8px 0}
    .dropdown-item{padding:10px 14px;color:var(--muted);display:flex;align-items:center;gap:10px;cursor:pointer;text-decoration:none;font-weight:600}
    .dropdown-item:hover{background:rgba(201,154,91,0.06);color:var(--accent);padding-left:16px}
    main{padding:40px 16px 80px}
    .about-hero{display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:center}
    @media(max-width:880px){.about-hero{grid-template-columns:1fr}}
    .about-card{background:linear-gradient(180deg,#0e0f10,#131415);padding:22px;border-radius:12px;border:1px solid rgba(255,255,255,0.04);box-shadow:0 20px 50px rgba(0,0,0,0.6)}
    .about-card h2{margin:0 0 8px;color:#fff}
    .about-card p{color:var(--muted);line-height:1.6;margin:0 0 12px}
    .stats{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:12px}
    .stat{background:rgba(255,255,255,0.02);padding:10px 12px;border-radius:10px;color:var(--muted);font-weight:700}
    .cta{margin-top:14px;display:flex;gap:10px}
    .btn{padding:10px 14px;border-radius:10px;border:0;cursor:pointer;font-weight:700}
    .btn.primary{background:linear-gradient(180deg,var(--accent),#b78645);color:#0b0c0d}
    footer{margin-top:40px;padding:18px 0;color:var(--muted);text-align:center}
    @media(max-width:520px){.logo{width:40px;height:40px}}
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="nav">
        <div class="brand">
          <div class="logo"><img src="oppo.png" alt="Jazz Music Logo" style="width:48px;height:48px;border-radius:10px;object-fit:cover"></div>
          <div>
            <h1>Jazz Music</h1>
            <div class="tag">Audio Excellence</div>
          </div>
        </div>

        <nav class="nav-links" aria-label="Main">
          <a href="home.php">Home</a>
          <a href="about.php" aria-current="page">About</a>
        </nav>

        <div class="nav-right">
          <?php if($isLoggedIn): ?>
            <button class="user-profile-btn" id="profile-btn">
              <div class="profile-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
              <span id="profile-name"><?php echo htmlspecialchars($userName); ?></span>
              <i class="fas fa-chevron-down" style="font-size:11px"></i>
            </button>

            <div class="profile-dropdown" id="profile-dropdown" role="menu" aria-hidden="true">
              <div class="dropdown-header">
                <div class="dropdown-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                <div class="dropdown-user-info">
                  <h4><?php echo htmlspecialchars($userName); ?></h4>
                  <p><?php echo htmlspecialchars($userEmail); ?></p>
                </div>
              </div>
              <div class="dropdown-menu">
                <a href="home.php" class="dropdown-item"><i class="fas fa-shopping-bag"></i> Shop</a>
                <a href="#profile" class="dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                <a href="logout.php" class="dropdown-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
              </div>
            </div>
          <?php else: ?>
            <a href="index.php" class="signin"><i class="fas fa-sign-in-alt"></i> Sign In</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <main>
      <section class="about-hero">
        <div class="about-card">
          <h2>About Jazz Music</h2>
          <p>Jazz Music is your reliable online destination for premium guitars and curated audio gear. We source thoughtful, handcrafted instruments and present honest demos and specs so you can buy with confidence. Our focus is on quality, clear product information, and fast, secure service.</p>
          <div class="stats">
            <div class="stat">Trusted sellers</div>
            <div class="stat">Quality checked</div>
            <div class="stat">Secure payments</div>
          </div>
          <div class="cta">
            <button class="btn primary" onclick="location.href='home.php'">Browse Shop</button>
            <button class="btn" onclick="location.href='contact.php'">Contact Us</button>
          </div>
        </div>

        <aside style="display:flex;flex-direction:column;gap:12px;align-items:center;">
          <div style="width:100%;background:linear-gradient(180deg,#111,#0d0d0d);border-radius:12px;padding:18px;border:1px solid rgba(255,255,255,0.03);box-shadow:0 16px 40px rgba(0,0,0,0.6)">
            <h3 style="margin:0 0 8px;color:#fff">Our Mission</h3>
            <p style="margin:0;color:var(--muted);line-height:1.5">To make carefully selected instruments accessible to players and collectors through clear information and great service.</p>
          </div>
          <div style="width:100%;background:linear-gradient(180deg,#111,#0d0d0d);border-radius:12px;padding:16px;border:1px solid rgba(255,255,255,0.03);text-align:center">
            <h4 style="margin:0 0 8px;color:#fff">Get in touch</h4>
            <div style="color:var(--muted);font-weight:600">jazzmusic@gmail.com</div>
            <div style="margin-top:8px;color:var(--muted)">Mon–Fri • 09:00–18:00</div>
          </div>
        </aside>
      </section>

      <section class="team-section" aria-labelledby="team-heading">
        <div style="max-width:var(--max-width);margin:0 auto;">
          <div class="team-grid">
            <div class="team-card" aria-labelledby="team-heading">
              <h3 id="team-heading">Team Members</h3>
              <div class="member-list">
                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Dipin Sunar</div>
                      <div class="member-role">CEO</div>
                    </div>
                  </div>
                  <div class="badge">Leader</div>
                </div>

                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Saurav Pathak</div>
                      <div class="member-role">Team Member</div>
                    </div>
                  </div>
                  <div style="width:72px"></div>
                  <div class="badge">Developer</div>
                </div>

                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Seemon Gc</div>
                      <div class="member-role">Team Member</div>
                    </div>
                  </div>
                  <div style="width:72px"></div>
                </div>

                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Anmol bhattarai</div>
                      <div class="member-role">Team Member</div>
                    </div>
                  </div>
                  <div style="width:72px"></div>
                </div>

                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Susan rai</div>
                      <div class="member-role">Team Member</div>
                    </div>
                  </div>
                  <div style="width:72px"></div>
                </div>
              </div>
            </div>

            <div class="team-card" aria-labelledby="support-heading">
              <h3 id="support-heading">Support Team</h3>

              <div class="member-list">
                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Samson shahi thakuri</div>
                      <div class="member-role">Promotion</div>
                    </div>
                  </div>
                  <div class="badge" style="background:rgba(201,154,91,0.06);color:var(--accent);border:1px solid rgba(201,154,91,0.12)">Supporter</div>
                </div>

                <div class="member">
                  <div class="member-info">
                    <div>
                      <div class="member-name">Asmin Bogati</div>
                      <div class="member-role">Ads</div>
                    </div>
                  </div>
                  <div class="badge" style="background:rgba(201,154,91,0.06);color:var(--accent);border:1px solid rgba(201,154,91,0.12)">Supporter</div>
                </div>

                <div class="team-empty">More support specialists joining soon</div>
              </div>
            </div>
          </div>
        </div>
      </section>

    </main>

  </div>

  <script>
    const profileBtn = document.getElementById('profile-btn');
    const profileDropdown = document.getElementById('profile-dropdown');
    if(profileBtn){
      profileBtn.addEventListener('click', (e)=>{
        e.stopPropagation();
        profileDropdown.classList.toggle('open');
        const hidden = profileDropdown.classList.contains('open') ? 'false' : 'true';
        profileDropdown.setAttribute('aria-hidden', hidden);
      });
      document.addEventListener('click', (e)=>{
        if(!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)){
          profileDropdown.classList.remove('open');
          profileDropdown.setAttribute('aria-hidden','true');
        }
      });
    }
  </script>

  <style>
    :root{
      --bg:#0b0c0d; --muted:#9aa1a6; --accent:#c99a5b; --wood:#6d3f1a; --radius:12px; --max-width:1100px; --ease: cubic-bezier(.2,.9,.3,1);
    }

    .team-section{margin:40px auto;padding:22px;background:linear-gradient(180deg,rgba(255,255,255,0.01),rgba(255,255,255,0.00));border-radius:12px;border:1px solid rgba(255,255,255,0.03);box-shadow:0 18px 40px rgba(0,0,0,0.55)}
    .team-grid{display:grid;grid-template-columns:1fr 420px;gap:22px;align-items:start}
    @media(max-width:980px){.team-grid{grid-template-columns:1fr}}
    .team-card{background:linear-gradient(180deg,#0e0f10,#131415);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.04);box-shadow:0 12px 30px rgba(0,0,0,0.45)}
    .team-card h3{margin:0 0 12px;color:#fff;font-size:18px}
    .member-list{display:flex;flex-direction:column;gap:10px}
    .member{display:flex;align-items:center;justify-content:space-between;padding:12px;border-radius:10px;background:rgba(255,255,255,0.01);border:1px solid rgba(255,255,255,0.03)}
    .member-info{display:flex;gap:12px;align-items:center}
    .avatar{width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,var(--accent),#d4a862);display:flex;align-items:center;justify-content:center;color:#0b0c0d;font-weight:800}
    .member-name{font-weight:700;color:#fff}
    .member-role{font-size:13px;color:var(--muted)}
    .badge{background:rgba(201,154,91,0.12);color:var(--accent);padding:6px 10px;border-radius:999px;font-weight:800;font-size:13px;border:1px solid rgba(201,154,91,0.18)}
    .team-empty{padding:18px;border-radius:8px;background:rgba(255,255,255,0.01);color:var(--muted);text-align:center}
  </style>

  <div class="wrap">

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

  </div>
  <style>
    :root{}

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
</body>
</html>