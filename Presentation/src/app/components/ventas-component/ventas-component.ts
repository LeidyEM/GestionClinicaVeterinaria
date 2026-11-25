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
import { VentaModel, VentaNueva } from '../../shared/models/venta-model';
import { Roles } from '../../shared/models/roles';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../shared/helpers/pipes/fecha-pipe';
import { FrmVenta } from '../forms/frm-venta/frm-venta';
import { DetalleVenta } from '../forms/detalle-venta/detalle-venta';

// Ventas sin cita (el cliente llega solo a comprar): recepción y administración registran;
// solo el administrador puede anular una venta (devuelve las unidades al inventario).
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
  readonly columnas = ['fecha', 'cliente', 'unidades', 'metodo_pago', 'total', 'estado', 'botonera'];
  filtro = { desde: '', hasta: '', estado: '' };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    this.buscar();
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
    this.filtro = { desde: '', hasta: '', estado: '' };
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
    this.ui.confirmar(`¿Anular la venta #${v.id}? Las unidades vuelven al inventario.`, 'Sí, anular')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.srv.cancelar(v.id).subscribe({
          next: () => {
            this.ui.exito('Venta anulada');
            this.srv.recargar();
          },
          error: (e) => this.ui.error(e),
        });
      });
  }
}
