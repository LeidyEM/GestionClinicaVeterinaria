<?php

namespace App\controllers;

use App\Middleware\Roles;
use Slim\Routing\RouteCollectorProxy;

const ADMIN = 'Administrador';
const RECEP = 'Recepcionista';
const VET = 'Veterinario';
const CLIENTE = 'Cliente';

// Fotos de las mascotas (públicas: las usan las etiquetas <img>, que no envían el token)
$app->get('/uploads/mascotas/{archivo}', Archivos::class . ':mascota');

$app->group('/api', function(RouteCollectorProxy $api) {

    //Sesión
    $api->post('/auth/login', Auth::class . ':credentials');                 // público
    $api->post('/auth/register', Auth::class . ':register');                 // público: registro de clientes
    $api->patch('/auth/refresh-session/{id}', Auth::class . ':refreshSession'); // público: exige el token de refresco
    // Estas tres se permiten aunque la contraseña sea temporal (true); las demás exigen cambiarla primero
    $api->delete('/auth/loggout/{id}', Auth::class . ':loggout')->add(new Roles([ADMIN, RECEP, VET, CLIENTE], true));
    $api->get('/auth/me', Auth::class . ':me')->add(new Roles([ADMIN, RECEP, VET, CLIENTE], true));
    $api->put('/auth/password', Auth::class . ':password')->add(new Roles([ADMIN, RECEP, VET, CLIENTE], true));

    //Usuarios y personal (administrador) 
    $api->group('/usuarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Usuarios::class . ':read');
        $endpoint->get('/filter/{offset}/{size}', Usuarios::class . ':filter');
        $endpoint->put('/{id}', Usuarios::class . ':update');
    })->add(new Roles([ADMIN]));

    $api->group('/personal', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Personal::class . ':read');
        $endpoint->get('/filter/{offset}/{size}', Personal::class . ':filter');
        $endpoint->post('', Personal::class . ':create');
        $endpoint->put('/{id}', Personal::class . ':update');
        $endpoint->delete('/{id}', Personal::class . ':delete');
    })->add(new Roles([ADMIN]));

    //Especialidades (lista fija: Medicina General es la de "cualquier veterinario")
    $api->get('/especialidades', Veterinario::class . ':especialidades')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));

    //Veterinarios, horarios y ausencias
    $api->group('/veterinarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Veterinario::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Veterinario::class . ':filter')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->post('', Veterinario::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', Veterinario::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', Veterinario::class . ':delete')->add(new Roles([ADMIN]));
    });

    $api->group('/horarios-veterinario', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HorarioVeterinario::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', HorarioVeterinario::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', HorarioVeterinario::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', HorarioVeterinario::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', HorarioVeterinario::class . ':delete')->add(new Roles([ADMIN]));
    });

    $api->group('/ausencias-veterinario', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', AusenciaVeterinario::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', AusenciaVeterinario::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', AusenciaVeterinario::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', AusenciaVeterinario::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', AusenciaVeterinario::class . ':delete')->add(new Roles([ADMIN]));
    });

    //Horario de la clínica y feriados 
    $api->group('/horarios-atencion', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HorarioAtencion::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', HorarioAtencion::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', HorarioAtencion::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', HorarioAtencion::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', HorarioAtencion::class . ':delete')->add(new Roles([ADMIN]));
    });

    $api->group('/feriados', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Feriado::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', Feriado::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', Feriado::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', Feriado::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', Feriado::class . ':delete')->add(new Roles([ADMIN]));
    });

    //Servicios
    $api->group('/servicios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Servicio::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', Servicio::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', Servicio::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', Servicio::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', Servicio::class . ':delete')->add(new Roles([ADMIN]));
    });

    //Inventario de medicamentos: el administrador lo mantiene; recepción y veterinarios consultan
    $api->get('/marcas', Medicamento::class . ':marcas')->add(new Roles([ADMIN]));
    $api->get('/categorias-medicamento', Medicamento::class . ':categorias')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));

    $api->group('/medicamentos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Medicamento::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/filter/{offset}/{size}', Medicamento::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', Medicamento::class . ':create')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}', Medicamento::class . ':update')->add(new Roles([ADMIN]));
        $endpoint->put('/{id}/entrada', Medicamento::class . ':entrada')->add(new Roles([ADMIN]));
        $endpoint->delete('/{id}', Medicamento::class . ':delete')->add(new Roles([ADMIN]));
    });

    //Ventas sin cita: administración y recepción venden en mostrador y entregan pedidos en línea.
    //El cliente encarga productos de venta libre y ve solo sus compras.
    $api->group('/ventas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{size}', Venta::class . ':filter')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->get('/{id}', Venta::class . ':read')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->post('', Venta::class . ':create')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}/entregar', Venta::class . ':entregar')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}/cancelar', Venta::class . ':cancelar')->add(new Roles([ADMIN, RECEP, CLIENTE]));
    });

    //Tienda en línea: catálogo de venta libre y pedido para retirar en la clínica
    $api->get('/tienda/productos', Venta::class . ':tienda')->add(new Roles([ADMIN, RECEP, CLIENTE]));
    $api->post('/pedidos', Venta::class . ':pedir')->add(new Roles([CLIENTE]));

    //Clientes (dueños de las mascotas)
    $api->group('/duenos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Dueno::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Dueno::class . ':filter')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->post('', Dueno::class . ':create')->add(new Roles([ADMIN, RECEP]));
        $endpoint->post('/{id}/usuario', Dueno::class . ':createAccount')->add(new Roles([ADMIN, RECEP]));
        $endpoint->post('/{id}/password', Dueno::class . ':resetPassword')->add(new Roles([ADMIN, RECEP]));  // contraseña temporal nueva
        $endpoint->put('/{id}', Dueno::class . ':update')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->delete('/{id}', Dueno::class . ':delete')->add(new Roles([ADMIN, RECEP]));
    });

    //Mascotas, especies y razas
    $api->group('/especies', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Especie::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Especie::class . ':filter')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->post('', Especie::class . ':create')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}', Especie::class . ':update')->add(new Roles([ADMIN, RECEP]));
        $endpoint->delete('/{id}', Especie::class . ':delete')->add(new Roles([ADMIN, RECEP]));
    });

    $api->group('/razas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Raza::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Raza::class . ':filter')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->post('', Raza::class . ':create')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}', Raza::class . ':update')->add(new Roles([ADMIN, RECEP]));
        $endpoint->delete('/{id}', Raza::class . ':delete')->add(new Roles([ADMIN, RECEP]));
    });

    $api->group('/mascotas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Mascota::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Mascota::class . ':filter')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->post('', Mascota::class . ':create')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->post('/{id}/foto', Mascota::class . ':uploadPhoto')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->put('/{id}', Mascota::class . ':update')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->delete('/{id}', Mascota::class . ':delete')->add(new Roles([ADMIN, RECEP, CLIENTE]));
    });

    //Citas
    $api->group('/citas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/disponibilidad', Citas::class . ':disponibilidad')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->get('/filter/{offset}/{size}', Citas::class . ':filter')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/mascota/{id}', Citas::class . ':readMascota')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->get('/veterinario/{id}', Citas::class . ':readVeterinario')->add(new Roles([ADMIN, RECEP, VET]));
        $endpoint->get('/dueno/{id}', Citas::class . ':readDueno')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->get('/{id}', Citas::class . ':read')->add(new Roles([ADMIN, RECEP, VET, CLIENTE]));
        $endpoint->post('', Citas::class . ':create')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->put('/{id}/reprogramar', Citas::class . ':reprogramar')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}/reasignar', Citas::class . ':reasignar')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}/cancelar', Citas::class . ':cancelar')->add(new Roles([ADMIN, RECEP, CLIENTE]));
        $endpoint->put('/{id}/no-asistio', Citas::class . ':noAsistio')->add(new Roles([ADMIN, RECEP]));
        $endpoint->put('/{id}/atender', Citas::class . ':atender')->add(new Roles([ADMIN, VET]));
    });

    //Dashboard y reportes
    $api->get('/dashboard', Dashboard::class . ':read')->add(new Roles([ADMIN, RECEP, VET]));

    $api->group('/reportes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/citas-periodo', Reporte::class . ':citasPeriodo');
        $endpoint->get('/servicios', Reporte::class . ':servicios');
        $endpoint->get('/productos', Reporte::class . ':productos');
        $endpoint->get('/ingresos-mensuales', Reporte::class . ':ingresosMensuales');
        $endpoint->get('/citas-veterinario', Reporte::class . ':citasVeterinario');
        $endpoint->get('/mascotas-especie', Reporte::class . ':mascotasEspecie');
    })->add(new Roles([ADMIN]));
});
