<?php
/**
 * MODELO: conexión a la base de datos.
 * Las credenciales se obtienen de config/config.php.
 */

function conectarBaseDatos(array $config): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $connection = new mysqli(
            $config['db']['host'],
            $config['db']['user'],
            $config['db']['pass'],
            $config['db']['name']
        );

        $connection->set_charset('utf8mb4');

        return $connection;

    } catch (mysqli_sql_exception $e) {
        error_log(
            'Error de conexión MySQL: ' . $e->getMessage()
        );

        throw $e;
    }
}
