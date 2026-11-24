export interface VeterinarioModel {
    id?: number;
    usuario_id?: number;
    nombre_completo: string;
    cedula: string;
    especialidad: string;
    telefono?: string | null;
    correo: string;
    username?: string;
    password?: string;
    activo?: boolean | number;
}

export interface HorarioModel {
    id?: number;
    veterinario_id?: number;
    dia_semana: number;          // 1 = lunes … 6 = sábado
    hora_inicio: string;
    hora_fin: string;
}

export interface AusenciaModel {
    id?: number;
    veterinario_id: number;
    fecha_desde: string;
    fecha_hasta: string;
    motivo: string;
}

export const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

// Misma lista que Business/src/Services/Especialidades.php.
// "Medicina General" es la que se asigna cuando se elige "cualquier veterinario".
export const MEDICINA_GENERAL = 'Medicina General';
export const ESPECIALIDADES = [
    MEDICINA_GENERAL, 'Cirugía', 'Dermatología', 'Cardiología',
    'Odontología', 'Oftalmología', 'Traumatología', 'Animales exóticos',
] as const;
export const ESPECIALISTAS = ESPECIALIDADES.filter((e) => e !== MEDICINA_GENERAL);
