import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { HorarioAtencionService } from '../../shared/services/horario-atencion-service';
import { UiService } from '../../shared/services/ui-service';
import { HorarioAtencionModel } from '../../shared/models/otros-model';
import { CampoForm } from '../../shared/models/interfaces';
import { esActivo } from '../../shared/helpers/utilidades';
import { DIAS } from '../../shared/models/veterinario-model';
const OPCIONES_DIAS = [1, 2, 3, 4, 5, 6].map((d) => ({ valor: d, texto: DIAS[d] }));

const HORA = /^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/;

// Cada día puede tener varios bloques (ej. 08:00–12:00 y 13:00–17:00; el almuerzo queda fuera)
const CAMPOS: CampoForm[] = [
  { nombre: 'dia_semana', etiqueta: 'Día', tipo: 'select', requerido: true, numerico: true, opciones: OPCIONES_DIAS },
  { nombre: 'hora_inicio', etiqueta: 'Hora de inicio', tipo: 'time', requerido: true, patron: HORA, ayuda: 'Bloques de 30 minutos' },
  { nombre: 'hora_fin', etiqueta: 'Hora de fin', tipo: 'time', requerido: true, patron: HORA },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule],
  selector: 'app-horario-component',
  styleUrl: './horario-component.css',
  templateUrl: './horario-component.html',
})
export class HorarioComponent implements OnInit {
  readonly srv = inject(HorarioAtencionService);
  private readonly ui = inject(UiService);
  readonly dias = DIAS;

  readonly esActivo = esActivo;
  readonly columnas = ['dia_semana', 'hora_inicio', 'hora_fin', 'botonera'];
  filtro = { dia_semana: '' };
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
    this.filtro = { dia_semana: '' };
    this.buscar();
  }

  nuevo() {
    this.ui.formulario('Nuevo bloque de atención', CAMPOS).subscribe((d) => d && this.guardar(d));
  }

  editar(item: HorarioAtencionModel) {
    this.ui.formulario('Editar bloque de atención', CAMPOS, item).subscribe((d) => d && this.guardar(d, item.id));
  }

  eliminar(item: HorarioAtencionModel) {
    this.ui.confirmar(`¿Eliminar el bloque de ${this.dias[item.dia_semana]} ${item.hora_inicio.slice(0, 5)}–${item.hora_fin.slice(0, 5)}?`).subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.eliminar(item.id!).subscribe({
        next: () => {
          this.ui.exito('Bloque eliminado');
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
        this.ui.exito(id ? 'Bloque actualizado' : 'Bloque agregado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
