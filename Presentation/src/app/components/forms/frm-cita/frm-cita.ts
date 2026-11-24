import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { CitaModel, Disponibilidad, Remision } from '../../../shared/models/cita-model';
import { MascotaModel } from '../../../shared/models/mascota-model';
import { MEDICINA_GENERAL, VeterinarioModel } from '../../../shared/models/veterinario-model';
import { CitaService } from '../../../shared/services/cita-service';
import { MascotaService } from '../../../shared/services/mascota-service';
import { VeterinarioService } from '../../../shared/services/veterinario-service';
import { UiService } from '../../../shared/services/ui-service';
import { fechaLocal } from '../../../shared/helpers/utilidades';

// Agendar una cita nueva, reprogramar una existente (data.cita) o agendar con el especialista
// a partir de una remisión (data.remision).
// Al cambiar la fecha o el veterinario se consultan las horas libres en la capa de negocio,
// que ya descuenta feriados, domingos, ausencias, almuerzo y citas ocupadas.
// Si no se elige veterinario, la cita es una consulta de Medicina General: el médico general
// revisa a la mascota y, si hace falta, la remite al especialista.
@Component({
  imports: [FormsModule, MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule],
  selector: 'app-frm-cita',
  styleUrl: './frm-cita.css',
  templateUrl: './frm-cita.html',
})
export class FrmCita implements OnInit {
  readonly data = inject<{ cita?: CitaModel; mascotaId?: number; remision?: Remision }>(MAT_DIALOG_DATA);
  private readonly dialogRef = inject(MatDialogRef<FrmCita>);
  private readonly srvCita = inject(CitaService);
  private readonly srvMascota = inject(MascotaService);
  private readonly srvVet = inject(VeterinarioService);
  private readonly ui = inject(UiService);

  readonly reprogramando = this.data.cita !== undefined;
  readonly remision = this.data.remision;
  // Especialidad de "cualquier veterinario": Medicina General, o la de la remisión
  readonly especialidad = this.remision?.especialidad ?? MEDICINA_GENERAL;
  readonly hoy = fechaLocal();

  readonly mascotas = signal<MascotaModel[]>([]);
  readonly veterinarios = signal<VeterinarioModel[]>([]);

  readonly mascotaId = signal<string>(String(this.data.cita?.mascota_id ?? this.data.remision?.mascota_id ?? this.data.mascotaId ?? ''));
  readonly veterinarioId = signal<string>(String(this.data.cita?.veterinario_id ?? ''));
  readonly fecha = signal<string>('');
  readonly hora = signal<string>('');
  readonly motivo = signal<string>(this.data.cita?.motivo
    ?? (this.remision ? `Remisión a ${this.remision.especialidad} (cita #${this.remision.cita_origen_id})` : ''));

  readonly disponibilidad = signal<Disponibilidad | null>(null);
  readonly consultando = signal(false);

  // Horas en que la mascota ya tiene otra cita ese día (se muestran deshabilitadas)
  readonly horasMascota = computed(() => this.disponibilidad()?.citas_mascota ?? []);
  // Horas libres + horas ocupadas por la propia mascota, en orden
  readonly horas = computed(() => [...new Set([...(this.disponibilidad()?.horas ?? []), ...this.horasMascota()])].sort());
  readonly nombreMascota = computed(() =>
    this.data.cita?.mascota ?? this.remision?.mascota
    ?? this.mascotas().find((m) => String(m.id) === this.mascotaId())?.nombre ?? 'La mascota');
  readonly valido = computed(() => this.mascotaId() !== '' && this.fecha() !== '' && this.hora() !== ''
    && this.motivo().length <= 1000);

  ngOnInit(): void {
    if (!this.reprogramando && !this.remision) {
      this.srvMascota.todos().subscribe({
        next: (r) => {
          this.mascotas.set(r.data);
          if (r.data.length === 1 && this.mascotaId() === '') {
            this.mascotaId.set(String(r.data[0].id));
          }
        },
        error: (e) => this.ui.error(e),
      });
    }
    this.srvVet.todos({ activo: true }).subscribe({
      // En una remisión solo se ofrecen los veterinarios de esa especialidad
      next: (r) => this.veterinarios.set(this.remision
        ? r.data.filter((v) => v.especialidad === this.remision!.especialidad)
        : r.data),
      error: (e) => this.ui.error(e),
    });
  }

  cambiar(campo: 'mascota' | 'veterinario' | 'fecha', valor: string) {
    if (campo === 'mascota') {
      this.mascotaId.set(valor);
    } else if (campo === 'veterinario') {
      this.veterinarioId.set(valor);
    } else {
      this.fecha.set(valor);
    }
    this.consultar();
  }

  private consultar() {
    this.hora.set('');
    this.disponibilidad.set(null);
    if (!this.fecha()) {
      return;
    }
    if (this.fecha() < this.hoy) {
      this.disponibilidad.set({ fecha: this.fecha(), abierto: false, motivo: 'No se pueden agendar citas en fechas pasadas.', horas: [], veterinarios: [] });
      return;
    }
    this.consultando.set(true);
    this.srvCita.disponibilidad({
      fecha: this.fecha(),
      veterinario_id: this.veterinarioId(),
      // Sin veterinario elegido solo cuentan los de la especialidad (Medicina General o la remisión)
      especialidad: this.veterinarioId() ? '' : this.especialidad,
      // Con la mascota, la capa de negocio indica a qué horas ya tiene cita ese día
      mascota_id: this.mascotaId(),
    }).subscribe({
      next: (r) => {
        this.disponibilidad.set(r.data);
        this.consultando.set(false);
      },
      error: (e) => {
        this.consultando.set(false);
        this.ui.error(e);
      },
    });
  }

  // Nombre del veterinario que tiene libre la hora (cuando no se eligió uno)
  vetsDeHora(hora: string): string {
    return (this.disponibilidad()?.veterinarios ?? [])
      .filter((v) => v.horas.includes(hora))
      .map((v) => v.veterinario)
      .join(', ');
  }

  ocupadaPorMascota(hora: string): boolean {
    return this.horasMascota().includes(hora);
  }

  guardar() {
    if (!this.valido() || this.ocupadaPorMascota(this.hora())) {
      return;
    }
    const salida: Record<string, any> = {
      mascota_id: Number(this.mascotaId()),
      fecha_hora: `${this.fecha()} ${this.hora()}:00`,
    };
    if (this.veterinarioId() !== '') {
      salida['veterinario_id'] = Number(this.veterinarioId());
    }
    if (this.motivo().trim() !== '') {
      salida['motivo'] = this.motivo().trim();
    }
    if (this.remision) {
      salida['cita_origen_id'] = this.remision.cita_origen_id;
    }
    this.dialogRef.close(salida);
  }
}
