import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { RazaModel } from '../models/mascota-model';

@Injectable({ providedIn: 'root' })
export class RazaService extends CrudService<RazaModel> {
    constructor() {
        super('razas');
    }
}
