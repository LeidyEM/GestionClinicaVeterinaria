import { Component, computed, DestroyRef, inject, OnInit, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { MatAutocompleteModule, MatAutocompleteSelectedEvent } from '@angular/material/autocomplete';
import { MatButtonModule } from '@angular/material/button';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { debounceTime, distinctUntilChanged, of, Subject, switchMap, catchError, map } from 'rxjs';
import { DuenoModel } from '../../../shared/models/dueno-model';
import { MedicamentoModel, urlImagen } from '../../../shared/models/medicamento-model';
import { METODOS_PAGO, VentaNueva } from '../../../shared/models/venta-model';
import { DuenoService } from '../../../shared/services/dueno-service';
import { MedicamentoService } from '../../../shared/services/medicamento-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';

interface LineaForm {
  medicamento_id: number | null;
  cantidad: number;
  busqueda: string;              // lo que se escribe para buscar el producto
}

// Venta en mostrador: el cliente llega solo a comprar (sin cita).
// El cliente registrado es opcional y se busca por nombre o cédula; si no lo está, se puede anotar su nombre.
// Los productos también se buscan escribiendo (nombre, marca o contenido), con foto, precio y existencias.
@Component({
  imports: [FormsModule, MatAutocompleteModule, MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule,
            MatTooltipModule, ColonesPipe],
  selector: 'app-frm-venta',
  styleUrl: './frm-venta.css',
  templateUrl: './frm-venta.html',
})
export class FrmVenta implements OnInit {
  private readonly dialogRef = inject(MatDialogRef<FrmVenta>);
  private readonly srvDueno = inject(DuenoService);
  private readonly srvMedicamento = inject(MedicamentoService);
  private readonly ui = inject(UiService);
  private readonly destroyRef = inject(DestroyRef);

  readonly metodosPago = METODOS_PAGO;
  readonly urlImagen = urlImagen;
  readonly medicamentos = signal<MedicamentoModel[]>([]);

  // ---- Cliente ----
  readonly cliente = signal<DuenoModel | null>(null);
  readonly textoCliente = signal('');
  readonly resultadosCliente = signal<DuenoModel[]>([]);
  readonly buscandoCliente = signal(false);
  private readonly busquedaCliente = new Subject<string>();

  readonly metodoPago = signal<string>('Efectivo');
  readonly observaciones = signal<string>('');
  readonly lineas = signal<LineaForm[]>([{ medicamento_id: null, cantidad: 1, busqueda: '' }]);

  readonly total = computed(() => this.lineas()
    .reduce((suma, l) => suma + l.cantidad * Number(this.medicamento(l.medicamento_id)?.precio ?? 0), 0));
  readonly valido = computed(() => this.lineas().length > 0
    && this.lineas().every((_, i) => this.aviso(i) === '')
    && this.observaciones().length <= 255);

  ngOnInit(): void {
    this.srvMedicamento.catalogo({ activo: true }).subscribe({
      next: (r) => this.medicamentos.set(r.data),
      error: (e) => this.ui.error(e),
    });

    // Busca en el servidor mientras se escribe (espera a que deje de teclear)
    this.busquedaCliente.pipe(
      map((t) => t.trim()),
      debounceTime(300),
      distinctUntilChanged(),
      switchMap((t) => {
        if (t.length < 2) {
          return of([] as DuenoModel[]);
        }
        this.buscandoCliente.set(true);
        return this.srvDueno.buscar(t).pipe(map((r) => r.data), catchError(() => of([] as DuenoModel[])));
      }),
      takeUntilDestroyed(this.destroyRef),
    ).subscribe((lista) => {
      this.buscandoCliente.set(false);
      this.resultadosCliente.set(lista);
    });
  }

  // ---- Cliente ----
  escribirCliente(texto: string | DuenoModel) {
    if (typeof texto !== 'string') {
      return;                      // al elegir una opción, el autocompletado envía el objeto
    }
    this.textoCliente.set(texto);
    this.busquedaCliente.next(texto);
  }

  elegirCliente(e: MatAutocompleteSelectedEvent) {
    this.cliente.set(e.option.value as DuenoModel);
    this.textoCliente.set('');
    this.resultadosCliente.set([]);
  }

  quitarCliente() {
    this.cliente.set(null);
  }

  // ---- Productos ----
  // Coincidencias para la línea i (máximo 30), sin los productos ya agregados en otras líneas
  opciones(i: number): MedicamentoModel[] {
    const texto = this.lineas()[i].busqueda.trim().toLowerCase();
    const usados = new Set(this.lineas().filter((_, j) => j !== i).map((l) => l.medicamento_id));
    const palabras = texto.split(/\s+/).filter(Boolean);
    return this.medicamentos()
      .filter((m) => !usados.has(m.id!))
      .filter((m) => {
        const todo = `${m.nombre} ${m.marca} ${m.contenido} ${m.categoria ?? ''}`.toLowerCase();
        return palabras.every((p) => todo.includes(p));
      })
      .slice(0, 30);
  }

  escribirProducto(i: number, texto: string | MedicamentoModel) {
    if (typeof texto !== 'string') {
      return;
    }
    // Al escribir otra cosa se quita el producto elegido
    this.lineas.update((lista) => lista.map((l, j) => j === i ? { ...l, busqueda: texto, medicamento_id: null } : l));
  }

  elegirProducto(i: number, e: MatAutocompleteSelectedEvent) {
    const m = e.option.value as MedicamentoModel;
    this.lineas.update((lista) => lista.map((l, j) => j === i ? { ...l, medicamento_id: m.id!, busqueda: '' } : l));
  }

  cambiarProducto(i: number) {
    this.lineas.update((lista) => lista.map((l, j) => j === i ? { ...l, medicamento_id: null, busqueda: '' } : l));
  }

  agregar() {
    this.lineas.update((lista) => [...lista, { medicamento_id: null, cantidad: 1, busqueda: '' }]);
  }

  quitar(i: number) {
    this.lineas.update((lista) => lista.filter((_, j) => j !== i));
  }

  cambiarCantidad(i: number, valor: unknown) {
    const cantidad = Number(valor);
    this.lineas.update((lista) => lista.map((l, j) => j === i ? { ...l, cantidad } : l));
  }

  // El cuadro de texto muestra el objeto elegido así (o el texto escrito)
  readonly mostrarNada = () => '';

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
      return 'Busque y elija el producto.';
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
      dueno_id: this.cliente()?.id ?? null,
      metodo_pago: this.metodoPago(),
      observaciones: this.observaciones().trim() || undefined,
      detalles: this.lineas().map((l) => ({ medicamento_id: l.medicamento_id!, cantidad: l.cantidad })),
    };
    this.dialogRef.close(venta);
  }
}
