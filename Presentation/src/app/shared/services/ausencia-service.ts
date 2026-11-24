import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { AusenciaModel } from '../models/veterinario-model';

@Injectable({ providedIn: 'root' })
export class AusenciaService extends CrudService<AusenciaModel> {
    constructor() {
        super('ausencias-veterinario');
    }
}
