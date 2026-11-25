import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { DuenoModel } from '../../../shared/models/dueno-model';
import { MedicamentoModel } from '../../../shared/models/medicamento-model';
import { METODOS_PAGO, VentaNueva } from '../../../shared/models/venta-model';
import { DuenoService } from '../../../shared/services/dueno-service';
import { MedicamentoService } from '../../../shared/services/medicamento-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';

interface LineaForm {
  medicamento_id: number | null;
  cantidad: number;
}

// Venta en mostrador: el cliente llega solo a comprar (sin cita).
// El cliente registrado es opcional; si no lo está, se puede anotar su nombre.
@Component({
  imports: [FormsModule, MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule, ColonesPipe],
  selector: 'app-frm-venta',
  styleUrl: './frm-venta.css',
  templateUrl: './frm-venta.html',
})
export class FrmVenta implements OnInit {
  private readonly dialogRef = inject(MatDialogRef<FrmVenta>);
  private readonly srvDueno = inject(DuenoService);
  private readonly srvMedicamento = inject(MedicamentoService);
  private readonly ui = inject(UiService);

  readonly metodosPago = METODOS_PAGO;
  readonly duenos = signal<DuenoModel[]>([]);
  readonly medicamentos = signal<MedicamentoModel[]>([]);

  readonly duenoId = signal<number | null>(null);
  readonly metodoPago = signal<string>('Efectivo');
  readonly observaciones = signal<string>('');
  readonly lineas = signal<LineaForm[]>([{ medicamento_id: null, cantidad: 1 }]);

  readonly total = computed(() => this.lineas()
    .reduce((suma, l) => suma + l.cantidad * Number(this.medicamento(l.medicamento_id)?.precio ?? 0), 0));
  readonly valido = computed(() => this.lineas().length > 0
    && this.lineas().every((_, i) => this.aviso(i) === '')
    && this.observaciones().length <= 255);

  ngOnInit(): void {
    this.srvDueno.todos().subscribe({
      next: (r) => this.duenos.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srvMedicamento.todos({ activo: true }).subscribe({
      next: (r) => this.medicamentos.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  agregar() {
    this.lineas.update((lista) => [...lista, { medicamento_id: null, cantidad: 1 }]);
  }

  quitar(i: number) {
    this.lineas.update((lista) => lista.filter((_, j) => j !== i));
  }

  cambiar<K extends keyof LineaForm>(i: number, campo: K, valor: LineaForm[K]) {
    this.lineas.update((lista) => lista.map((l, j) => j === i ? { ...l, [campo]: valor } : l));
  }

  aNumero(valor: unknown): number {
    return Number(valor);
  }

  medicamento(id: number | null): MedicamentoModel | undefined {
    return this.medicamentos().find((m) => m.id === id);
  }

  subtotal(l: LineaForm): number {
    return l.cantidad * Number(this.medicamento(l.medicamento_id)?.precio ?? 0);
  }

  // Mensaje de error de una línea ('' si está bien)
  aviso(i: number): string {
    const l = this.lineas()[i];
    if (l.medicamento_id === null) {
      return 'Elija el producto.';
    }
    if (this.lineas().some((otra, j) => j < i && otra.medicamento_id === l.medicamento_id)) {
      return 'Este producto ya está en la venta: cambie la cantidad en la otra línea.';
    }
    if (!Number.isInteger(l.cantidad) || l.cantidad < 1 || l.cantidad > 1000) {
      return 'La cantidad debe ser un número entero entre 1 y 1000.';
    }
    const stock = Number(this.medicamento(l.medicamento_id)?.stock ?? 0);
    if (l.cantidad > stock) {
      return `Solo hay ${stock} en inventario.`;
    }
    return '';
  }

  guardar() {
    if (!this.valido()) {
      return;
    }
    const venta: VentaNueva = {
      dueno_id: this.duenoId(),
      metodo_pago: this.metodoPago(),
      observaciones: this.observaciones().trim() || undefined,
      detalles: this.lineas().map((l) => ({ medicamento_id: l.medicamento_id!, cantidad: l.cantidad })),
    };
    this.dialogRef.close(venta);
  }
}
