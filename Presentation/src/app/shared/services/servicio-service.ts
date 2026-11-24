import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { ServicioModel } from '../models/servicio-model';

@Injectable({ providedIn: 'root' })
export class ServicioService extends CrudService<ServicioModel> {
    constructor() {
        super('servicios');
    }
}
