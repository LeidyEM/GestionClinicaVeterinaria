import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { EspecieModel, RazaModel } from '../../shared/models/mascota-model';
import { CampoForm } from '../../shared/models/interfaces';
import { EspecieService } from '../../shared/services/especie-service';
import { RazaService } from '../../shared/services/raza-service';
import { UiService } from '../../shared/services/ui-service';

const CAMPOS_ESPECIE: CampoForm[] = [
  { nombre: 'nombre', etiqueta: 'Especie', tipo: 'text', requerido: true, max: 60,
    patron: /^.{2,}$/, mensajePatron: 'Mínimo 2 caracteres' },
];

const CAMPOS_RAZA: CampoForm[] = [
  { nombre: 'nombre', etiqueta: 'Raza', tipo: 'text', requerido: true, max: 80,
    patron: /^.{2,}$/, mensajePatron: 'Mínimo 2 caracteres' },
];

// Especies (perro, gato…) a la izquierda y las razas de la especie seleccionada a la derecha
@Component({
  imports: [MatIconModule, MatTooltipModule],
  selector: 'app-catalogo-component',
  styleUrl: './catalogo-component.css',
  templateUrl: './catalogo-component.html',
})
export class CatalogoComponent implements OnInit {
  private readonly srvEspecie = inject(EspecieService);
  private readonly srvRaza = inject(RazaService);
  private readonly ui = inject(UiService);

  readonly especies = signal<EspecieModel[]>([]);
  readonly razas = signal<RazaModel[]>([]);
  readonly seleccionada = signal<EspecieModel | null>(null);
  readonly titulo = computed(() => this.seleccionada()?.nombre ?? '');

  ngOnInit(): void {
    this.cargarEspecies();
  }

  cargarEspecies() {
    this.srvEspecie.todos().subscribe({
      next: (r) => {
        this.especies.set(r.data);
        const actual = this.seleccionada();
        const siguiente = r.data.find((e) => e.id === actual?.id) ?? r.data[0] ?? null;
        this.seleccionar(siguiente);
      },
      error: (e) => this.ui.error(e),
    });
  }

  seleccionar(especie: EspecieModel | null) {
    this.seleccionada.set(especie);
    this.razas.set([]);
    if (especie) {
      this.cargarRazas();
    }
  }

  cargarRazas() {
    const especie = this.seleccionada();
    if (!especie) {
      return;
    }
    this.srvRaza.todos({ especie_id: especie.id }).subscribe({
      next: (r) => this.razas.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  // ---------- Especies
  nuevaEspecie() {
    this.ui.formulario('Nueva especie', CAMPOS_ESPECIE).subscribe((d) => d && this.srvEspecie.crear(d).subscribe({
      next: () => {
        this.ui.exito('Especie agregada');
        this.cargarEspecies();
      },
      error: (e) => this.ui.error(e),
    }));
  }

  editarEspecie(e: EspecieModel) {
    this.ui.formulario('Editar especie', CAMPOS_ESPECIE, e).subscribe((d) => d && this.srvEspecie.actualizar(e.id!, d).subscribe({
      next: () => {
        this.ui.exito('Especie actualizada');
        this.cargarEspecies();
      },
      error: (err) => this.ui.error(err),
    }));
  }

  eliminarEspecie(e: EspecieModel) {
    this.ui.confirmar(`¿Eliminar la especie "${e.nombre}"? Solo es posible si no tiene razas.`)
      .subscribe((ok) => ok && this.srvEspecie.eliminar(e.id!).subscribe({
        next: () => {
          this.ui.exito('Especie eliminada');
          this.seleccionada.set(null);
          this.cargarEspecies();
        },
        error: (err) => this.ui.error(err),
      }));
  }

  // ---------- Razas
  nuevaRaza() {
    const especie = this.seleccionada();
    if (!especie) {
      return;
    }
    this.ui.formulario(`Nueva raza de ${especie.nombre}`, CAMPOS_RAZA).subscribe((d) => d && this.srvRaza
      .crear({ ...d, especie_id: especie.id }).subscribe({
        next: () => {
          this.ui.exito('Raza agregada');
          this.cargarRazas();
        },
        error: (e) => this.ui.error(e),
      }));
  }

  editarRaza(r: RazaModel) {
    this.ui.formulario('Editar raza', CAMPOS_RAZA, r).subscribe((d) => d && this.srvRaza
      .actualizar(r.id!, { ...d, especie_id: r.especie_id }).subscribe({
        next: () => {
          this.ui.exito('Raza actualizada');
          this.cargarRazas();
        },
        error: (e) => this.ui.error(e),
      }));
  }

  eliminarRaza(r: RazaModel) {
    this.ui.confirmar(`¿Eliminar la raza "${r.nombre}"? Solo es posible si no hay mascotas de esa raza.`)
      .subscribe((ok) => ok && this.srvRaza.eliminar(r.id!).subscribe({
        next: () => {
          this.ui.exito('Raza eliminada');
          this.cargarRazas();
        },
        error: (e) => this.ui.error(e),
      }));
  }
}
