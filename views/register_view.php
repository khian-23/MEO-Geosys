<?php
/**
 * Registration View
 * Displays the registration form
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEO — GeoSys | Municipal Engineering Office</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --forest: #1a5c2e;
            --forest-deep: #0f3d1e;
            --forest-mid: #1e6e35;
            --forest-light: #2a8a44;
            --forest-pale: rgba(26,92,46,0.12);
            --gold: #d4a017;
            --gold-bright: #f0bc1e;
            --gold-pale: rgba(212,160,23,0.15);
            --gold-glow: rgba(240,188,30,0.25);
            --crimson: #9b1c1c;
            --crimson-mid: #b91c1c;
            --crimson-pale: rgba(155,28,28,0.12);
            --ivory: #faf6ee;
            --ivory-warm: #f5efe0;
            --cream: #ede5d0;
            --ink: #1a1208;
            --ink-soft: #2d2010;
            --muted: rgba(26,18,8,0.5);
            --muted-light: rgba(26,18,8,0.35);
            --border: rgba(26,92,46,0.18);
            --border-gold: rgba(212,160,23,0.3);
            --border-strong: rgba(26,92,46,0.32);
            --card-bg: rgba(255,255,255,0.6);
            --card-hover: rgba(255,255,255,0.75);
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Outfit', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
            --error-color: #b91c1c;
            --success-color: #1b5e20;
        }

        body {
            font-family: var(--font-body);
            background: linear-gradient(135deg, #1a5c2e 0%, #0f3d1e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--ink);
            line-height: 1.6;
        }

        .register-container {
            width: 100%;
            max-width: 500px;
            padding: 2rem;
        }

        .register-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 3rem 2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .register-header h1 {
            font-family: var(--font-display);
            font-size: 2.5rem;
            font-weight: 600;
            color: var(--forest-deep);
            margin-bottom: 0.5rem;
        }

        .register-header .subtitle {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--forest-deep);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-family: var(--font-body);
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--forest-mid);
        }

        .btn {
            width: 100%;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--forest-mid) 0%, var(--forest-deep) 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-family: var(--font-body);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .error-message {
            background: var(--error-color);
            color: white;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .success-message {
            background: var(--success-color);
            color: white;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .auth-link {
            text-align: center;
            margin-top: 1rem;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .auth-link a {
            color: var(--forest-light);
            text-decoration: none;
        }

        .auth-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1>MEO — GeoSys</h1>
                <p class="subtitle">Create Your Account</p>
            </div>

            <?php if ($regError): ?>
                <div class="error-message"><?php echo $regError; ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" class="form-control">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control">
                </div>
                  <div class="form-group">
                      <label for="address">Barangay</label>
                      <input type="text" id="address" name="address" class="form-control" placeholder="Enter your barangay">
                  </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn">Register</button>
            </form>

            <div class="auth-link">
                Already have an account? <a href="index.php?form=login">Sign in here</a>
            </div>
        </div>
    </div>
</body>
</html>