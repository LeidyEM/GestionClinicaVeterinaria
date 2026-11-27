import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../../environments/environment';
import { Parametros } from '../models/interfaces';
import { limpiar } from './crud-service';

const _SERVIDOR = environment.servidor;

// Dashboard según el rol y reportes del administrador
@Injectable({ providedIn: 'root' })
export class DashboardService {
    private readonly http = inject(HttpClient);

    public dashboard() {
        return this.http.get<{ data: any }>(`${_SERVIDOR}/dashboard`);
    }

    public reporte(nombre: 'citas-periodo' | 'servicios' | 'productos' | 'ingresos-mensuales' | 'citas-veterinario' | 'mascotas-especie',
                   params: Parametros = {}) {
        return this.http.get<any>(`${_SERVIDOR}/reportes/${nombre}`, { params: limpiar(params) });
    }
}
