<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberShop - Componentes Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .card-img-top { height: 200px; object-fit: cover; }
        .navbar-brand { font-weight: bold; color: #00ffcc !important; }
        .hero-section {
            background: #1a1a1a;
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            border-bottom: 5px solid #00ffcc;
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow">
    <div class="container">
        <a class="navbar-brand" href="tienda.php">💻 CyberShop TFG</a>
        
        <div class="d-flex align-items-center">
            <form class="d-flex me-3" method="GET" action="tienda.php">
                <input class="form-control me-2" type="search" name="buscar" placeholder="Buscar hardware..." aria-label="Search">
                <button class="btn btn-outline-success" type="submit">Buscar</button>
            </form>

            <div class="me-3">
                <?php if(isset($_SESSION['usuario'])): ?>
                    <span class="text-light me-2">Hola, <strong><?php echo $_SESSION['usuario']; ?></strong></span>
                    <a href="logout.php" class="btn btn-sm btn-danger text-white">Salir</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-info text-info">Login</a>
                <?php endif; ?>
            </div>

            <a href="ver_carrito.php" class="btn btn-warning position-relative">
                🛒
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?php echo isset($_SESSION['carrito']) ? array_sum($_SESSION['carrito']) : 0; ?>
                </span>
            </a>
        </div>
    </div>
</nav>

<header class="hero-section text-center">
    <div class="container">
        <h1 class="display-3">Hardware de Alto Rendimiento</h1>
        <p class="lead">Entorno de Pruebas de Penetración y Ciberseguridad v1.0</p>
    </div>
</header>

<div class="container">
    <div class="row">
        <?php
        $conn = mysqli_connect("192.168.30.20", "db_user", "password123", "tfg_db");

        if (!$conn) {
            echo "<div class='alert alert-danger w-100'>Error: No se pudo conectar a la base de datos.</div>";
        } else {
            $busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';
            
            // ¡VULNERABLE! Esta es la línea mágica para tu ataque SQLi
            $query = "SELECT * FROM productos WHERE nombre LIKE '%$busqueda%'";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                while($prod = mysqli_fetch_assoc($result)) {
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm border-0">
                            <img src="<?php echo $prod['imagen_url']; ?>" class="card-img-top" alt="Producto">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title"><?php echo $prod['nombre']; ?></h5>
                                    <span class="badge bg-dark text-info"><?php echo $prod['categoria']; ?></span>
                                </div>
                                <p class="card-text text-muted flex-grow-1"><?php echo $prod['descripcion']; ?></p>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h4 text-primary mb-0"><?php echo $prod['precio']; ?>€</span>
                                    <a href="carrito.php?id=<?php echo $prod['id']; ?>" class="btn btn-primary">
                                        Añadir al Carrito
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo "<div class='col-12 text-center py-5'><h3>No hay resultados para '$busqueda'</h3></div>";
            }
            mysqli_close($conn);
        }
        ?>
    </div>
</div>

<footer class="bg-dark text-white text-center py-5 mt-5">
    <div class="container">
        <p class="mb-0">© 2026 CyberShop TFG - Isengard Infrastructure</p>
        <small class="text-muted">Aviso: Esta web contiene vulnerabilidades controladas para fines educativos.</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
