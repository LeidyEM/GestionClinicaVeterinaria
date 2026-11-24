import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { VeterinarioModel } from '../models/veterinario-model';

@Injectable({ providedIn: 'root' })
export class VeterinarioService extends CrudService<VeterinarioModel> {
    constructor() {
        super('veterinarios');
    }
}
