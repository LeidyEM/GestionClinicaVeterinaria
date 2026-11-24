import { Injectable } from '@angular/core';
import { CrudService } from './crud-service';
import { MascotaModel } from '../models/mascota-model';

@Injectable({ providedIn: 'root' })
export class MascotaService extends CrudService<MascotaModel> {
    constructor() {
        super('mascotas');
    }

    // Foto de la mascota (multipart/form-data, campo "foto"): galería o cámara del celular
    public subirFoto(id: number, archivo: File) {
        const datos = new FormData();
        datos.append('foto', archivo);
        return this.http.post<any>(`${this.url}/${id}/foto`, datos);
    }
}
