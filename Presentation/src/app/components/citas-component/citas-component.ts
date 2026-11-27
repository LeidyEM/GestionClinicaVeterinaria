import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Observable } from 'rxjs';
import { CitaModel } from '../../shared/models/cita-model';
import { VeterinarioModel } from '../../shared/models/veterinario-model';
import { Roles } from '../../shared/models/roles';
import { AuthService } from '../../shared/services/auth-service';
import { CitaService } from '../../shared/services/cita-service';
import { VeterinarioService } from '../../shared/services/veterinario-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { fechaLocal } from '../../shared/helpers/utilidades';
import { FrmCita } from '../forms/frm-cita/frm-cita';
import { FrmAtender } from '../forms/frm-atender/frm-atender';
import { DetalleCita } from '../forms/detalle-cita/detalle-cita';

// Una sola pantalla de citas para todos los roles; la capa de negocio filtra:
// el veterinario solo recibe su agenda y el cliente solo las citas de sus mascotas.
@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, FechaPipe, ColonesPipe],
  selector: 'app-citas-component',
  styleUrl: './citas-component.css',
  templateUrl: './citas-component.html',
})
export class CitasComponent implements OnInit {
  readonly srv = inject(CitaService);
  private readonly srvVet = inject(VeterinarioService);
  private readonly srvAuth = inject(AuthService);
  private readonly ui = inject(UiService);
  private readonly dialog = inject(MatDialog);

  readonly rol = this.srvAuth.rol;
  readonly esCliente = computed(() => this.rol() === Roles.Cliente);
  readonly esVeterinario = computed(() => this.rol() === Roles.Veterinario);
  readonly esPersonal = computed(() => this.rol() === Roles.Admin || this.rol() === Roles.Recepcion);
  readonly puedeAgendar = computed(() => !this.esVeterinario());
  readonly puedeAtender = computed(() => this.rol() === Roles.Admin || this.esVeterinario());

  readonly columnas = computed(() => {
    const cols = ['fecha_hora', 'mascota'];
    if (!this.esCliente()) {
      cols.push('dueno');
    }
    if (!this.esVeterinario()) {
      cols.push('veterinario');
    }
    return [...cols, 'motivo', 'estado', 'total', 'botonera'];
  });

  readonly veterinarios = signal<VeterinarioModel[]>([]);
  readonly estados = ['Programada', 'Atendida', 'Cancelada', 'No asistió'];

  filtro = this.filtroInicial();
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    if (this.esPersonal()) {
      this.srvVet.todos().subscribe({ next: (r) => this.veterinarios.set(r.data) });
    }
    this.buscar();
  }

  // Por defecto: de hoy en adelante, las más próximas primero
  private filtroInicial() {
    return { desde: fechaLocal(), hasta: '', estado: '', veterinario_id: '', orden: 'asc' };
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
    this.filtro = this.filtroInicial();
    this.buscar();
  }

  // Atendidas, canceladas y "no asistió" casi siempre son pasadas: se quita "desde" para que aparezcan
  cambiarEstado(estado: string) {
    this.filtro.estado = estado;
    if (estado && estado !== 'Programada' && this.filtro.desde === fechaLocal()) {
      this.filtro.desde = '';
      this.filtro.orden = 'desc';
    }
    this.buscar();
  }

  // Mismo filtro (estado, veterinario) pero sin la fecha "desde"
  incluirPasadas() {
    this.filtro.desde = '';
    this.filtro.orden = 'desc';
    this.buscar();
  }

  todas() {
    this.filtro = { desde: '', hasta: '', estado: '', veterinario_id: '', orden: 'desc' };
    this.buscar();
  }

  claseEstado(estado: string): string {
    return 'estado estado-' + estado.split(' ')[0];
  }

  // ---------- Acciones
  detalle(c: CitaModel) {
    this.dialog.open(DetalleCita, { width: '95vw', maxWidth: '34rem', data: { id: c.id } });
  }

  agendar() {
    this.dialog.open(FrmCita, { width: '95vw', maxWidth: '40rem', disableClose: true, data: {} })
      .afterClosed().subscribe((d) => d && this.ejecutar(this.srv.agendar(d), 'Cita agendada'));
  }

  reprogramar(c: CitaModel) {
    this.dialog.open(FrmCita, { width: '95vw', maxWidth: '40rem', disableClose: true, data: { cita: c } })
      .afterClosed().subscribe((d) => d && this.ejecutar(
        this.srv.reprogramar(c.id, { fecha_hora: d['fecha_hora'], veterinario_id: d['veterinario_id'] }),
        'Cita reprogramada'));
  }

  // Solo se ofrecen los veterinarios que tienen libre esa misma hora
  reasignar(c: CitaModel) {
    const [fecha, hora] = c.fecha_hora.split(' ');
    this.srv.disponibilidad({ fecha }).subscribe({
      next: (r) => {
        const libres = r.data.veterinarios
          .filter((v) => v.veterinario_id !== c.veterinario_id && v.horas.includes(hora.slice(0, 5)));
        if (!libres.length) {
          this.ui.exito('Ningún otro veterinario tiene libre esa hora. Puede reprogramar la cita.');
          return;
        }
        this.ui.formulario(`Reasignar cita de ${c.mascota}`, [{
          nombre: 'veterinario_id', etiqueta: 'Nuevo veterinario', tipo: 'select', requerido: true, numerico: true,
          opciones: libres.map((v) => ({ valor: v.veterinario_id, texto: `${v.veterinario} — ${v.especialidad ?? ''}` })),
        }]).subscribe((d) => d && this.ejecutar(this.srv.reasignar(c.id, d['veterinario_id']), 'Cita reasignada'));
      },
      error: (e) => this.ui.error(e),
    });
  }

  cancelar(c: CitaModel) {
    const aviso = this.esCliente() ? '\nSolo se puede cancelar hasta 2 horas antes.' : '';
    this.ui.confirmar(`¿Cancelar la cita de ${c.mascota} del ${c.fecha_hora.slice(0, 16)}?${aviso}`, 'Sí, cancelar')
      .subscribe((ok) => ok && this.ejecutar(this.srv.cancelar(c.id), 'Cita cancelada'));
  }

  noAsistio(c: CitaModel) {
    this.ui.confirmar(`¿Marcar que ${c.mascota} no asistió a su cita?`)
      .subscribe((ok) => ok && this.ejecutar(this.srv.noAsistio(c.id), 'Cita marcada como "No asistió"'));
  }

  // Remisión: agendar la cita con el especialista que indicó el médico
  readonly puedeAgendarRemision = computed(() => this.esPersonal() || this.esCliente());

  agendarEspecialista(c: CitaModel) {
    const remision = {
      cita_origen_id: c.id, especialidad: c.especialidad_remitida!, mascota_id: c.mascota_id, mascota: c.mascota,
    };
    this.dialog.open(FrmCita, { width: '95vw', maxWidth: '40rem', disableClose: true, data: { remision } })
      .afterClosed().subscribe((d) => d && this.ejecutar(this.srv.agendar(d), `Cita con ${remision.especialidad} agendada`));
  }

  atender(c: CitaModel) {
    this.dialog.open(FrmAtender, { width: '95vw', maxWidth: '46rem', disableClose: true, data: { cita: c } })
      .afterClosed().subscribe((d) => d && this.ejecutar(this.srv.atender(c.id, d), 'Atención registrada'));
  }

  private ejecutar(peticion: Observable<unknown>, mensaje: string) {
    peticion.subscribe({
      next: () => {
        this.ui.exito(mensaje);
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
