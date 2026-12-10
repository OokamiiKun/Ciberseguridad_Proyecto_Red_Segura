<?php
session_start();
if (isset($_POST['login'])) {
    $conn = mysqli_connect("192.168.30.20", "db_user", "password123", "tfg_db");
    $user = $_POST['usuario'];
    $pass = $_POST['password'];
    // VULNERABILIDAD SQLi AQUÍ (Bypass):
    $query = "SELECT * FROM usuarios WHERE nombre = '$user' AND password = '$pass'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $_SESSION['usuario'] = $user;
        header("Location: tienda.php");
    } else { $error = "Credenciales incorrectas."; }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - CyberShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center" style="height: 100vh;">
    <div class="container text-center">
        <div class="card mx-auto shadow-lg" style="max-width: 400px;">
            <div class="card-body p-5">
                <h3 class="mb-4">Iniciar Sesión</h3>
                <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                <form method="POST">
                    <input type="text" name="usuario" class="form-control mb-3" placeholder="Usuario" required>
                    <input type="password" name="password" class="form-control mb-4" placeholder="Contraseña" required>
                    <button type="submit" name="login" class="btn btn-primary w-100">Entrar</button>
                </form>
                <a href="tienda.php" class="d-block mt-3 small text-muted">Volver a la tienda</a>
            </div>
        </div>
    </div>
</body>
</html>
