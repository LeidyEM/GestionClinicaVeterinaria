export interface MascotaModel {
    id?: number;
    dueno_id: number;
    dueno?: string;
    raza_id: number;
    raza?: string;
    especie_id?: number;
    especie?: string;
    nombre: string;
    sexo: 'Macho' | 'Hembra';
    fecha_nacimiento?: string | null;
    color?: string | null;
    peso_kg?: number | string | null;
    foto?: string | null;
}

export interface EspecieModel {
    id?: number;
    nombre: string;
}

export interface RazaModel {
    id?: number;
    especie_id: number;
    especie?: string;
    nombre: string;
}
