import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { DuenoModel } from '../models/dueno-model';
import { Credenciales, RespuestaLista } from '../models/interfaces';

@Injectable({ providedIn: 'root' })
export class DuenoService extends CrudService<DuenoModel> {
    constructor() {
        super('duenos');
    }

    // Busca por nombre o cédula (máximo 10)
    public buscar(texto: string) {
        const t = texto.trim();
        const params: Record<string, string> = /^\d+$/.test(t) ? { cedula: t } : { nombre: t };
        return this.http.get<RespuestaLista<DuenoModel>>(`${this.url}/filter/0/10`, { params });
    }

    // Crea la cuenta web
    public crearCuenta(id: number) {
        return this.http.post<{ data: DuenoModel; credenciales: Credenciales }>(`${this.url}/${id}/usuario`, {});
    }

    // Nueva contraseña temporal
    public restablecerPassword(id: number) {
        return this.http.post<{ message: string; credenciales: Credenciales }>(`${this.url}/${id}/password`, {});
    }
}
