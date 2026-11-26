import { Component, computed, inject, signal } from '@angular/core';
import { RouterModule, RouterOutlet } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule, MatIconRegistry } from '@angular/material/icon';
import { MatToolbarModule } from '@angular/material/toolbar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatMenuModule } from '@angular/material/menu';
import { MatSidenavModule } from '@angular/material/sidenav';
import { MatListModule } from '@angular/material/list';
import { MatDividerModule } from '@angular/material/divider';
import { AuthService } from './shared/services/auth-service';
import { Roles } from './shared/models/roles';
import { EncabezadoPublico } from './components/publico/encabezado-publico/encabezado-publico';
import { PiePublico } from './components/publico/pie-publico/pie-publico';

type MenuItem = {
  label: string;
  icon: string;
  route: string;
  rol: string[];
};

const { Admin, Recepcion, Veterinario, Cliente } = Roles;

@Component({
  imports: [RouterOutlet, RouterModule, MatToolbarModule, MatIconModule, MatButtonModule,
            MatTooltipModule, MatMenuModule, MatSidenavModule, MatListModule, MatDividerModule,
            EncabezadoPublico, PiePublico],
  selector: 'app-root',
  styleUrl: './app.css',
  templateUrl: './app.html',
})
export class App {
  protected readonly authService = inject(AuthService);
  protected readonly pantallaChica = signal(window.matchMedia('(max-width: 768px)').matches);

  private readonly menuItems: MenuItem[] = [
    { label: 'Inicio', icon: 'home', route: 'home', rol: [Admin, Recepcion, Veterinario, Cliente] },
    { label: 'Citas', icon: 'calendar_month', route: 'citas', rol: [Admin, Recepcion, Veterinario] },
    { label: 'Mis citas', icon: 'calendar_month', route: 'citas', rol: [Cliente] },
    { label: 'Dueños', icon: 'groups', route: 'duenos', rol: [Admin, Recepcion, Veterinario] },
    { label: 'Mascotas', icon: 'pets', route: 'mascotas', rol: [Admin, Recepcion, Veterinario] },
    { label: 'Mis mascotas', icon: 'pets', route: 'mascotas', rol: [Cliente] },
    { label: 'Tienda', icon: 'storefront', route: 'tienda', rol: [Cliente] },
    { label: 'Mis pedidos', icon: 'receipt_long', route: 'mis-pedidos', rol: [Cliente] },
    { label: 'Especies y razas', icon: 'category', route: 'catalogos', rol: [Admin, Recepcion] },
    { label: 'Veterinarios', icon: 'stethoscope', route: 'veterinarios', rol: [Admin] },
    { label: 'Servicios', icon: 'medical_services', route: 'servicios', rol: [Admin] },
    { label: 'Inventario', icon: 'inventory_2', route: 'inventario', rol: [Admin, Recepcion] },
    { label: 'Ventas', icon: 'point_of_sale', route: 'ventas', rol: [Admin, Recepcion] },
    { label: 'Horario clínica', icon: 'schedule', route: 'horario', rol: [Admin] },
    { label: 'Feriados', icon: 'event_busy', route: 'feriados', rol: [Admin] },
    { label: 'Personal', icon: 'badge', route: 'personal', rol: [Admin] },
    { label: 'Usuarios', icon: 'manage_accounts', route: 'usuarios', rol: [Admin] },
    { label: 'Reportes', icon: 'bar_chart', route: 'reportes', rol: [Admin] },
    { label: 'Mi perfil', icon: 'account_circle', route: 'perfil', rol: [Admin, Recepcion, Veterinario, Cliente] },
  ];

  // Solo las opciones del rol que inició sesión
  protected readonly menu = computed(() => {
    // Con contraseña temporal no hay menú hasta que la cambie
    if (this.authService.usuario().debe_cambiar_password) {
      return [];
    }
    const rol = this.authService.rol();
    return this.menuItems.filter((item) => item.rol.includes(rol));
  });

  protected readonly nombre = computed(() => {
    const usuario = this.authService.usuario();
    return usuario.nombre_completo ?? usuario.username;
  });

  constructor() {
    // Iconos de Material Symbols (los carga index.html)
    inject(MatIconRegistry).setDefaultFontSetClass('material-symbols-outlined');
    window.matchMedia('(max-width: 768px)')
      .addEventListener('change', (e) => this.pantallaChica.set(e.matches));
  }

  loggout() {
    this.authService.logout();
  }
}
