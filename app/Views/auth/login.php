<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= esc($shopName) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon-scissors.svg') ?>?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            background: radial-gradient(circle at top right, #232017 0%, #111111 55%, #090909 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #ffffff;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: rgba(24, 24, 27, 0.92);
            border: 1px solid rgba(212, 175, 55, 0.25);
            border-radius: 20px;
            padding: 36px 32px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .brand-badge {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: linear-gradient(135deg, #d4af37, #a67c10);
            color: #111111;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            margin: 0 auto 14px;
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.28);
        }
        .form-control {
            background-color: #111113;
            border: 1px solid #2e2e34;
            color: #ffffff;
            padding: 11px 14px;
            border-radius: 10px;
        }
        .form-control:focus {
            background-color: #111113;
            color: #ffffff;
            border-color: #d4af37;
            box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.18);
        }
        .form-control::placeholder {
            color: #71717a;
        }
        .btn-gold {
            background: linear-gradient(135deg, #d4af37, #c29922);
            color: #111111;
            font-weight: 800;
            border: none;
            border-radius: 10px;
            padding: 12px;
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, #e2be4b, #cfa428);
            color: #111111;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="brand-badge">
                <i class="bi bi-scissors"></i>
            </div>
            <h4 class="fw-bold mb-1"><?= esc($shopName) ?></h4>
            <p class="text-secondary small mb-0">Sistem Manajemen Barbershop & POS</p>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger border-0 py-2 px-3 small rounded-3 mb-3 js-auto-dismiss" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success border-0 py-2 px-3 small rounded-3 mb-3 js-auto-dismiss" role="alert">
                <i class="bi bi-check-circle me-1"></i>
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('login/process') ?>" method="post">
            <?= csrf_field() ?>

            <?php if (! empty($tenants) && count($tenants) > 1): ?>
            <div class="mb-3">
                <label for="loginTenant" class="form-label small text-light fw-semibold">
                    <i class="bi bi-building text-warning me-1"></i> Workspace / Outlet Barbershop
                </label>
                <?php if (! empty($subdomain_lock)): ?>
                    <input type="hidden" name="tenant_slug" value="<?= esc($selected_slug) ?>">
                    <input type="text" class="form-control" value="<?= esc($selected_slug) ?>" readonly>
                <?php else: ?>
                    <select id="loginTenant" name="tenant_slug" class="form-select bg-dark text-white border-secondary" style="padding: 10px 14px; border-radius: 10px;">
                        <?php foreach ($tenants as $t): ?>
                            <option value="<?= esc($t['slug']) ?>" <?= ($selected_slug === $t['slug']) ? 'selected' : '' ?>>
                                <?= esc($t['name']) ?> (<?= esc($t['slug']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <input type="hidden" name="tenant_slug" value="<?= esc($selected_slug ?? 'default') ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label for="loginUsername" class="form-label small text-light fw-semibold">Username</label>
                <input type="text" id="loginUsername" name="username" class="form-control" placeholder="Masukkan username" value="<?= esc(old('username') ?? '') ?>" required autocomplete="username" autofocus>
            </div>

            <div class="mb-4">
                <label for="loginPassword" class="form-label small text-light fw-semibold">Kata Sandi</label>
                <div class="input-group">
                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                    <button type="button" class="btn btn-outline-secondary border-secondary text-light" id="togglePwd" aria-label="Lihat sandi">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-gold w-100">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
            </button>
        </form>

        <div class="text-center mt-4 text-secondary" style="font-size: 0.78rem;">
            &copy; <?= date('Y') ?> <?= esc($shopName) ?>. All rights reserved.
        </div>
    </div>

    <script>
        document.getElementById('togglePwd').addEventListener('click', function () {
            const input = document.getElementById('loginPassword');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'bi bi-eye';
            }
        });

        // Auto-dismiss login flash alerts after 4 seconds
        document.querySelectorAll('.js-auto-dismiss').forEach(alertEl => {
            setTimeout(() => {
                if (!document.body.contains(alertEl)) return;
                alertEl.style.transition = 'opacity 0.35s ease';
                alertEl.style.opacity = '0';
                setTimeout(() => alertEl.remove(), 350);
            }, 4000);
        });
    </script>
</body>
</html>
