import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { DIAS_PARA_RETIRAR, VentaModel } from '../../shared/models/venta-model';
import { VentaService } from '../../shared/services/venta-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { DetalleVenta } from '../forms/detalle-venta/detalle-venta';

// Pedidos en línea y compras en la clínica del cliente, con su estado.
// La capa de negocio solo le devuelve los suyos.
@Component({
  imports: [FormsModule, RouterLink, MatIconModule, MatPaginatorModule, MatTooltipModule, ColonesPipe, FechaPipe],
  selector: 'app-mis-pedidos-component',
  styleUrl: './mis-pedidos-component.css',
  templateUrl: './mis-pedidos-component.html',
})
export class MisPedidosComponent implements OnInit {
  readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);
  private readonly dialog = inject(MatDialog);

  readonly diasParaRetirar = DIAS_PARA_RETIRAR;
  filtro = { estado: '', origen: '' };
  size = 10;
  pagina = 0;

  readonly pedidos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);
  readonly porRetirar = computed(() => this.pedidos().filter((v) => v.estado === 'Pendiente').length);

  ngOnInit(): void {
    this.buscar();
  }

  buscar(pagina = 0) {
    this.pagina = pagina;
    this.srv.filtrar(this.filtro, pagina * this.size, this.size);
  }

  cambiarPagina(e: PageEvent) {
    this.size = e.pageSize;
    this.buscar(e.pageIndex);
  }

  ver(v: VentaModel) {
    this.dialog.open(DetalleVenta, { width: '95vw', maxWidth: '34rem', data: { id: v.id } });
  }

  cancelar(v: VentaModel) {
    this.ui.confirmar(`¿Cancelar el pedido #${v.id}? Los productos dejan de estar apartados.`, 'Sí, cancelar')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.srv.cancelar(v.id).subscribe({
          next: () => {
            this.ui.exito('Pedido cancelado');
            this.srv.recargar();
          },
          error: (e) => this.ui.error(e),
        });
      });
  }

  // Fecha límite para retirar un pedido pendiente (la calcula la capa de datos en días hábiles)
  limite(v: VentaModel): string {
    if (!v.fecha_limite) {
      return '';
    }
    const fecha = new Date(v.fecha_limite.replace(' ', 'T'));
    return fecha.toLocaleString('es-CR', { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' });
  }

  textoEstado(v: VentaModel): string {
    if (v.estado === 'Pendiente') {
      return 'Por retirar';
    }
    if (v.estado === 'Entregada') {
      return v.origen === 'En línea' ? 'Retirado' : 'Comprado en la clínica';
    }
    return 'Cancelado';
  }

  unidades(v: VentaModel): string {
    const n = Number(v.unidades);
    return `${n} ${n === 1 ? 'producto' : 'productos'}`;
  }

  icono(v: VentaModel): string {
    return v.estado === 'Pendiente' ? 'schedule' : v.estado === 'Entregada' ? 'check_circle' : 'cancel';
  }
}
