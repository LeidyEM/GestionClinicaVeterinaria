export interface PersonalModel {
    id?: number;
    usuario_id?: number;
    nombre_completo: string;
    cedula: string;
    telefono?: string | null;
    correo: string;
    username?: string;
    password?: string;
    rol?: string;
    activo?: boolean | number;
}
