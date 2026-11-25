import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { VentaModel } from '../../../shared/models/venta-model';
import { VentaService } from '../../../shared/services/venta-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule, ColonesPipe, FechaPipe],
  selector: 'app-detalle-venta',
  styleUrl: './detalle-venta.css',
  templateUrl: './detalle-venta.html',
})
export class DetalleVenta implements OnInit {
  readonly data = inject<{ id: number }>(MAT_DIALOG_DATA);
  private readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);

  readonly venta = signal<VentaModel | null>(null);

  ngOnInit(): void {
    this.srv.obtener(this.data.id).subscribe({
      next: (r) => this.venta.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }
}
