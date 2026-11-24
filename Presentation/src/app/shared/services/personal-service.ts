import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { PersonalModel } from '../models/personal-model';

@Injectable({ providedIn: 'root' })
export class PersonalService extends CrudService<PersonalModel> {
    constructor() {
        super('personal');
    }
}
