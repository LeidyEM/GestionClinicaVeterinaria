<?php
$container->set('config', function(){
    return (object) [
        'api_data' => rtrim($_ENV['API_DATA'],'/'),
        'key' => $_ENV['KEY'],
        'timeout' =>(float) ($_ENV['API_TIMEOUT'] ?? 5),
        'jwt_ttl' => (int) ($_ENV['JWT_TTL'] ?? 3600),
        // Vida máxima del token de refresco (por defecto 8 horas, una jornada)
        'refresh_ttl' => (int) ($_ENV['REFRESH_TTL'] ?? 28800),
    ];
});

$container->set(\App\Services\LimiteIntentos::class, function(){
    return new \App\Services\LimiteIntentos();
});

$container->set(\App\Services\DataService::class, function($container){
    return new \App\Services\DataService($container->get('config'));
});

$container->set(\App\Services\AgendaService::class, function($container){
    return new \App\Services\AgendaService($container->get(\App\Services\DataService::class));
});
