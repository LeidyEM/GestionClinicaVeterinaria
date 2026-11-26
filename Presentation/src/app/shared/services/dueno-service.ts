import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { DuenoModel } from '../models/dueno-model';
import { Credenciales } from '../models/interfaces';

@Injectable({ providedIn: 'root' })
export class DuenoService extends CrudService<DuenoModel> {
    constructor() {
        super('duenos');
    }

    // Crea la cuenta web de un dueño registrado en mostrador. El usuario y la contraseña
    // temporal los genera el sistema y vienen en "credenciales"
    public crearCuenta(id: number) {
        return this.http.post<{ data: DuenoModel; credenciales: Credenciales }>(`${this.url}/${id}/usuario`, {});
    }

    // Contraseña temporal nueva para un cliente que olvidó la suya
    public restablecerPassword(id: number) {
        return this.http.post<{ message: string; credenciales: Credenciales }>(`${this.url}/${id}/password`, {});
    }
}
