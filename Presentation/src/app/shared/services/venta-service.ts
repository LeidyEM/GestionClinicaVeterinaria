import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { PedidoNuevo, VentaModel, VentaNueva } from '../models/venta-model';
import { MedicamentoModel } from '../models/medicamento-model';
import { Respuesta, RespuestaLista } from '../models/interfaces';
import { environment } from '../../../environments/environment';

@Injectable({ providedIn: 'root' })
export class VentaService extends CrudService<VentaModel> {
    constructor() {
        super('ventas');
    }

    // Registra una venta de mostrador (rebaja el inventario)
    public registrar(venta: VentaNueva) {
        return this.http.post<Respuesta<VentaModel>>(this.url, venta);
    }

    // Pedido en línea del cliente: se retira y paga en la clínica
    public pedir(pedido: PedidoNuevo) {
        return this.http.post<Respuesta<VentaModel>>(`${environment.servidor}/pedidos`, pedido);
    }

    // Catálogo de la tienda: productos de venta libre con existencias
    public tienda() {
        return this.http.get<RespuestaLista<MedicamentoModel>>(`${environment.servidor}/tienda/productos`);
    }

    // El cliente llegó por su pedido: se cobra y se entrega
    public entregar(id: number, metodo_pago: string) {
        return this.http.put<Respuesta<VentaModel>>(`${this.url}/${id}/entregar`, { metodo_pago });
    }

    // Anula la venta o cancela el pedido: las unidades vuelven al inventario
    public cancelar(id: number) {
        return this.http.put<Respuesta<VentaModel>>(`${this.url}/${id}/cancelar`, {});
    }
}
