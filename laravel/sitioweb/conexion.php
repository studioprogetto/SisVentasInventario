<?php
$connection=require __DIR__.'/mi_sistema_mvc/config/catalog-local.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
try {
    $conexion=new mysqli($connection['HOST'],$connection['USER'],$connection['PASS'],$connection['NAME']);
    $conexion->set_charset('utf8mb4');
    $conexion->query("SET time_zone='-05:00'");
} catch(mysqli_sql_exception $exception) {
    error_log('Public catalog database unavailable.');
    http_response_code(503);
    exit('El catálogo no está disponible temporalmente. Intenta nuevamente en un momento.');
}
