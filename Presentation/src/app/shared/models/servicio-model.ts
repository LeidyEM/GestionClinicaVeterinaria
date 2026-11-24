export interface ServicioModel {
    id?: number;
    nombre: string;
    descripcion?: string | null;
    precio: number | string;
    activo?: boolean | number;
}
