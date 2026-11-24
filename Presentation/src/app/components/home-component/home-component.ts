import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { Router } from '@angular/router';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { AuthService } from '../../shared/services/auth-service';
import { DashboardService } from '../../shared/services/dashboard-service';
import { CitaService } from '../../shared/services/cita-service';
import { UiService } from '../../shared/services/ui-service';
import { CitaModel } from '../../shared/models/cita-model';
import { Roles } from '../../shared/models/roles';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { fechaLocal } from '../../shared/helpers/utilidades';

interface Acceso {
  titulo: string;
  texto: string;
  imagen: string;
  ruta: string;
}

@Component({
  imports: [MatTableModule, MatIconModule, FechaPipe, ColonesPipe],
  selector: 'app-home-component',
  styleUrl: './home-component.css',
  templateUrl: './home-component.html',
})
export class HomeComponent implements OnInit {
  private readonly srvAuth = inject(AuthService);
  private readonly srvDashboard = inject(DashboardService);
  private readonly srvCita = inject(CitaService);
  private readonly ui = inject(UiService);
  private readonly router = inject(Router);

  readonly rol = this.srvAuth.rol;
  readonly esCliente = computed(() => this.rol() === Roles.Cliente);
  readonly esAdmin = computed(() => this.rol() === Roles.Admin);
  readonly nombre = computed(() => this.srvAuth.usuario().nombre_completo ?? this.srvAuth.usuario().username);

  readonly dashboard = signal<any>(null);
  readonly misCitas = signal<CitaModel[]>([]);
  readonly columnasHoy = ['hora', 'mascota', 'dueno', 'veterinario', 'estado'];

  // Servicio más pedido = 100 % de la barra
  readonly maxServicio = computed(() => {
    const lista = this.dashboard()?.servicios_mas_solicitados ?? [];
    return Math.max(1, ...lista.map((s: any) => Number(s.veces_solicitado)));
  });

  // Tarjetas de acceso rápido, con las imágenes del proyecto original
  readonly accesos = computed<Acceso[]>(() => {
    if (this.esCliente()) {
      return [
        { titulo: 'Mis mascotas', texto: 'Registre y actualice los datos de sus mascotas.', imagen: 'mascota.jpg', ruta: '/mascotas' },
        { titulo: 'Mis citas', texto: 'Agende, consulte o cancele sus citas.', imagen: 'cita.jpg', ruta: '/citas' },
        { titulo: 'Mi perfil', texto: 'Actualice sus datos y su contraseña.', imagen: 'dueno.jpg', ruta: '/perfil' },
      ];
    }
    const accesos: Acceso[] = [
      { titulo: 'Citas', texto: 'Agenda de citas de la clínica.', imagen: 'cita.jpg', ruta: '/citas' },
      { titulo: 'Mascotas', texto: 'Mascotas registradas y su historial.', imagen: 'mascota.jpg', ruta: '/mascotas' },
      { titulo: 'Dueños', texto: 'Clientes de la clínica.', imagen: 'dueno.jpg', ruta: '/duenos' },
    ];
    if (this.esAdmin()) {
      accesos.push({ titulo: 'Reportes', texto: 'Ingresos, servicios y citas.', imagen: 'historial.jpg', ruta: '/reportes' });
    }
    return accesos;
  });

  ngOnInit(): void {
    if (this.esCliente()) {
      const hoy = fechaLocal();
      this.srvCita.todos({ desde: hoy, estado: 'Programada', orden: 'asc' }).subscribe({
        next: (r) => this.misCitas.set(r.data.slice(0, 5)),
        error: (e) => this.ui.error(e),
      });
    } else {
      this.srvDashboard.dashboard().subscribe({
        next: (r) => this.dashboard.set(r.data),
        error: (e) => this.ui.error(e),
      });
    }
  }

  ir(ruta: string) {
    this.router.navigate([ruta]);
  }

  claseEstado(estado: string): string {
    return 'estado estado-' + estado.split(' ')[0];
  }
}
