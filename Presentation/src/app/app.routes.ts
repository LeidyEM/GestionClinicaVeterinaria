import { Routes } from '@angular/router';
import { authGuard } from './shared/helpers/guards/auth-guard';
import { loginGuard } from './shared/helpers/guards/login-guard';
import { Roles, TODOS } from './shared/models/roles';

const { Admin, Recepcion, Veterinario } = Roles;

export const routes: Routes = [
    // Públicas (solo sin sesión; con sesión, loginGuard manda a /home)
    { path: '', pathMatch: 'full', canActivate: [loginGuard],
        loadComponent: () => import('./components/inicio-publico-component/inicio-publico-component').then(m => m.InicioPublicoComponent) },
    { path: 'login', canActivate: [loginGuard],
        loadComponent: () => import('./components/login-component/login-component').then(m => m.LoginComponent) },
    { path: 'registro', canActivate: [loginGuard],
        loadComponent: () => import('./components/registro-component/registro-component').then(m => m.RegistroComponent) },

    // Contraseña temporal: el cliente debe cambiarla antes de usar el sistema
    { path: 'cambiar-password', canActivate: [authGuard], data: { role: TODOS },
        loadComponent: () => import('./components/cambiar-password-component/cambiar-password-component').then(m => m.CambiarPasswordComponent) },

    // Todos los roles
    { path: 'home', canActivate: [authGuard], data: { role: TODOS },
        loadComponent: () => import('./components/home-component/home-component').then(m => m.HomeComponent) },
    { path: 'perfil', canActivate: [authGuard], data: { role: TODOS },
        loadComponent: () => import('./components/perfil-component/perfil-component').then(m => m.PerfilComponent) },
    { path: 'citas', canActivate: [authGuard], data: { role: TODOS },
        loadComponent: () => import('./components/citas-component/citas-component').then(m => m.CitasComponent) },
    { path: 'mascotas', canActivate: [authGuard], data: { role: TODOS },
        loadComponent: () => import('./components/mascota-component/mascota-component').then(m => m.MascotaComponent) },

    // Personal de la clínica
    { path: 'duenos', canActivate: [authGuard], data: { role: [Admin, Recepcion, Veterinario] },
        loadComponent: () => import('./components/dueno-component/dueno-component').then(m => m.DuenoComponent) },
    { path: 'catalogos', canActivate: [authGuard], data: { role: [Admin, Recepcion] },
        loadComponent: () => import('./components/catalogo-component/catalogo-component').then(m => m.CatalogoComponent) },
    { path: 'inventario', canActivate: [authGuard], data: { role: [Admin, Recepcion] },
        loadComponent: () => import('./components/inventario-component/inventario-component').then(m => m.InventarioComponent) },
    { path: 'tienda', canActivate: [authGuard], data: { role: [Roles.Cliente] },
        loadComponent: () => import('./components/tienda-component/tienda-component').then(m => m.TiendaComponent) },
    { path: 'mis-pedidos', canActivate: [authGuard], data: { role: [Roles.Cliente] },
        loadComponent: () => import('./components/mis-pedidos-component/mis-pedidos-component').then(m => m.MisPedidosComponent) },
    { path: 'ventas', canActivate: [authGuard], data: { role: [Admin, Recepcion] },
        loadComponent: () => import('./components/ventas-component/ventas-component').then(m => m.VentasComponent) },

    // Administrador
    { path: 'veterinarios', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/veterinario-component/veterinario-component').then(m => m.VeterinarioComponent) },
    { path: 'servicios', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/servicio-component/servicio-component').then(m => m.ServicioComponent) },
    { path: 'horario', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/horario-component/horario-component').then(m => m.HorarioComponent) },
    { path: 'feriados', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/feriado-component/feriado-component').then(m => m.FeriadoComponent) },
    { path: 'personal', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/personal-component/personal-component').then(m => m.PersonalComponent) },
    { path: 'usuarios', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/usuario-component/usuario-component').then(m => m.UsuarioComponent) },
    { path: 'reportes', canActivate: [authGuard], data: { role: [Admin] },
        loadComponent: () => import('./components/reporte-component/reporte-component').then(m => m.ReporteComponent) },

    { path: 'error403',
        loadComponent: () => import('./components/error403-component/error403-component').then(m => m.Error403Component) },
    { path: '**',
        loadComponent: () => import('./components/error404-component/error404-component').then(m => m.Error404Component) },
];

