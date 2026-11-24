export interface HorarioAtencionModel {
    id?: number;
    dia_semana: number;
    hora_inicio: string;
    hora_fin: string;
}

export interface FeriadoModel {
    id?: number;
    fecha: string;
    nombre: string;
    tipo: 'Nacional' | 'Asueto Limón';
    clinica_cierra: boolean | number;
}

export interface UsuarioModel {
    id: number;
    username: string;
    rol_id: number;
    rol: string;
    activo: boolean | number;
}
