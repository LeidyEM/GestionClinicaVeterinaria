import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MedicamentoModel } from '../../shared/models/medicamento-model';
import { DIAS_PARA_RETIRAR, VentaModel } from '../../shared/models/venta-model';
import { VentaService } from '../../shared/services/venta-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { DetalleVenta } from '../forms/detalle-venta/detalle-venta';

interface LineaCarrito {
  producto: MedicamentoModel;
  cantidad: number;
}

// Tienda en línea del cliente: encarga productos de venta libre y los retira y paga en la clínica.
// Las unidades quedan apartadas; si no lo retira en DIAS_PARA_RETIRAR días, el pedido se cancela solo.
@Component({
  imports: [FormsModule, MatIconModule, MatTooltipModule, ColonesPipe, FechaPipe],
  selector: 'app-tienda-component',
  styleUrl: './tienda-component.css',
  templateUrl: './tienda-component.html',
})
export class TiendaComponent implements OnInit {
  readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);
  private readonly dialog = inject(MatDialog);

  readonly diasParaRetirar = DIAS_PARA_RETIRAR;
  readonly productos = signal<MedicamentoModel[]>([]);
  readonly cargando = signal(true);
  readonly busqueda = signal('');
  readonly carrito = signal<LineaCarrito[]>([]);
  readonly nota = signal('');
  readonly enviando = signal(false);

  readonly visibles = computed(() => {
    const texto = this.busqueda().trim().toLowerCase();
    return this.productos().filter((p) =>
      !texto || `${p.nombre} ${p.contenido} ${p.marca}`.toLowerCase().includes(texto));
  });
  readonly total = computed(() => this.carrito()
    .reduce((suma, l) => suma + l.cantidad * Number(l.producto.precio), 0));
  readonly unidades = computed(() => this.carrito().reduce((suma, l) => suma + l.cantidad, 0));

  // Mis pedidos y compras (la capa de negocio filtra por el cliente de la sesión)
  readonly pedidos = computed(() => this.srv.lista.value()?.data ?? []);

  ngOnInit(): void {
    this.cargarCatalogo();
    this.srv.filtrar({}, 0, 20);
  }

  cargarCatalogo() {
    this.cargando.set(true);
    this.srv.tienda().subscribe({
      next: (r) => {
        this.productos.set(r.data);
        this.cargando.set(false);
      },
      error: (e) => {
        this.cargando.set(false);
        this.ui.error(e);
      },
    });
  }

  enCarrito(p: MedicamentoModel): number {
    return this.carrito().find((l) => l.producto.id === p.id)?.cantidad ?? 0;
  }

  // Suma o resta unidades sin pasar de las existencias
  cambiar(p: MedicamentoModel, delta: number) {
    const nueva = Math.min(Math.max(this.enCarrito(p) + delta, 0), Number(p.stock));
    this.carrito.update((lista) => {
      const sin = lista.filter((l) => l.producto.id !== p.id);
      return nueva > 0 ? [...sin, { producto: p, cantidad: nueva }] : sin;
    });
  }

  quitar(p: MedicamentoModel) {
    this.carrito.update((lista) => lista.filter((l) => l.producto.id !== p.id));
  }

  subtotal(l: LineaCarrito): number {
    return l.cantidad * Number(l.producto.precio);
  }

  pocos(p: MedicamentoModel): boolean {
    return Number(p.stock) <= 5;
  }

  enviar() {
    if (!this.carrito().length || this.enviando()) {
      return;
    }
    this.ui.confirmar(
      `Su pedido queda apartado. Retírelo y páguelo en la clínica en los próximos ${DIAS_PARA_RETIRAR} días; ` +
      'si no, se cancela solo. ¿Enviar el pedido?', 'Sí, enviar pedido')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.enviando.set(true);
        this.srv.pedir({
          observaciones: this.nota().trim() || undefined,
          detalles: this.carrito().map((l) => ({ medicamento_id: l.producto.id!, cantidad: l.cantidad })),
        }).subscribe({
          next: () => {
            this.enviando.set(false);
            this.ui.exito('Pedido enviado: lo esperamos en la clínica');
            this.carrito.set([]);
            this.nota.set('');
            this.cargarCatalogo();
            this.srv.recargar();
          },
          error: (e) => {
            this.enviando.set(false);
            this.ui.error(e);
            this.cargarCatalogo();
          },
        });
      });
  }

  ver(v: VentaModel) {
    this.dialog.open(DetalleVenta, { width: '95vw', maxWidth: '34rem', data: { id: v.id } });
  }

  cancelar(v: VentaModel) {
    this.ui.confirmar(`¿Cancelar el pedido #${v.id}?`, 'Sí, cancelar').subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.cancelar(v.id).subscribe({
        next: () => {
          this.ui.exito('Pedido cancelado');
          this.srv.recargar();
          this.cargarCatalogo();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // Fecha límite para retirar un pedido pendiente
  limite(v: VentaModel): string {
    const fecha = new Date(v.fecha.replace(' ', 'T'));
    fecha.setDate(fecha.getDate() + DIAS_PARA_RETIRAR);
    return fecha.toLocaleString('es-CR', { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' });
  }

  textoEstado(v: VentaModel): string {
    if (v.estado === 'Pendiente') {
      return 'Por retirar';
    }
    if (v.estado === 'Entregada') {
      return v.origen === 'En línea' ? 'Retirado' : 'Compra en la clínica';
    }
    return 'Cancelado';
  }
}
