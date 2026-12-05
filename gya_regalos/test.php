<!-- con esto se hace la prueba para saber si la conexion si sirve, 
 para saber si esta bien pones localhost:8080/gya_regalos/test.php 
 ( gya_regalos pq es el nombre de la carpeta y test.php pq ese es el nombre del archivo) en 
 el buscador de google y si te da el mensaje de Conexión exitosa 
y la lista de tablas, entonces todo esta bien  -->
<?php
require_once 'config/conexion.php';

echo "<br><hr>";

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<h3>¡Conexión exitosa a la base de datos 'gya_regalos'! </h3>";
    
    if (count($tablas) > 0) {
        echo "<p>Las tablas en la base de datos son:</p><ul>";
        foreach ($tablas as $tabla) {
            echo "<li><strong>$tabla</strong></li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'> La conexión funciona, pero la base de datos 'gya_regalos' está vacía (no se han importado las tablas aún).</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color: red;'>Error en la consulta: " . $e->getMessage() . "</p>";
}
?>