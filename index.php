<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jazz Music — Sign In & Register</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #c99a5b;
            --accent-light: #d4a862;
            --wood: #6d3f1a;
            --dark: #0b0c0d;
            --card: #141617;
            --muted: #9aa1a6;
            --ease: cubic-bezier(0.34, 1.56, 0.64, 1);
            --ease-in: cubic-bezier(0.4, 0, 1, 1);
            --white: #ffffff;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 25%, #0f3460 50%, #533483 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: auto;
            min-height: 100vh;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: linear-gradient(rgba(11, 12, 13, 0.96), rgba(11, 12, 13, 0.97));
            z-index: -2;
        }

        body::after {
            content: '';
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(circle at 15% 30%, rgba(201, 154, 91, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 85% 70%, rgba(83, 52, 131, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(0, 0, 0, 0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
            animation: gradientShift 8s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { filter: hue-rotate(0deg); }
            50% { filter: hue-rotate(10deg); }
        }

        .container {
            width: 100%;
            max-width: 420px;
            padding: 24px;
            margin: 48px auto;
            z-index: 10;
            position: relative;
        }


        .toggle-password {
            position: absolute;
            right: 12px;
            background: transparent;
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: 14px;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-wrapper { position: relative; }

        .auth-header {
            text-align: center;
            margin-bottom: 32px;
            animation: slideDownFade 0.8s var(--ease) both;
        }

        .logo-container {
            margin-bottom: 24px;
            animation: slideDownFade 0.8s var(--ease) 0.1s both;
            perspective: 1000px;
        }

        .logo {
            width: 85px;
            height: 85px;
            margin: 0 auto;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--wood), #48260f);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: var(--white);
            font-size: 28px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.7),
                0 0 50px rgba(201, 154, 91, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            overflow: hidden;
            position: relative;
            transition: all 0.6s var(--ease);
        }

        .logo:hover {
            transform: translateY(-8px);
            box-shadow: 
                0 40px 70px rgba(0, 0, 0, 0.8),
                0 0 70px rgba(201, 154, 91, 0.25);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 18px;
        }

        .logo::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), transparent);
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.6s var(--ease);
        }

        .logo:hover::before {
            opacity: 1;
        }

        .auth-header h1 {
            font-size: 32px;
            font-weight: 800;
            color: var(--white);
            margin: 18px 0 8px;
            letter-spacing: -1px;
            animation: slideDownFade 0.8s var(--ease) 0.15s both;
            background: linear-gradient(135deg, #fff 0%, #e0e0e0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .auth-header p {
            color: var(--muted);
            font-size: 14px;
            font-weight: 400;
            line-height: 1.6;
            animation: slideDownFade 0.8s var(--ease) 0.2s both;
            letter-spacing: 0.3px;
        }

        
        .form-container {
            background: linear-gradient(180deg, rgba(14, 15, 16, 0.98), rgba(19, 20, 21, 0.96));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 
                0 40px 80px rgba(0, 0, 0, 0.9),
                inset 0 1px 0 rgba(255, 255, 255, 0.1),
                0 0 40px rgba(201, 154, 91, 0.15);
            animation: popUpFade 0.8s var(--ease) 0.3s both;
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(201, 154, 91, 0.05), transparent);
            pointer-events: none;
        }

        .form-container > * {
            position: relative;
            z-index: 1;
        }

        .form-group {
            margin-bottom: 16px;
            animation: slideUpFade 0.6s var(--ease) both;
        }

        .form-container.hidden .form-group {
            animation: none;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            color: var(--white);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            opacity: 0.85;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            transition: all 0.3s var(--ease);
        }

        .input-wrapper i {
            position: absolute;
            left: 14px;
            color: var(--muted);
            pointer-events: none;
            transition: all 0.4s var(--ease);
            font-size: 16px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.04), rgba(255, 255, 255, 0.02));
            color: var(--white);
            font-size: 13px;
            font-weight: 500;
            transition: all 0.4s var(--ease);
            font-family: 'Inter', sans-serif;
            letter-spacing: 0.2px;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.07), rgba(255, 255, 255, 0.04));
            box-shadow: 
                0 0 0 4px rgba(201, 154, 91, 0.15),
                0 8px 24px rgba(201, 154, 91, 0.1);
            transform: translateY(-2px);
        }

        .input-wrapper:has(input:focus) i {
            color: var(--accent);
            transform: scale(1.2) translateX(2px);
        }

        
        .btn {
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.4s var(--ease);
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s var(--ease);
        }

        .btn:hover::before {
            transform: translateX(100%);
        }

        .btn.primary {
            background: linear-gradient(180deg, var(--accent), #b78645);
            color: var(--dark);
            box-shadow: 0 12px 40px rgba(201, 154, 91, 0.3);
            margin-bottom: 10px;
            font-weight: 900;
            letter-spacing: 1.2px;
        }

        .btn.primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 60px rgba(201, 154, 91, 0.4);
            background: linear-gradient(180deg, var(--accent-light), #c99a5b);
        }

        .btn.primary:active {
            transform: translateY(-2px);
        }

        .btn.social {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.03));
            color: var(--white);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            margin-bottom: 10px;
            font-weight: 700;
            transition: all 0.4s var(--ease);
        }

        .btn.guest-btn {
            margin-top: 8px;
        }

        .btn.social:hover {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.06));
            border-color: rgba(201, 154, 91, 0.3);
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.5);
            color: var(--accent);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }

        
        .divider {
            display: flex;
            align-items: center;
            margin: 24px 0;
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.05), transparent);
        }

        .divider::after {
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.05));
        }

        .divider span {
            padding: 0 12px;
        }

        
        .toggle-auth {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 0.3px;
        }

        .toggle-auth button {
            background: none;
            border: none;
            color: var(--accent);
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s var(--ease);
            font-size: 13px;
            position: relative;
            padding-bottom: 2px;
        }

        .toggle-auth button::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--accent);
            transition: width 0.4s var(--ease);
        }

        .toggle-auth button:hover {
            color: var(--accent-light);
        }

        .toggle-auth button:hover::after {
            width: 100%;
        }

        
        .message {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 12px;
            font-weight: 700;
            display: none;
            animation: slideDownFade 0.5s var(--ease);
            border-left: 4px solid;
            backdrop-filter: blur(10px);
        }

        .message.error {
            background: rgba(255, 107, 107, 0.15);
            color: #ff9999;
            border: 1px solid rgba(255, 107, 107, 0.3);
            border-left-color: #ff6b6b;
            display: block;
        }

        .message.success {
            background: rgba(76, 175, 80, 0.15);
            color: #90ee90;
            border: 1px solid rgba(76, 175, 80, 0.3);
            border-left-color: #4caf50;
            display: block;
        }

        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
            font-size: 12px;
            flex-wrap: wrap;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            padding: 0;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
            accent-color: var(--accent);
            border-radius: 6px;
            flex-shrink: 0;
            transition: all 0.3s var(--ease);
        }

        .checkbox-group input[type="checkbox"]:hover {
            border-color: var(--accent);
            box-shadow: 0 0 8px rgba(201, 154, 91, 0.2);
        }

        .checkbox-group label {
            margin: 0;
            text-transform: none;
            letter-spacing: normal;
            font-size: 12px;
            cursor: pointer;
            color: var(--muted);
            font-weight: 500;
        }

        .checkbox-group a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s var(--ease);
        }

        .checkbox-group a:hover {
            color: var(--accent-light);
            text-decoration: underline;
        }

        
        @keyframes slideDownFade {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUpFade {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes popUpFade {
            from {
                opacity: 0;
                transform: scale(0.92) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        
        .form-container.hidden {
            display: none;
        }

       
        @media (max-width: 520px) {
            .container {
                max-width: 100%;
                padding: 16px;
            }

            .form-container {
                padding: 24px;
                border-radius: 18px;
            }

            .auth-header h1 {
                font-size: 28px;
            }

            .logo {
                width: 75px;
                height: 75px;
                font-size: 24px;
            }

            .auth-header {
                margin-bottom: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="auth-header">
            
            <h1 id="formTitle">Welcome Back</h1>
            <p id="formSubtitle">Sign in to your Jazz Music account</p>
        </div>

        
        <div class="form-container" id="signInForm">
            <div id="signInMessage" class="message"></div>

            <form method="post" action="register.php" id="signInFormElement">
                <div class="form-group">
                    <label for="signin-email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="signin-email" name="email" placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="signin-password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="signin-password" name="password" placeholder="••••••••" required>
                        <button type="button" class="toggle-password" data-target="signin-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                    <a href="#" style="margin-left: auto;">Forgot password?</a>
                </div>

                <button type="submit" class="btn primary" name="signIn">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>

                <a href="home.php" class="btn social guest-btn" style="text-decoration:none">Continue as guest</a>
            </form>

            <div class="divider">
                <span>Or continue with</span>
            </div>

            <button type="button" class="btn social" id="googleBtn">
                <i class="fab fa-google"></i> Google
            </button>

            <button type="button" class="btn social">
                <i class="fab fa-apple"></i> Apple
            </button>

            <div class="toggle-auth">
                Don't have an account? <button type="button" id="toggleToSignUp">Sign up</button>
            </div>
        </div>

        
        <div class="form-container hidden" id="signUpForm">
            <div id="signUpMessage" class="message"></div>

            <form method="post" action="register.php" id="signUpFormElement">
                <div class="form-group">
                    <label for="signup-fname">First Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="signup-fname" name="fName" placeholder="John" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="signup-lname">Last Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="signup-lname" name="lName" placeholder="Doe" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="signup-email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="signup-email" name="email" placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="signup-password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="signup-password" name="password" placeholder="••••••••" required>
                        <button type="button" class="toggle-password" data-target="signup-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                </div>

                <button type="submit" class="btn primary" name="signUp">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>

                <a href="home.php" class="btn social" style="text-decoration:none;margin-top:8px;display:inline-block;text-align:center">Continue to shop</a>
            </form>

            <div class="divider">
                <span>Or sign up with</span>
            </div>

            <button type="button" class="btn social" id="googleBtnSignUp">
                <i class="fab fa-google"></i> Google
            </button>

            <button type="button" class="btn social">
                <i class="fab fa-apple"></i> Apple
            </button>

            <div class="toggle-auth">
                Already have an account? <button type="button" id="toggleToSignIn">Sign in</button>
            </div>
        </div>
    </div>

    <script>
        
        const signInForm = document.getElementById('signInForm');
        const signUpForm = document.getElementById('signUpForm');
        const toggleToSignUp = document.getElementById('toggleToSignUp');
        const toggleToSignIn = document.getElementById('toggleToSignIn');
        const formTitle = document.getElementById('formTitle');
        const formSubtitle = document.getElementById('formSubtitle');

        toggleToSignUp.addEventListener('click', (e) => {
            e.preventDefault();
            signInForm.classList.add('hidden');
            signUpForm.classList.remove('hidden');
            formTitle.textContent = 'Create Account';
            formSubtitle.textContent = 'Join Jazz Music and start shopping';
        });

        toggleToSignIn.addEventListener('click', (e) => {
            e.preventDefault();
            signUpForm.classList.add('hidden');
            signInForm.classList.remove('hidden');
            formTitle.textContent = 'Welcome Back';
            formSubtitle.textContent = 'Sign in to your Jazz Music account';
        });

        
        document.getElementById('googleBtn').addEventListener('click', () => {
          
            window.location.href = 'home.php';
        });

        document.getElementById('googleBtnSignUp').addEventListener('click', () => {
            window.location.href = 'home.php';
        });

       
        function showMessage(elementId, message, type) {
            const element = document.getElementById(elementId);
            element.textContent = message;
            element.className = `message ${type}`;
            element.style.display = 'block';
            
            setTimeout(() => {
                element.style.display = '';
            }, 4000);
        }

        
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.target;
                const input = document.getElementById(targetId);
                if(!input) return;
                if(input.type === 'password'){
                    input.type = 'text';
                    btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    input.type = 'password';
                    btn.innerHTML = '<i class="fas fa-eye"></i>';
                }
                input.focus();
            });
        });

        // Form Submission with AJAX (both sign-in and sign-up)
        async function postForm(formEl, messageElId) {
            const formData = new FormData(formEl);
            try {
                const response = await fetch(formEl.action || 'register.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                // If server returned JSON, parse it. If not, show raw text for debugging.
                const contentType = response.headers.get('content-type') || '';
                let data = {};
                if(contentType.includes('application/json')){
                    try { data = await response.json(); } catch(e){
                        showMessage(messageElId, '❌ Failed to parse JSON response', 'error');
                        return;
                    }
                } else {
                    // Non-JSON; read text and show
                    const text = await response.text();
                    showMessage(messageElId, 'Server response: ' + text, 'error');
                    return;
                }

                if(data && data.success) {
                    showMessage(messageElId, data.message || 'Success', 'success');
                    const redirect = data.redirect || 'home.php';
                    setTimeout(() => { window.location.href = redirect; }, 1200);
                } else {
                    const msg = (data && data.message) || '❌ Authentication failed';
                    showMessage(messageElId, msg, 'error');
                }
            } catch(error) {
                showMessage(messageElId, '❌ Network error: ' + (error.message || error), 'error');
            }
        }

        document.getElementById('signInFormElement').addEventListener('submit', function(e){
            e.preventDefault();
            postForm(this, 'signInMessage');
        });

        document.getElementById('signUpFormElement').addEventListener('submit', function(e){
            e.preventDefault();
            // simple client validation already done earlier; reuse postForm
            postForm(this, 'signUpMessage');
        });
    </script>
</body>
</html>