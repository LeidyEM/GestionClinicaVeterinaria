export interface DuenoModel {
    id?: number;
    usuario_id?: number | null;
    nombre_completo: string;
    tipo_identificacion?: 'NACIONAL' | 'DIMEX';
    cedula: string;
    telefono?: string | null;
    correo?: string | null;
    direccion?: string | null;
    username?: string | null;
    password?: string;
    activo?: boolean | number | null;
}
