import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { UsuarioModel } from '../models/otros-model';

@Injectable({ providedIn: 'root' })
export class UsuarioService extends CrudService<UsuarioModel> {
    constructor() {
        super('usuarios');
    }
}
