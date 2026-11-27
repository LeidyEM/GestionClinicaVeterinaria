import { Injectable } from '@angular/core';
import { CrudService, limpiar } from './crud-service';
import { CategoriaMedicamentoModel, MarcaModel, MedicamentoModel } from '../models/medicamento-model';
import { Parametros, Respuesta, RespuestaLista } from '../models/interfaces';

@Injectable({ providedIn: 'root' })
export class MedicamentoService extends CrudService<MedicamentoModel> {
    constructor() {
        super('medicamentos');
    }

    // Catálogo completo sin paginar (la venta y la receta necesitan todos los productos, no solo 100)
    public catalogo(params: Parametros = {}) {
        return this.http.get<RespuestaLista<MedicamentoModel>>(this.url, { params: limpiar(params) });
    }

    // Entrada de inventario: suma unidades al stock
    public entrada(id: number, cantidad: number) {
        return this.http.put<Respuesta<MedicamentoModel>>(`${this.url}/${id}/entrada`, { cantidad });
    }

    // Categorías del catálogo (antipulgas, antibióticos…)
    public categorias() {
        return this.http.get<RespuestaLista<CategoriaMedicamentoModel>>(this.url.replace(/medicamentos$/, 'categorias-medicamento'));
    }

    // Marcas registradas
    public marcas() {
        return this.http.get<RespuestaLista<MarcaModel>>(this.url.replace(/medicamentos$/, 'marcas'));
    }
}
