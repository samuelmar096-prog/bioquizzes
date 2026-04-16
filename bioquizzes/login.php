<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | bioquizzes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-login">

    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">BIO<span>QUIZZES</span></a>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-light btn-sm">Volver al Inicio</a>
            </div>
        </div>
    </nav>

    <div class="container d-flex align-items-center justify-content-center" style="min-height: 80vh;">
        <div class="col-md-4">
            <div class="card p-4 shadow-lg">
                <div class="card-line mb-4"></div>
                <h3 class="fw-bold mb-4">IDENTIFICARSE</h3>
                
                <form action="procesar_login.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">CORREO ELECTRÓNICO</label>
                        <input type="email" name="email" class="form-control" placeholder="nombre@ejemplo.com" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-secondary">CONTRASEÑA</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    
                    <button class="btn btn-primary w-100 py-2 mb-3">INGRESAR</button>
                </form>

                <div class="text-center mt-2">
                    <p class="small text-secondary">¿No tienes cuenta? 
                        <a href="register.php" class="text-green text-decoration-none fw-bold">Regístrate aquí</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <footer class="py-4 text-center text-secondary">
        <small>&copy; 2026 Universidad Virtual</small>
    </footer>

</body>
</html>