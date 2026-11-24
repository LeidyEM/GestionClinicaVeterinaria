import { inject, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { environment } from '../../../environments/environment';
import { Parametros, Respuesta, RespuestaLista } from '../models/interfaces';

// Quita los filtros vacíos para no enviarlos en la URL
export function limpiar(params: Parametros = {}): Record<string, string | number | boolean> {
    const resultado: Record<string, string | number | boolean> = {};
    for (const [clave, valor] of Object.entries(params)) {
        if (valor !== '' && valor !== null && valor !== undefined) {
            resultado[clave] = valor;
        }
    }
    return resultado;
}

// Servicio base: cada entidad lo extiende indicando su recurso de la API (ej. 'duenos').
// La lista paginada usa httpResource, igual que MedicoService del proyecto de clase.
export class CrudService<T> {
    protected readonly http = inject(HttpClient);
    protected readonly url: string;

    private readonly consulta = signal<{ offset: number; size: number; params: Parametros } | null>(null);

    readonly lista = httpResource<RespuestaLista<T>>(() => {
        const consulta = this.consulta();
        if (consulta === null) {
            return undefined;
        }
        return {
            url: `${this.url}/filter/${consulta.offset}/${consulta.size}`,
            params: limpiar(consulta.params),
        };
    });

    constructor(recurso: string) {
        this.url = `${environment.servidor}/${recurso}`;
    }

    // Cambia los filtros o la página: httpResource vuelve a consultar solo
    public filtrar(params: Parametros = {}, offset = 0, size = 10): void {
        this.consulta.set({ offset, size, params: { ...params } });
    }

    public recargar(): void {
        this.lista.reload();
    }

    // Lista completa (hasta 100) para llenar selects
    public todos(params: Parametros = {}) {
        return this.http.get<RespuestaLista<T>>(`${this.url}/filter/0/100`, { params: limpiar(params) });
    }

    public obtener(id: number) {
        return this.http.get<Respuesta<T>>(`${this.url}/${id}`);
    }

    public crear(datos: Partial<T> | Record<string, unknown>) {
        return this.http.post<Respuesta<T>>(this.url, datos);
    }

    public actualizar(id: number, datos: Partial<T> | Record<string, unknown>) {
        return this.http.put<Respuesta<T>>(`${this.url}/${id}`, datos);
    }

    public eliminar(id: number) {
        return this.http.delete<{ message?: string }>(`${this.url}/${id}`);
    }
}
