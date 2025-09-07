<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selamat Datang - Klinik Gigi Tony Wino</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            background-color: #f8f9fa;
        }
        .login-choice-card {
            width: 100%;
            max-width: 450px;
        }
    </style>
</head>
<body>
    <div class="card text-center shadow-lg login-choice-card">
        <div class="card-header">
            <h4 class="my-2">Klinik Gigi Tony Wino</h4>
        </div>
        <div class="card-body p-5">
            <h5 class="card-title mb-4">Login Sebagai?</h5>
            <div class="d-grid gap-3">
                <a href="login.html" class="btn btn-primary btn-lg">
                    <i class="fas fa-user me-2"></i>Login Pasien
                </a>
                <a href="login_staff.html" class="btn btn-dark btn-lg">
                    <i class="fas fa-user-shield me-2"></i>Login Staff
                </a>
            </div>
        </div>
        <div class="card-footer text-muted">
            &copy; <?php echo date("Y"); ?> Klinik Gigi Tony Wino
        </div>
    </div>
</body>
</html>