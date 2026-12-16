<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/session.php';

if (isset($_SESSION['user_id'])) {

    switch ($_SESSION['role']) {

        case 'admin':
            header("Location: " . BASE_URL . "admin/dashboard.php");
            break;

        case 'guru':
            header("Location: " . BASE_URL . "guru/dashboard.php");
            break;

        case 'siswa':
            header("Location: " . BASE_URL . "siswa/dashboard.php");
            break;
    }

    exit;
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login - <?= APP_NAME ?></title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/sb-admin-2.css">

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/vendor/fontawesome-free/css/all.min.css">

    <style>

        body {
            min-height: 100vh;
            background: linear-gradient(
                135deg,
                #198754,
                #ffc107
            );

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .login-header {
            background: #198754;
            color: white;
            text-align: center;
            padding: 30px 20px;
        }

        .login-header img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 10px;
        }

        .login-body {
            padding: 30px;
            background: white;
        }

        .form-control {
            height: 48px;
        }

        .btn-login {
            height: 48px;
            background: #198754;
            border: none;
            color: white;
            font-weight: 600;
        }

        .btn-login:hover {
            background: #157347;
            color: white;
        }

        .input-group-text {
            background: #f8f9fa;
        }

        .footer-login {
            text-align: center;
            margin-top: 20px;
            color: #6c757d;
            font-size: 13px;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="card login-card mx-auto">

        <div class="login-header">

            <img
                src="<?= BASE_URL ?>assets/img/logo.png"
                alt="Logo"
                onerror="this.style.display='none';"
            >

            <h4 class="mb-1">
                <?= APP_NAME ?>
            </h4>

            <small>
                Sistem Computer Based Test
            </small>

        </div>

        <div class="login-body">

            <h5 class="text-center mb-4">
                Login
            </h5>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <form
                action="<?= BASE_URL ?>auth/proses_login.php"
                method="POST"
            >

                <div class="form-group mb-3">

                    <label>
                        Username
                    </label>

                    <div class="input-group">

                        <div class="input-group-prepend">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                        </div>

                        <input
                            type="text"
                            name="username"
                            class="form-control"
                            placeholder="Masukkan username"
                            autocomplete="username"
                            required
                        >

                    </div>

                </div>


                <div class="form-group mb-4">

                    <label>
                        Password
                    </label>

                    <div class="input-group">

                        <div class="input-group-prepend">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                        </div>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >

                        <div class="input-group-append">

                            <button
                                type="button"
                                class="btn btn-light"
                                onclick="togglePassword()"
                            >
                                <i
                                    class="fas fa-eye"
                                    id="eyeIcon"
                                ></i>
                            </button>

                        </div>

                    </div>

                </div>


                <button
                    type="submit"
                    class="btn btn-login btn-block w-100"
                >

                    <i class="fas fa-sign-in-alt"></i>

                    Login

                </button>

            </form>

            <div class="footer-login">

                &copy; <?= date('Y') ?> <?= SCHOOL_NAME ?>

            </div>

        </div>

    </div>

</div>


<script>

function togglePassword() {

    const password =
        document.getElementById('password');

    const icon =
        document.getElementById('eyeIcon');

    if (password.type === 'password') {

        password.type = 'text';

        icon.classList.remove('fa-eye');

        icon.classList.add('fa-eye-slash');

    } else {

        password.type = 'password';

        icon.classList.remove('fa-eye-slash');

        icon.classList.add('fa-eye');

    }
}

</script>

</body>

</html>