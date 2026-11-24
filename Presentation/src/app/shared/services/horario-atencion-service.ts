import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { HorarioAtencionModel } from '../models/otros-model';

@Injectable({ providedIn: 'root' })
export class HorarioAtencionService extends CrudService<HorarioAtencionModel> {
    constructor() {
        super('horarios-atencion');
    }
}
