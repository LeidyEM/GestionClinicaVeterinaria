<?php
use Psr\Container\ContainerInterface;

// Igual que en CitasMedicas: DB_PORT y DB_SSL permiten usar una base de datos en la nube
// (Aiven, Azure...). En Docker Compose no hacen falta y se usan los valores por defecto.
$container->set('config_bd', function() {
    return (object) [
        'host' => $_ENV['DB_HOST'],
        'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
        'username' => $_ENV['DB_USER'],
        'password' => $_ENV['DB_PASSW'],
        'database' => $_ENV['DB_NAME'],
        'charset' => 'utf8mb4',
        'ssl' => filter_var($_ENV['DB_SSL'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'ssl_ca' => $_ENV['DB_SSL_CA'] ?? '',
    ];
});

// Opciones de PDO para conectarse con TLS (las comparten conexion.php y eloquent.php)
$container->set('pdo_ssl_options', function(ContainerInterface $c) {
    $conf = $c->get('config_bd');
    if (!$conf->ssl) {
        return [];
    }
    $attrCa = defined('Pdo\Mysql::ATTR_SSL_CA') ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
    $attrVerify = defined('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
        ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
    $conCa = $conf->ssl_ca !== '';
    return [
        $attrCa => $conCa ? $conf->ssl_ca : '/etc/ssl/certs/ca-certificates.crt',
        $attrVerify => $conCa,
    ];
});
