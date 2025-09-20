<?php
session_start();

// Registrar el logout en logs si es necesario (opcional)
if (isset($_SESSION['usuario_id'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Usuario desconocido';
    
    // Log de cierre de sesión (opcional - para auditoría)
    error_log("Logout: Usuario $nombre_usuario (ID: $usuario_id) cerró sesión el " . date('Y-m-d H:i:s'));
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, también borrar la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destruir la sesión
session_destroy();

// Prevenir caché del navegador
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Redirigir al login con mensaje de logout exitoso
header("Location: ../index.php?logout=1");
exit();
?>