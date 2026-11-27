import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';
import { MatTabsModule } from '@angular/material/tabs';
import { MatTooltipModule } from '@angular/material/tooltip';
import { DashboardService } from '../../shared/services/dashboard-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { CLINICA } from '../../shared/models/clinica';
import { urlImagen } from '../../shared/models/medicamento-model';

const MESES = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio',
  'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

// Reportes del administrador: los datos salen de procedimientos almacenados de la capa de datos.
// Las barras se dibujan con CSS (ancho proporcional al valor máximo), como en el proyecto original.
@Component({
  imports: [FormsModule, MatIconModule, MatTabsModule, MatTooltipModule, ColonesPipe],
  selector: 'app-reporte-component',
  styleUrl: './reporte-component.css',
  templateUrl: './reporte-component.html',
})
export class ReporteComponent implements OnInit {
  private readonly srv = inject(DashboardService);
  private readonly ui = inject(UiService);

  readonly meses = MESES;
  readonly clinica = CLINICA;

  // Impresión: se imprime la pestaña abierta, con el rango que realmente se consultó
  readonly titulos = ['Citas por período', 'Servicios más solicitados', 'Productos más vendidos',
    'Citas por veterinario', 'Ingresos mensuales', 'Mascotas por especie'];
  readonly urlImagen = urlImagen;
  readonly pestana = signal(0);
  readonly fechaImpresion = signal('');
  private readonly rangoConsultado = signal({ desde: '', hasta: '', agrupacion: 'mes' });
  private readonly anioConsultado = signal(0);
  private readonly anioActual = new Date().getFullYear();

  filtro = {
    desde: `${this.anioActual}-01-01`,
    hasta: `${this.anioActual}-12-31`,
    agrupacion: 'mes',
    anio: this.anioActual,
  };

  readonly citasPeriodo = signal<any[]>([]);
  readonly servicios = signal<any[]>([]);
  readonly productos = signal<any[]>([]);
  readonly totalUnidades = signal(0);
  readonly totalProductos = signal(0);
  readonly ingresos = signal<any[]>([]);
  readonly totalAnual = signal(0);
  readonly porVeterinario = signal<any[]>([]);
  readonly porEspecie = signal<any[]>([]);

  readonly maxServicios = computed(() => this.maximo(this.servicios(), 'veces_solicitado'));
  readonly maxProductos = computed(() => this.maximo(this.productos(), 'unidades'));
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
  // Vuelve a los filtros iniciales (año actual, por mes) y recarga los reportes
  limpiar() {
    this.filtro = {
      desde: `${this.anioActual}-01-01`,
      hasta: `${this.anioActual}-12-31`,
      agrupacion: 'mes',
      anio: this.anioActual,
    };
    this.consultar();
    this.consultarAnio();
  }

  consultar() {
    if (this.filtro.desde > this.filtro.hasta) {
      this.ui.exito('La fecha "desde" debe ser menor o igual a "hasta"');
      return;
    }
    const rango = { desde: this.filtro.desde, hasta: this.filtro.hasta };
    this.rangoConsultado.set({ ...rango, agrupacion: this.filtro.agrupacion });
    this.srv.reporte('citas-periodo', { ...rango, agrupacion: this.filtro.agrupacion }).subscribe({
      next: (r) => this.citasPeriodo.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srv.reporte('servicios', rango).subscribe({
      next: (r) => this.servicios.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srv.reporte('productos', rango).subscribe({
      next: (r) => {
        this.productos.set(r.data);
        this.totalUnidades.set(Number(r.total_unidades ?? 0));
        this.totalProductos.set(Number(r.total_ingresos ?? 0));
      },
      error: (e) => this.ui.error(e),
    });
    this.srv.reporte('citas-veterinario', rango).subscribe({
      next: (r) => this.porVeterinario.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  consultarAnio() {
    this.anioConsultado.set(this.filtro.anio);
    this.srv.reporte('ingresos-mensuales', { anio: this.filtro.anio }).subscribe({
      next: (r) => {
        this.ingresos.set(r.data);
        this.totalAnual.set(Number(r.total_anual ?? 0));
      },
      error: (e) => this.ui.error(e),
    });
  }

  // Texto bajo el título de la hoja impresa, según la pestaña
  readonly detalleImpresion = computed(() => {
    const r = this.rangoConsultado();
    const periodo = `Del ${this.fechaCorta(r.desde)} al ${this.fechaCorta(r.hasta)}`;
    switch (this.pestana()) {
      case 0: return `${periodo} · Agrupado por ${r.agrupacion === 'dia' ? 'día' : 'mes'}`;
      case 1:
      case 3: return periodo;
      case 2: return `${periodo} · ${this.totalUnidades()} unidades · ${new ColonesPipe().transform(this.totalProductos())}`;
      case 4: return `Año ${this.anioConsultado()} · Total: ${new ColonesPipe().transform(this.totalAnual())}`;
      default: return 'Todas las mascotas registradas';
    }
  });

  imprimir() {
    this.fechaImpresion.set(new Date().toLocaleString('es-CR', { dateStyle: 'long', timeStyle: 'short' }));
    // Se espera a que Angular pinte la fecha antes de abrir la ventana de impresión
    setTimeout(() => window.print());
  }

  private fechaCorta(fecha: string): string {
    const [a, m, d] = fecha.split('-');
    return a && m && d ? `${d}/${m}/${a}` : fecha;
  }

  porcentaje(valor: unknown, maximo: number): number {
    return maximo > 0 ? Math.round((Number(valor) / maximo) * 100) : 0;
  }

  private maximo(filas: any[], campo: string): number {
    return filas.reduce((m, f) => Math.max(m, Number(f[campo]) || 0), 0);
  }
}
