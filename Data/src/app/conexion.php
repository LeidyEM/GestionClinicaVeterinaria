<?php
use Psr\Container\ContainerInterface;

$container->set('base_datos_vet', function(ContainerInterface $c) {
    $conf = $c->get('config_bd');

    $opc = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        PDO::ATTR_EMULATE_PREPARES => false,
    ] + $c->get('pdo_ssl_options');

    $dsn = "mysql:host={$conf->host};port={$conf->port};dbname={$conf->database};charset={$conf->charset}";

    try {
        return new PDO($dsn, $conf->username, $conf->password, $opc);
    } catch (PDOException $e) {
        // El detalle queda en el log del servidor; al cliente no se le muestra
        error_log($e->getMessage());
        throw new RuntimeException('No fue posible conectar con la base de datos.', 0, $e);
    }
});
