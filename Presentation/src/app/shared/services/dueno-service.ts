import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { DuenoModel } from '../models/dueno-model';

@Injectable({ providedIn: 'root' })
export class DuenoService extends CrudService<DuenoModel> {
    constructor() {
        super('duenos');
    }

    // Crea el usuario de un dueño registrado en mostrador (para la web o la app)
    public crearCuenta(id: number, datos: { username: string; password: string }) {
        return this.http.post<any>(`${this.url}/${id}/usuario`, datos);
    }
}
