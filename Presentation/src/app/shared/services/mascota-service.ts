import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { MascotaModel } from '../models/mascota-model';

@Injectable({ providedIn: 'root' })
export class MascotaService extends CrudService<MascotaModel> {
    constructor() {
        super('mascotas');
    }

    // Sube la foto
    public subirFoto(id: number, archivo: File) {
        const datos = new FormData();
        datos.append('foto', archivo);
        return this.http.post<any>(`${this.url}/${id}/foto`, datos);
    }
}
