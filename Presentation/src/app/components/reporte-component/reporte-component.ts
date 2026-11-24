import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';
import { MatTabsModule } from '@angular/material/tabs';
import { DashboardService } from '../../shared/services/dashboard-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';

const MESES = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio',
  'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

// Reportes del administrador: los datos salen de procedimientos almacenados de la capa de datos.
// Las barras se dibujan con CSS (ancho proporcional al valor máximo), como en el proyecto original.
@Component({
  imports: [FormsModule, MatIconModule, MatTabsModule, ColonesPipe],
  selector: 'app-reporte-component',
  styleUrl: './reporte-component.css',
  templateUrl: './reporte-component.html',
})
export class ReporteComponent implements OnInit {
  private readonly srv = inject(DashboardService);
  private readonly ui = inject(UiService);

  readonly meses = MESES;
  private readonly anioActual = new Date().getFullYear();

  filtro = {
    desde: `${this.anioActual}-01-01`,
    hasta: `${this.anioActual}-12-31`,
    agrupacion: 'mes',
    anio: this.anioActual,
  };

  readonly citasPeriodo = signal<any[]>([]);
  readonly servicios = signal<any[]>([]);
  readonly ingresos = signal<any[]>([]);
  readonly totalAnual = signal(0);
  readonly porVeterinario = signal<any[]>([]);
  readonly porEspecie = signal<any[]>([]);

  readonly maxServicios = computed(() => this.maximo(this.servicios(), 'veces_solicitado'));
  readonly maxIngresos = computed(() => this.maximo(this.ingresos(), 'ingresos'));
  readonly maxVeterinario = computed(() => this.maximo(this.porVeterinario(), 'total'));
  readonly maxEspecie = computed(() => this.maximo(this.porEspecie(), 'total'));
  readonly maxPeriodo = computed(() => this.maximo(this.citasPeriodo(), 'total'));

  ngOnInit(): void {
    this.consultar();
    this.consultarAnio();
    this.srv.reporte('mascotas-especie').subscribe({
      next: (r) => this.porEspecie.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  // Reportes que dependen del rango de fechas
  consultar() {
    if (this.filtro.desde > this.filtro.hasta) {
      this.ui.exito('La fecha "desde" debe ser menor o igual a "hasta"');
      return;
    }
    const rango = { desde: this.filtro.desde, hasta: this.filtro.hasta };
    this.srv.reporte('citas-periodo', { ...rango, agrupacion: this.filtro.agrupacion }).subscribe({
      next: (r) => this.citasPeriodo.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srv.reporte('servicios', rango).subscribe({
      next: (r) => this.servicios.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srv.reporte('citas-veterinario', rango).subscribe({
      next: (r) => this.porVeterinario.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  consultarAnio() {
    this.srv.reporte('ingresos-mensuales', { anio: this.filtro.anio }).subscribe({
      next: (r) => {
        this.ingresos.set(r.data);
        this.totalAnual.set(Number(r.total_anual ?? 0));
      },
      error: (e) => this.ui.error(e),
    });
  }

  porcentaje(valor: unknown, maximo: number): number {
    return maximo > 0 ? Math.round((Number(valor) / maximo) * 100) : 0;
  }

  private maximo(filas: any[], campo: string): number {
    return filas.reduce((m, f) => Math.max(m, Number(f[campo]) || 0), 0);
  }
}
