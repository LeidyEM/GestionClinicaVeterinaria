import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { FeriadoService } from '../../shared/services/feriado-service';
import { UiService } from '../../shared/services/ui-service';
import { FeriadoModel } from '../../shared/models/otros-model';
import { CampoForm } from '../../shared/models/interfaces';
import { esActivo } from '../../shared/helpers/utilidades';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
const CAMPOS: CampoForm[] = [
  { nombre: 'fecha', etiqueta: 'Fecha', tipo: 'date', requerido: true },
  { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 120,
    patron: /^.{3,}$/, mensajePatron: 'Mínimo 3 caracteres' },
  { nombre: 'tipo', etiqueta: 'Tipo', tipo: 'select', requerido: true,
    opciones: [{ valor: 'Nacional', texto: 'Nacional' }, { valor: 'Asueto Limón', texto: 'Asueto Limón' }] },
  { nombre: 'clinica_cierra', etiqueta: 'La clínica cierra ese día (no se agendan citas)', tipo: 'checkbox', porDefecto: true },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, FechaPipe],
  selector: 'app-feriado-component',
  styleUrl: './feriado-component.css',
  templateUrl: './feriado-component.html',
})
export class FeriadoComponent implements OnInit {
  readonly srv = inject(FeriadoService);
  private readonly ui = inject(UiService);

  readonly esActivo = esActivo;
  readonly columnas = ['fecha', 'nombre', 'tipo', 'clinica_cierra', 'botonera'];
  filtro = { anio: new Date().getFullYear(), tipo: '' };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    this.buscar();
  }

  buscar(pagina = 0) {
    this.pagina = pagina;
    this.srv.filtrar(this.filtro, pagina * this.size, this.size);
  }

  cambiarPagina(e: PageEvent) {
    this.size = e.pageSize;
    this.buscar(e.pageIndex);
  }

  limpiar() {
    this.filtro = { anio: new Date().getFullYear(), tipo: '' };
    this.buscar();
  }

  nuevo() {
    this.ui.formulario('Nuevo feriado', CAMPOS).subscribe((d) => d && this.guardar(d));
  }

  editar(item: FeriadoModel) {
    this.ui.formulario('Editar feriado', CAMPOS, item).subscribe((d) => d && this.guardar(d, item.id));
  }

  eliminar(item: FeriadoModel) {
    this.ui.confirmar(`¿Eliminar el feriado "${item.nombre}"?`).subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.eliminar(item.id!).subscribe({
        next: () => {
          this.ui.exito('Feriado eliminado');
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    const peticion = id ? this.srv.actualizar(id, datos) : this.srv.crear(datos);
    peticion.subscribe({
      next: () => {
        this.ui.exito(id ? 'Feriado actualizado' : 'Feriado registrado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
