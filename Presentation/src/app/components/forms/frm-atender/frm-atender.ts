import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { CitaModel } from '../../../shared/models/cita-model';
import { ServicioModel } from '../../../shared/models/servicio-model';
import { ESPECIALISTAS } from '../../../shared/models/veterinario-model';
import { CitaService } from '../../../shared/services/cita-service';
import { ServicioService } from '../../../shared/services/servicio-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';

// El veterinario registra el diagnóstico/tratamiento y los servicios realizados.
// La cita queda "Atendida" y cada servicio guarda el precio que tenía ese día.
@Component({
  imports: [FormsModule, MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
            ColonesPipe, FechaPipe],
  selector: 'app-frm-atender',
  styleUrl: './frm-atender.css',
  templateUrl: './frm-atender.html',
})
export class FrmAtender implements OnInit {
  readonly data = inject<{ cita: CitaModel }>(MAT_DIALOG_DATA);
  private readonly dialogRef = inject(MatDialogRef<FrmAtender>);
  private readonly srvCita = inject(CitaService);
  private readonly srvServicio = inject(ServicioService);
  private readonly ui = inject(UiService);

  readonly servicios = signal<ServicioModel[]>([]);
  readonly elegidos = signal<number[]>([]);
  readonly observaciones = signal<string>(this.data.cita.observaciones ?? '');
  // Remisión opcional: el médico indica a qué especialidad debe ir la mascota.
  // Después la recepción o el dueño agendan la cita con el especialista.
  readonly especialistas = ESPECIALISTAS;
  readonly remitirA = signal<string>(this.data.cita.especialidad_remitida ?? '');

  readonly total = computed(() => this.servicios()
    .filter((s) => this.elegidos().includes(s.id!))
    .reduce((suma, s) => suma + Number(s.precio), 0));
  readonly valido = computed(() => this.observaciones().trim().length >= 3);

  ngOnInit(): void {
    this.srvServicio.todos({ activo: true }).subscribe({
      next: (r) => this.servicios.set(r.data),
      error: (e) => this.ui.error(e),
    });
    // Si ya estaba atendida se cargan los servicios que tenía
    this.srvCita.obtener(this.data.cita.id).subscribe({
      next: (r) => this.elegidos.set((r.data.servicios ?? []).map((s) => Number(s.servicio_id))),
    });
  }

  alternar(id: number, marcado: boolean) {
    this.elegidos.update((lista) => marcado ? [...lista, id] : lista.filter((x) => x !== id));
  }

  guardar() {
    if (this.valido()) {
      this.dialogRef.close({
        observaciones: this.observaciones().trim(),
        servicios: this.elegidos(),
        especialidad_remitida: this.remitirA(),   // '' = sin remisión
      });
    }
  }
}
