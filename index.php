<?php require_once 'auth_process.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Pendukung Keputusan - Bengkel AS Motor</title>
    <meta name="description" content="Masuk ke sistem pendukung keputusan prioritas servis Bengkel AS Motor menggunakan metode TOPSIS.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">

    <div class="login-page-wrapper">

        <!-- LEFT SIDE: Branding & Info -->
        <div class="login-branding-side">
            <div class="branding-content">
                <div class="branding-logo-group">
                    <div class="branding-icon">
                        <i class="fas fa-screwdriver-wrench"></i>
                    </div>
                    <div class="branding-text">
                        <h1>AS Motor</h1>
                        <span>SPK Prioritas Servis</span>
                    </div>
                </div>

                <h2 class="branding-headline">
                    Urutan Servis Motor<br>Berdasarkan Data,<br><span>Bukan Perkiraan.</span>
                </h2>
                <p class="branding-description">
                    Sistem Pendukung Keputusan menggunakan metode TOPSIS untuk menentukan urutan prioritas pengerjaan servis secara cepat, transparan, dan adil.
                </p>

                <div class="branding-features">
                    <div class="branding-feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span>Metode TOPSIS Modern</span>
                    </div>
                    <div class="branding-feature-item">
                        <i class="fas fa-circle-check"></i>
                        <span>Hasil Real-Time & Transparan</span>
                    </div>
                    <div class="branding-feature-item">
                        <i class="fas fa-screwdriver-wrench"></i>
                        <span>Efisiensi Kerja Mekanik</span>
                    </div>
                </div>
            </div>

            <!-- Decorative glowing orbs -->
            <div class="branding-orb branding-orb-1"></div>
            <div class="branding-orb branding-orb-2"></div>
        </div>

        <!-- RIGHT SIDE: Auth Form -->
        <div class="login-form-side">
            <div class="auth-form-container">

                <!-- LOGIN PANEL -->
                <div class="auth-panel active" id="login-panel">
                    <h2>Bengkel <span>AS Motor</span></h2>
                    <p>Silakan masuk untuk mengelola prioritas servis</p>
                    
                    <?php if ($login_error): ?>
                        <div class="auth-alert auth-alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <div><?= $login_error ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="index.php?action=login">
                        <div class="form-group">
                            <label for="login-username">Username</label>
                            <div class="input-group">
                                <span><i class="fas fa-user"></i></span>
                                <input type="text" name="username" id="login-username" placeholder="Masukkan username" required autocomplete="username" value="<?= isset($_POST['username']) && $login_error ? htmlspecialchars($_POST['username']) : '' ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="login-password">Kata Sandi</label>
                            <div class="input-group">
                                <span><i class="fas fa-lock"></i></span>
                                <input type="password" name="password" id="login-password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                            </div>
                        </div>
                        
                        <button type="submit" name="login" class="btn-auth-submit">Masuk</button>
                    </form>

                </div>

            </div>

            <div class="login-footer-text">
                &copy; 2026 Sistem Pendukung Keputusan Bengkel AS Motor
            </div>
        </div>

    </div>

</body>
</html>