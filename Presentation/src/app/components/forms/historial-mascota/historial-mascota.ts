import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MascotaModel } from '../../../shared/models/mascota-model';
import { CitaService } from '../../../shared/services/cita-service';
import { UiService } from '../../../shared/services/ui-service';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';

// GET /citas/mascota/{id}: "servicios" llega separado por comas y "medicamentos" por punto y coma
interface CitaHistorial {
  id: number;
  fecha_hora: string;
  estado: string;
  motivo: string | null;
  observaciones: string | null;
  veterinario: string;
  servicios: string | null;
  medicamentos: string | null;
  total: number | string;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, FechaPipe, ColonesPipe],
  selector: 'app-historial-mascota',
  styleUrl: './historial-mascota.css',
  templateUrl: './historial-mascota.html',
})
export class HistorialMascota implements OnInit {
  readonly data = inject<{ mascota: MascotaModel }>(MAT_DIALOG_DATA);
  private readonly srvCita = inject(CitaService);
  private readonly ui = inject(UiService);

  readonly citas = signal<CitaHistorial[]>([]);
  readonly cargando = signal(true);

  ngOnInit(): void {
    this.srvCita.porMascota(this.data.mascota.id!).subscribe({
      next: (r) => {
        this.citas.set(r.data as unknown as CitaHistorial[]);
        this.cargando.set(false);
      },
      error: (e) => {
        this.cargando.set(false);
        this.ui.error(e);
      },
    });
  }

  // Cada medicamento recetado en su propia línea
  lista(texto: string): string[] {
    return texto.split('; ');
  }

  claseEstado(estado: string): string {
    return 'estado estado-' + estado.split(' ')[0];
  }
}
