import { Injectable } from '@angular/core';
import { CrudService, limpiar } from './crud-service';
import { CitaModel, CitaNueva, Disponibilidad } from '../models/cita-model';
import { LineaReceta } from '../models/medicamento-model';
import { Parametros, Respuesta, RespuestaLista } from '../models/interfaces';

@Injectable({ providedIn: 'root' })
export class CitaService extends CrudService<CitaModel> {
    constructor() {
        super('citas');
    }

    // Horas libres de una fecha (veterinario opcional; mascota para validar una cita por día)
    public disponibilidad(params: Parametros) {
        return this.http.get<Respuesta<Disponibilidad>>(`${this.url}/disponibilidad`, { params: limpiar(params) });
    }

    public agendar(datos: CitaNueva) {
        return this.http.post<Respuesta<CitaModel>>(this.url, datos);
    }

    public porMascota(id: number) {
        return this.http.get<RespuestaLista<CitaModel>>(`${this.url}/mascota/${id}`);
    }

    public reprogramar(id: number, datos: { fecha_hora: string; veterinario_id?: number }) {
        return this.http.put<any>(`${this.url}/${id}/reprogramar`, datos);
    }

    public reasignar(id: number, veterinario_id: number) {
        return this.http.put<any>(`${this.url}/${id}/reasignar`, { veterinario_id });
    }

    public cancelar(id: number) {
        return this.http.put<any>(`${this.url}/${id}/cancelar`, {});
    }

    public noAsistio(id: number) {
        return this.http.put<any>(`${this.url}/${id}/no-asistio`, {});
    }

    public atender(id: number, datos: { observaciones: string; servicios: number[]; medicamentos?: LineaReceta[];
                                        especialidad_remitida?: string }) {
        return this.http.put<any>(`${this.url}/${id}/atender`, datos);
    }
}
