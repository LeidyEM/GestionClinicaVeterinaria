import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { HorarioModel } from '../models/veterinario-model';

@Injectable({ providedIn: 'root' })
export class HorarioVeterinarioService extends CrudService<HorarioModel> {
    constructor() {
        super('horarios-veterinario');
    }
}
