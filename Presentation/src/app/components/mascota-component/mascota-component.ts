import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { environment } from '../../../environments/environment';
import { MascotaModel, RazaModel } from '../../shared/models/mascota-model';
import { DuenoModel } from '../../shared/models/dueno-model';
import { CampoForm } from '../../shared/models/interfaces';
import { PERSONAL, Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth-service';
import { MascotaService } from '../../shared/services/mascota-service';
import { DuenoService } from '../../shared/services/dueno-service';
import { RazaService } from '../../shared/services/raza-service';
import { UiService } from '../../shared/services/ui-service';
import { fechaLocal } from '../../shared/helpers/utilidades';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { HistorialMascota } from '../forms/historial-mascota/historial-mascota';
import { FrmFotoMascota } from '../forms/frm-foto-mascota/frm-foto-mascota';
import { VerFotoMascota } from '../forms/ver-foto-mascota/ver-foto-mascota';

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, FechaPipe],
  selector: 'app-mascota-component',
  styleUrl: './mascota-component.css',
  templateUrl: './mascota-component.html',
})
export class MascotaComponent implements OnInit {
  readonly srv = inject(MascotaService);
  private readonly srvDueno = inject(DuenoService);
  private readonly srvRaza = inject(RazaService);
  private readonly srvAuth = inject(AuthService);
  private readonly ui = inject(UiService);
  private readonly dialog = inject(MatDialog);
  private readonly route = inject(ActivatedRoute);

  readonly esCliente = computed(() => this.srvAuth.rol() === Roles.Cliente);
  // Personal y clientes registran mascotas; el veterinario solo consulta
  readonly puedeEditar = computed(() => this.esCliente() || this.srvAuth.tieneRol(...PERSONAL));
  readonly columnas = computed(() => this.esCliente()
    ? ['foto', 'nombre', 'especie', 'raza', 'sexo', 'fecha_nacimiento', 'botonera']
    : ['foto', 'nombre', 'dueno', 'especie', 'raza', 'sexo', 'botonera']);

  readonly duenos = signal<DuenoModel[]>([]);
  readonly razas = signal<RazaModel[]>([]);
  readonly especies = computed(() => {
    const vistas = new Map<number, string>();
    for (const r of this.razas()) {
      vistas.set(r.especie_id, r.especie ?? '');
    }
    return [...vistas].map(([id, nombre]) => ({ id, nombre }));
  });

  filtro = { nombre: '', dueno_id: '', especie_id: '' };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    // Desde Dueños se llega con ?dueno_id=…
    this.filtro.dueno_id = this.route.snapshot.queryParamMap.get('dueno_id') ?? '';
    this.srvRaza.todos().subscribe({ next: (r) => this.razas.set(r.data) });
    if (!this.esCliente()) {
      this.srvDueno.todos().subscribe({ next: (r) => this.duenos.set(r.data) });
    }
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
    this.filtro = { nombre: '', dueno_id: '', especie_id: '' };
    this.buscar();
  }

  // La foto nueva se guarda con el mismo nombre (id.jpg): ?v= evita que el navegador muestre la vieja
  private readonly versionFoto = signal(Date.now());

  // true dentro de la app de Android (Capacitor): se ofrece tomar la foto con la cámara
  readonly esMovil = !!(window as any).Capacitor?.isNativePlatform?.();

  foto(m: MascotaModel): string {
    return m.foto ? `${environment.archivos}${m.foto}?v=${this.versionFoto()}` : 'imagenes/mascota.jpg';
  }

  // Los selects de dueño y raza se llenan con los datos cargados
  private campos(): CampoForm[] {
    const campos: CampoForm[] = [];
    if (!this.esCliente()) {
      campos.push({ nombre: 'dueno_id', etiqueta: 'Dueño', tipo: 'select', requerido: true, numerico: true,
        // Si se llegó desde Dueños, el dueño queda preseleccionado
        porDefecto: this.filtro.dueno_id || undefined,
        opciones: this.duenos().map((d) => ({ valor: d.id!, texto: `${d.nombre_completo} (${d.cedula})` })) });
    }
    campos.push(
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 80 },
      { nombre: 'raza_id', etiqueta: 'Especie - Raza', tipo: 'select', requerido: true, numerico: true,
        opciones: this.razas().map((r) => ({ valor: r.id!, texto: `${r.especie} - ${r.nombre}` })) },
      { nombre: 'sexo', etiqueta: 'Sexo', tipo: 'select', requerido: true,
        opciones: [{ valor: 'Macho', texto: 'Macho' }, { valor: 'Hembra', texto: 'Hembra' }] },
      { nombre: 'fecha_nacimiento', etiqueta: 'Fecha de nacimiento', tipo: 'date', ayuda: 'Aproximada si no se conoce' },
      { nombre: 'color', etiqueta: 'Color', tipo: 'text', max: 60 },
      { nombre: 'peso_kg', etiqueta: 'Peso (kg)', tipo: 'number' },
    );
    return campos;
  }

  nuevo() {
    this.ui.formulario('Nueva mascota', this.campos()).subscribe((d) => d && this.guardar(d));
  }

  editar(m: MascotaModel) {
    this.ui.formulario(`Editar ${m.nombre}`, this.campos(), m).subscribe((d) => d && this.guardar(d, m.id));
  }

  eliminar(m: MascotaModel) {
    this.ui.confirmar(`¿Eliminar a ${m.nombre}? Solo es posible si no tiene citas.`).subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.eliminar(m.id!).subscribe({
        next: () => {
          this.ui.exito('Mascota eliminada');
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // Galería o cámara: antes de subirla se abre el editor para acomodarla (mover, zoom, girar)
  subirFoto(m: MascotaModel, evento: Event) {
    const input = evento.target as HTMLInputElement;
    const archivo = input.files?.[0];
    input.value = '';
    if (!archivo) {
      return;
    }
    if (!archivo.type.startsWith('image/')) {
      this.ui.exito('Seleccione una imagen');
      return;
    }
    this.dialog.open(FrmFotoMascota, {
      width: '95vw', maxWidth: '26rem', disableClose: true, data: { archivo, nombre: m.nombre },
    }).afterClosed().subscribe((recorte: Blob | null | undefined) => {
      if (!recorte) {
        return;
      }
      const foto = new File([recorte], `mascota-${m.id}.jpg`, { type: 'image/jpeg' });
      this.srv.subirFoto(m.id!, foto).subscribe({
        next: () => {
          this.ui.exito('Foto actualizada');
          this.versionFoto.set(Date.now());
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // Al tocar la miniatura se ve la foto en grande
  verFoto(m: MascotaModel) {
    if (!m.foto) {
      return;
    }
    const detalle = [m.especie, m.raza, m.dueno ? `Dueño: ${m.dueno}` : ''].filter(Boolean).join(' · ');
    this.dialog.open(VerFotoMascota, {
      maxWidth: '95vw', width: '34rem', panelClass: 'dialogo-foto',
      data: { url: this.foto(m), nombre: m.nombre, detalle },
    });
  }

  historial(m: MascotaModel) {
    this.dialog.open(HistorialMascota, { width: '95vw', maxWidth: '50rem', data: { mascota: m } });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    if (datos['fecha_nacimiento'] && datos['fecha_nacimiento'] > fechaLocal()) {
      this.ui.exito('La fecha de nacimiento no puede ser futura');
      return;
    }
    const peticion = id ? this.srv.actualizar(id, datos) : this.srv.crear(datos);
    peticion.subscribe({
      next: () => {
        this.ui.exito(id ? 'Mascota actualizada' : 'Mascota registrada');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
