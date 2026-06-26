<?php
// generar_hash.php - ELIMINAR DESPUÉS DE USAR
$password = 'Admin123*';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Hash generado:</h2>";
echo "<textarea style='width:100%;height:80px;font-family:monospace;'>$hash</textarea>";
echo "<p><b>Contraseña:</b> $password</p>";
echo "<p><b>Costo:</b> " . password_get_info($hash)['options']['cost'] . "</p>";
echo "<hr>";
echo "<p style='color:red;'><b>⚠️ IMPORTANTE:</b> Elimina este archivo después de usarlo por seguridad.</p>";