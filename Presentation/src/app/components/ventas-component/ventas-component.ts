import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { VentaService } from '../../shared/services/venta-service';
import { UiService } from '../../shared/services/ui-service';
import { AuthService } from '../../shared/services/auth-service';
import { METODOS_PAGO, VentaModel, VentaNueva } from '../../shared/models/venta-model';
import { CampoForm } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { FrmVenta } from '../forms/frm-venta/frm-venta';
import { DetalleVenta } from '../forms/detalle-venta/detalle-venta';

// Ventas sin cita: en mostrador (el cliente llega solo a comprar) y pedidos en línea que el
// cliente retira y paga aquí. Recepción entrega o cancela pedidos pendientes; solo el
// administrador anula una venta ya entregada. Cancelar o anular devuelve las unidades al inventario.
const CAMPOS_ENTREGA: CampoForm[] = [
  { nombre: 'metodo_pago', etiqueta: '¿Cómo pagó el cliente?', tipo: 'select', requerido: true,
    opciones: METODOS_PAGO.map((m) => ({ valor: m, texto: m })), porDefecto: 'Efectivo' },
];
@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, ColonesPipe, FechaPipe],
  selector: 'app-ventas-component',
  styleUrl: './ventas-component.css',
  templateUrl: './ventas-component.html',
})
export class VentasComponent implements OnInit {
  readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);
  private readonly dialog = inject(MatDialog);
  private readonly srvAuth = inject(AuthService);

  readonly puedeAnular = computed(() => this.srvAuth.tieneRol(Roles.Admin));
  readonly columnas = ['fecha', 'origen', 'cliente', 'unidades', 'metodo_pago', 'total', 'estado', 'botonera'];
  filtro = { desde: '', hasta: '', estado: '', origen: '' };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    this.buscar();
  }

  // Atajo: los pedidos en línea que esperan a que el cliente los retire
  verPendientes() {
    this.filtro = { desde: '', hasta: '', estado: 'Pendiente', origen: 'En línea' };
    this.buscar();
  }

  // Recepción cancela pedidos pendientes; una venta entregada solo la anula el administrador
  puedeCancelar(v: VentaModel): boolean {
    return v.estado === 'Pendiente' || (v.estado === 'Entregada' && this.puedeAnular());
  }

  // El cliente llegó por su pedido en línea: se registra cómo pagó y se entrega
  entregar(v: VentaModel) {
    this.ui.formulario(`Entregar pedido #${v.id} (${v.cliente ?? 'cliente'})`, CAMPOS_ENTREGA).subscribe((d) => {
      if (!d) {
        return;
      }
      this.srv.entregar(v.id, String(d['metodo_pago'])).subscribe({
        next: () => {
          this.ui.exito('Pedido entregado');
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  buscar(pagina = 0) {
    if (this.filtro.desde && this.filtro.hasta && this.filtro.desde > this.filtro.hasta) {
      this.ui.exito('La fecha "desde" debe ser menor o igual a "hasta"');
      return;
    }
    this.pagina = pagina;
    this.srv.filtrar(this.filtro, pagina * this.size, this.size);
  }

  cambiarPagina(e: PageEvent) {
    this.size = e.pageSize;
    this.buscar(e.pageIndex);
  }

  limpiar() {
    this.filtro = { desde: '', hasta: '', estado: '', origen: '' };
    this.buscar();
  }

  nueva() {
    this.dialog.open(FrmVenta, { width: '95vw', maxWidth: '42rem', disableClose: true })
      .afterClosed().subscribe((venta?: VentaNueva | false) => {
        if (!venta) {
          return;
        }
        this.srv.registrar(venta).subscribe({
          next: (r) => {
            this.ui.exito('Venta registrada');
            this.srv.recargar();
            this.ver(r.data);
          },
          error: (e) => this.ui.error(e),
        });
      });
  }

  ver(v: VentaModel) {
    this.dialog.open(DetalleVenta, { width: '95vw', maxWidth: '34rem', data: { id: v.id } });
  }

  anular(v: VentaModel) {
    const pedido = v.estado === 'Pendiente';
    this.ui.confirmar(pedido
      ? `¿Cancelar el pedido #${v.id}? Las unidades apartadas vuelven al inventario.`
      : `¿Anular la venta #${v.id}? Las unidades vuelven al inventario.`, pedido ? 'Sí, cancelar' : 'Sí, anular')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.srv.cancelar(v.id).subscribe({
          next: () => {
            this.ui.exito(pedido ? 'Pedido cancelado' : 'Venta anulada');
            this.srv.recargar();
          },
          error: (e) => this.ui.error(e),
        });
      });
  }
}
