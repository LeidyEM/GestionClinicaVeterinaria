import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { MatTabsModule } from '@angular/material/tabs';
import { MatTooltipModule } from '@angular/material/tooltip';
import { AusenciaModel, DIAS, HorarioModel, VeterinarioModel } from '../../../shared/models/veterinario-model';
import { CampoForm } from '../../../shared/models/interfaces';
import { HorarioVeterinarioService } from '../../../shared/services/horario-veterinario-service';
import { AusenciaService } from '../../../shared/services/ausencia-service';
import { UiService } from '../../../shared/services/ui-service';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';

const HORA = /^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/;

const CAMPOS_HORARIO: CampoForm[] = [
  { nombre: 'dia_semana', etiqueta: 'Día', tipo: 'select', requerido: true, numerico: true,
    opciones: [1, 2, 3, 4, 5, 6].map((d) => ({ valor: d, texto: DIAS[d] })) },
  { nombre: 'hora_inicio', etiqueta: 'Hora de inicio', tipo: 'time', requerido: true, patron: HORA, porDefecto: '08:00' },
  { nombre: 'hora_fin', etiqueta: 'Hora de fin', tipo: 'time', requerido: true, patron: HORA, porDefecto: '12:00',
    ayuda: 'Debe estar dentro del horario de la clínica' },
];

const CAMPOS_AUSENCIA: CampoForm[] = [
  { nombre: 'fecha_desde', etiqueta: 'Desde', tipo: 'date', requerido: true },
  { nombre: 'fecha_hasta', etiqueta: 'Hasta', tipo: 'date', requerido: true },
  { nombre: 'motivo', etiqueta: 'Motivo', tipo: 'text', requerido: true, max: 150,
    patron: /^.{3,}$/, mensajePatron: 'Mínimo 3 caracteres', ayuda: 'Vacaciones, incapacidad, capacitación…' },
];

// Horario semanal y ausencias de un veterinario.
// Ese horario es el que usa la capa de negocio para calcular las horas disponibles.
@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule, MatTabsModule, MatTooltipModule, FechaPipe],
  selector: 'app-frm-agenda-veterinario',
  styleUrl: './frm-agenda-veterinario.css',
  templateUrl: './frm-agenda-veterinario.html',
})
export class FrmAgendaVeterinario implements OnInit {
  readonly data = inject<{ veterinario: VeterinarioModel }>(MAT_DIALOG_DATA);
  private readonly srvHorario = inject(HorarioVeterinarioService);
  private readonly srvAusencia = inject(AusenciaService);
  private readonly ui = inject(UiService);

  readonly dias = DIAS;
  readonly horarios = signal<HorarioModel[]>([]);
  readonly ausencias = signal<AusenciaModel[]>([]);

  private get vetId(): number {
    return this.data.veterinario.id!;
  }

  ngOnInit(): void {
    this.cargarHorarios();
    this.cargarAusencias();
  }

  cargarHorarios() {
    this.srvHorario.todos({ veterinario_id: this.vetId }).subscribe({
      next: (r) => this.horarios.set(
        [...r.data].sort((a, b) => a.dia_semana - b.dia_semana || a.hora_inicio.localeCompare(b.hora_inicio))),
      error: (e) => this.ui.error(e),
    });
  }

  cargarAusencias() {
    this.srvAusencia.todos({ veterinario_id: this.vetId }).subscribe({
      next: (r) => this.ausencias.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  // Lunes a viernes 08:00–12:00 y 13:00–17:00 (el almuerzo queda libre); sábado 08:00–12:00
  horarioBase() {
    this.ui.confirmar('Se agregará el horario base: lunes a viernes 08:00–12:00 y 13:00–17:00, sábado 08:00–12:00.')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        const bloques: Omit<HorarioModel, 'id'>[] = [];
        for (let d = 1; d <= 5; d++) {
          bloques.push({ veterinario_id: this.vetId, dia_semana: d, hora_inicio: '08:00', hora_fin: '12:00' });
          bloques.push({ veterinario_id: this.vetId, dia_semana: d, hora_inicio: '13:00', hora_fin: '17:00' });
        }
        bloques.push({ veterinario_id: this.vetId, dia_semana: 6, hora_inicio: '08:00', hora_fin: '12:00' });
        this.guardarBloques(bloques);
      });
  }

  private guardarBloques(bloques: Omit<HorarioModel, 'id'>[]) {
    const [primero, ...resto] = bloques;
    if (!primero) {
      this.ui.exito('Horario asignado');
      this.cargarHorarios();
      return;
    }
    this.srvHorario.crear(primero).subscribe({
      next: () => this.guardarBloques(resto),
      error: (e) => {
        this.ui.error(e);
        this.cargarHorarios();
      },
    });
  }

  nuevoHorario() {
    this.ui.formulario('Nuevo bloque de horario', CAMPOS_HORARIO).subscribe((d) => {
      if (!d) {
        return;
      }
      this.srvHorario.crear({ ...d, veterinario_id: this.vetId }).subscribe({
        next: () => {
          this.ui.exito('Bloque agregado');
          this.cargarHorarios();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  eliminarHorario(h: HorarioModel) {
    this.ui.confirmar(`¿Eliminar el bloque del ${DIAS[h.dia_semana]} ${h.hora_inicio.slice(0, 5)}–${h.hora_fin.slice(0, 5)}?`)
      .subscribe((ok) => ok && this.srvHorario.eliminar(h.id!).subscribe({
        next: () => this.cargarHorarios(),
        error: (e) => this.ui.error(e),
      }));
  }

  nuevaAusencia() {
    this.ui.formulario('Nueva ausencia', CAMPOS_AUSENCIA).subscribe((d) => {
      if (!d) {
        return;
      }
      this.srvAusencia.crear({ ...d, veterinario_id: this.vetId }).subscribe({
        next: () => {
          this.ui.exito('Ausencia registrada');
          this.cargarAusencias();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  eliminarAusencia(a: AusenciaModel) {
    this.ui.confirmar(`¿Eliminar la ausencia "${a.motivo}"?`)
      .subscribe((ok) => ok && this.srvAusencia.eliminar(a.id!).subscribe({
        next: () => this.cargarAusencias(),
        error: (e) => this.ui.error(e),
      }));
  }
}
