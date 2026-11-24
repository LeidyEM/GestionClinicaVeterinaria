import { CitaMedicamento } from './medicamento-model';

export type EstadoCita = 'Programada' | 'Atendida' | 'Cancelada' | 'No asistió';

export interface CitaServicio {
    servicio_id: number;
    servicio: string;
    precio_cobrado: number | string;
}

export interface CitaModel {
    id: number;
    fecha_hora: string;          // 'YYYY-MM-DD HH:MM:SS'
    estado: EstadoCita;
    motivo?: string | null;
    observaciones?: string | null;
    mascota_id: number;
    mascota: string;
    dueno_id: number;
    dueno: string;
    veterinario_id: number;
    veterinario: string;
    especialidad?: string | null;            // especialidad del veterinario de la cita
    especialidad_remitida?: string | null;   // el médico remitió la mascota a esta especialidad
    cita_origen_id?: number | null;          // cita de la que viene la remisión
    total?: number | string;
    servicios?: CitaServicio[];
    medicamentos?: CitaMedicamento[];   // receta del veterinario
}

// Datos para agendar con el especialista a partir de una remisión
export interface Remision {
    cita_origen_id: number;
    especialidad: string;
    mascota_id: number;
    mascota: string;
}

export interface CitaNueva {
    mascota_id: number;
    veterinario_id?: number;
    fecha_hora: string;
    motivo?: string;
    cita_origen_id?: number;
}

// Respuesta de GET /citas/disponibilidad
export interface Disponibilidad {
    fecha: string;
    abierto: boolean;
    motivo: string | null;
    horas: string[];
    veterinarios: { veterinario_id: number; veterinario: string; especialidad: string | null; horas: string[] }[];
    citas_mascota?: string[];   // horas en que la mascota ya tiene cita ese día
}
