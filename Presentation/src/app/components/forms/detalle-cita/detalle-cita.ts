import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { CitaModel } from '../../../shared/models/cita-model';
import { CitaService } from '../../../shared/services/cita-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';
import { esActivo } from '../../../shared/helpers/utilidades';

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, ColonesPipe, FechaPipe],
  selector: 'app-detalle-cita',
  styleUrl: './detalle-cita.css',
  templateUrl: './detalle-cita.html',
})
export class DetalleCita implements OnInit {
  readonly data = inject<{ id: number }>(MAT_DIALOG_DATA);
  private readonly srvCita = inject(CitaService);
  private readonly ui = inject(UiService);

  readonly cita = signal<CitaModel | null>(null);
  readonly esActivo = esActivo;

  ngOnInit(): void {
    this.srvCita.obtener(this.data.id).subscribe({
      next: (r) => this.cita.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  subtotal(cantidad: number | string, precio: number | string | null): number {
    return Number(cantidad) * Number(precio ?? 0);
  }

  claseEstado(estado: string): string {
    return 'estado estado-' + estado.split(' ')[0];
  }
}
