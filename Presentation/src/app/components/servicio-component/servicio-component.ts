import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { ServicioService } from '../../shared/services/servicio-service';
import { UiService } from '../../shared/services/ui-service';
import { ServicioModel } from '../../shared/models/servicio-model';
import { CampoForm } from '../../shared/models/interfaces';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { esActivo } from '../../shared/helpers/utilidades';

const CAMPOS: CampoForm[] = [
  { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 100,
    patron: /^.{3,}$/, mensajePatron: 'Mínimo 3 caracteres' },
  { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', max: 255 },
  { nombre: 'precio', etiqueta: 'Precio (₡)', tipo: 'number', requerido: true,
    patron: /^\d+(\.\d{1,2})?$/, mensajePatron: 'Precio inválido' },
  { nombre: 'activo', etiqueta: 'Servicio activo', tipo: 'checkbox', porDefecto: true },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, ColonesPipe],
  selector: 'app-servicio-component',
  styleUrl: './servicio-component.css',
  templateUrl: './servicio-component.html',
})
export class ServicioComponent implements OnInit {
  readonly srv = inject(ServicioService);
  private readonly ui = inject(UiService);

  readonly esActivo = esActivo;
  readonly columnas = ['nombre', 'descripcion', 'precio', 'activo', 'botonera'];
  filtro = { nombre: '', activo: '' };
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
    this.filtro = { nombre: '', activo: '' };
    this.buscar();
  }

  nuevo() {
    this.ui.formulario('Nuevo servicio', CAMPOS).subscribe((d) => d && this.guardar(d));
  }

  editar(s: ServicioModel) {
    this.ui.formulario('Editar servicio', CAMPOS, s).subscribe((d) => d && this.guardar(d, s.id));
  }

  // Desactivar en lugar de eliminar cuando el servicio ya se cobró en citas
  cambiarEstado(s: ServicioModel) {
    const activo = !esActivo(s.activo);
    this.srv.actualizar(s.id!, { activo }).subscribe({
      next: () => {
        this.ui.exito(activo ? 'Servicio activado' : 'Servicio desactivado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }

  eliminar(s: ServicioModel) {
    this.ui.confirmar(`¿Eliminar el servicio "${s.nombre}"? Si ya se usó en citas, mejor desactívelo.`)
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.srv.eliminar(s.id!).subscribe({
          next: () => {
            this.ui.exito('Servicio eliminado');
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
        this.ui.exito(id ? 'Servicio actualizado' : 'Servicio creado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
