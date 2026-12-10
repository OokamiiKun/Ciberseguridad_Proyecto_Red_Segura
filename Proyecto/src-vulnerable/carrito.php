<?php
session_start();
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }
    if (isset($_SESSION['carrito'][$id])) { $_SESSION['carrito'][$id]++; } 
    else { $_SESSION['carrito'][$id] = 1; }
}
header("Location: tienda.php");
exit();
?>
