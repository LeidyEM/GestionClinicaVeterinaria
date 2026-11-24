import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { EspecieModel } from '../models/mascota-model';

@Injectable({ providedIn: 'root' })
export class EspecieService extends CrudService<EspecieModel> {
    constructor() {
        super('especies');
    }
}
