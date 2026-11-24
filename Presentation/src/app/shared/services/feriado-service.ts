import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { FeriadoModel } from '../models/otros-model';

@Injectable({ providedIn: 'root' })
export class FeriadoService extends CrudService<FeriadoModel> {
    constructor() {
        super('feriados');
    }
}
