import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { VentaModel, VentaNueva } from '../models/venta-model';
import { Respuesta } from '../models/interfaces';

@Injectable({ providedIn: 'root' })
export class VentaService extends CrudService<VentaModel> {
    constructor() {
        super('ventas');
    }

    // Registra una venta de mostrador (rebaja el inventario)
    public registrar(venta: VentaNueva) {
        return this.http.post<Respuesta<VentaModel>>(this.url, venta);
    }

    // Anula la venta: las unidades vuelven al inventario (solo administrador)
    public cancelar(id: number) {
        return this.http.put<Respuesta<VentaModel>>(`${this.url}/${id}/cancelar`, {});
    }
}
