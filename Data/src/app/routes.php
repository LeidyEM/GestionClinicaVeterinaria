<?php

namespace App\controllers;

use Slim\Routing\RouteCollectorProxy;

// Prueba de vida (la usan los servicios en la nube para saber si el contenedor responde)
$app->get('/', function ($request, $response) {
    $response->getBody()->write('Capa de datos: OK');
    return $response;
});

$app->group('/api', function(RouteCollectorProxy $api) {

    //Seguridad
    $api->group('/auth', function(RouteCollectorProxy $endpoint) {
        $endpoint->post('/credentials', Auth::class . ':credentials');
        $endpoint->put('/tkref/{id}', Auth::class . ':updateTokenRef');         // guarda o borra el token de refresco
        $endpoint->post('/verify_token/{id}', Auth::class . ':verifyToken');    // valida el token de refresco
    });

    $api->group('/roles', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Rol::class . ':read');
    });

    $api->group('/usuarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Usuario::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Usuario::class . ':filter');
        $endpoint->put('/{id}', Usuario::class . ':update');
    });

    //Personas
    $api->group('/personal', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Personal::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Personal::class . ':filter');
        $endpoint->post('', Personal::class . ':create');
        $endpoint->put('/{id}', Personal::class . ':update');
        $endpoint->delete('/{id}', Personal::class . ':delete');
    });

    $api->group('/veterinarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Veterinario::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Veterinario::class . ':filter');
        $endpoint->post('', Veterinario::class . ':create');
        $endpoint->put('/{id}', Veterinario::class . ':update');
        $endpoint->delete('/{id}', Veterinario::class . ':delete');
    });

    $api->group('/duenos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Dueno::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Dueno::class . ':filter');
        $endpoint->post('', Dueno::class . ':create');
        $endpoint->post('/{id}/usuario', Dueno::class . ':createAccount');
        $endpoint->put('/{id}', Dueno::class . ':update');
        $endpoint->delete('/{id}', Dueno::class . ':delete');
    });

    //Horarios y calendario
    $api->group('/horarios-atencion', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HorarioAtencion::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', HorarioAtencion::class . ':filter');
        $endpoint->post('', HorarioAtencion::class . ':create');
        $endpoint->put('/{id}', HorarioAtencion::class . ':update');
        $endpoint->delete('/{id}', HorarioAtencion::class . ':delete');
    });

    $api->group('/horarios-veterinario', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HorarioVeterinario::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', HorarioVeterinario::class . ':filter');
        $endpoint->post('', HorarioVeterinario::class . ':create');
        $endpoint->put('/{id}', HorarioVeterinario::class . ':update');
        $endpoint->delete('/{id}', HorarioVeterinario::class . ':delete');
    });

    $api->group('/ausencias-veterinario', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', AusenciaVeterinario::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', AusenciaVeterinario::class . ':filter');
        $endpoint->post('', AusenciaVeterinario::class . ':create');
        $endpoint->put('/{id}', AusenciaVeterinario::class . ':update');
        $endpoint->delete('/{id}', AusenciaVeterinario::class . ':delete');
    });

    $api->group('/feriados', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Feriado::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Feriado::class . ':filter');
        $endpoint->post('', Feriado::class . ':create');
        $endpoint->put('/{id}', Feriado::class . ':update');
        $endpoint->delete('/{id}', Feriado::class . ':delete');
    });

    //Mascotas
    $api->group('/especies', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Especie::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Especie::class . ':filter');
        $endpoint->post('', Especie::class . ':create');
        $endpoint->put('/{id}', Especie::class . ':update');
        $endpoint->delete('/{id}', Especie::class . ':delete');
    });

    $api->group('/razas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Raza::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Raza::class . ':filter');
        $endpoint->post('', Raza::class . ':create');
        $endpoint->put('/{id}', Raza::class . ':update');
        $endpoint->delete('/{id}', Raza::class . ':delete');
    });

    $api->group('/mascotas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Mascota::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Mascota::class . ':filter');
        $endpoint->post('', Mascota::class . ':create');
        $endpoint->post('/{id}/foto', Mascota::class . ':uploadPhoto');
        $endpoint->put('/{id}', Mascota::class . ':update');
        $endpoint->delete('/{id}', Mascota::class . ':delete');
    });

    //Servicios y citas
    $api->group('/servicios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Servicio::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Servicio::class . ':filter');
        $endpoint->post('', Servicio::class . ':create');
        $endpoint->put('/{id}', Servicio::class . ':update');
        $endpoint->delete('/{id}', Servicio::class . ':delete');
    });

    $api->group('/citas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Citas::class . ':filter');
        $endpoint->get('/mascota/{id}', Citas::class . ':readMascota');
        $endpoint->get('/veterinario/{id}', Citas::class . ':readVeterinario');
        $endpoint->get('/dueno/{id}', Citas::class . ':readDueno');
        $endpoint->get('/agenda/{fecha}', Citas::class . ':agenda');
        $endpoint->get('/{id}', Citas::class . ':read');
        $endpoint->post('', Citas::class . ':create');
        $endpoint->put('/{id}', Citas::class . ':update');
        $endpoint->delete('/{id}', Citas::class . ':delete');

        $endpoint->get('/{id}/servicios', CitaServicio::class . ':read');
        $endpoint->post('/{id}/servicios', CitaServicio::class . ':create');
        $endpoint->delete('/{id}/servicios/{servicio_id}', CitaServicio::class . ':delete');

        $endpoint->get('/{id}/medicamentos', CitaMedicamento::class . ':read');
        $endpoint->put('/{id}/medicamentos', CitaMedicamento::class . ':replace');
    });

    //Inventario de medicamentos
    $api->get('/marcas', Medicamento::class . ':marcas');
    $api->get('/categorias-medicamento', Medicamento::class . ':categorias');

    $api->group('/medicamentos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Medicamento::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Medicamento::class . ':filter');
        $endpoint->post('', Medicamento::class . ':create');
        $endpoint->put('/{id}', Medicamento::class . ':update');
        $endpoint->put('/{id}/entrada', Medicamento::class . ':entrada');
        $endpoint->delete('/{id}', Medicamento::class . ':delete');
    });

    //Ventas sin cita (mostrador)
    $api->group('/ventas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Venta::class . ':filter');
        $endpoint->get('/{id}', Venta::class . ':read');
        $endpoint->post('', Venta::class . ':create');
        $endpoint->put('/{id}/entregar', Venta::class . ':entregar');
        $endpoint->put('/{id}/cancelar', Venta::class . ':cancelar');
    });

    //Reportes
    $api->group('/reportes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/citas-periodo', Reporte::class . ':citasPeriodo');
        $endpoint->get('/servicios', Reporte::class . ':servicios');
        $endpoint->get('/productos', Reporte::class . ':productos');
        $endpoint->get('/ingresos-mensuales', Reporte::class . ':ingresosMensuales');
        $endpoint->get('/citas-veterinario', Reporte::class . ':citasVeterinario');
        $endpoint->get('/mascotas-especie', Reporte::class . ':mascotasEspecie');
    });
});
