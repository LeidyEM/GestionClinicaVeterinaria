// Medicamentos
export const PRESENTACIONES = ['Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral',
    'Solución oral', 'Solución', 'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Pomada', 'Gel', 'Pasta', 'Polvo',
    'Spray', 'Shampoo', 'Collar', 'Implante'] as const;

// Imagen dentro de public/imagenes
export function urlImagen(m: { imagen?: string | null }): string | null {
    return m.imagen ? `imagenes/${m.imagen}` : null;
}

// Texto del rango de peso
export function textoPeso(m: { peso_min_kg?: number | string | null; peso_max_kg?: number | string | null }): string {
    const min = m.peso_min_kg === null || m.peso_min_kg === undefined ? null : Number(m.peso_min_kg);
    const max = m.peso_max_kg === null || m.peso_max_kg === undefined ? null : Number(m.peso_max_kg);
    const kg = (n: number) => n.toLocaleString('es-CR', { maximumFractionDigits: 2 });
    if (min !== null && max !== null) {
        return `${kg(min)} a ${kg(max)} kg`;
    }
    if (max !== null) {
        return `hasta ${kg(max)} kg`;
    }
    if (min !== null) {
        return `desde ${kg(min)} kg`;
    }
    return '';
}

// ¿Sirve para esa especie y peso?
export function sirvePara(m: MedicamentoModel, especie: string | null, peso: number | null): boolean {
    if (especie && !(m.especies ?? '').split(', ').includes(especie)) {
        return false;
    }
    if (peso !== null && peso > 0) {
        const min = m.peso_min_kg === null || m.peso_min_kg === undefined ? null : Number(m.peso_min_kg);
        const max = m.peso_max_kg === null || m.peso_max_kg === undefined ? null : Number(m.peso_max_kg);
        if ((min !== null && peso < min) || (max !== null && peso > max)) {
            return false;
        }
    }
    return true;
}

export interface MedicamentoModel {
    id?: number;
    nombre: string;
    marca_id?: number;
    marca: string;
    categoria_id?: number;
    categoria?: string;
    presentacion: string;
    contenido: string;              // concentración o rango de peso: "16 mg", "Perros hasta 10 kg"
    descripcion?: string | null;    // para qué sirve, en palabras sencillas
    imagen?: string | null;         // ruta dentro de imagenes/ (ver urlImagen)
    peso_min_kg?: number | string | null;
    peso_max_kg?: number | string | null;
    especies?: string | null;       // "Perro, Gato"
    especie_ids?: string | null;    // "1,2"
    precio: number | string;        // precio por unidad
    stock: number;
    stock_minimo: number;
    activo?: boolean | number;
    venta_libre?: boolean | number; // se puede encargar en línea sin receta
    stock_bajo?: boolean | number;  // stock <= stock_minimo
}

export interface CategoriaMedicamentoModel {
    id: number;
    nombre: string;
}

export interface MarcaModel {
    id: number;
    nombre: string;
}

// Línea de receta
export interface LineaReceta {
    medicamento_id: number;
    cantidad: number;
    dosis: string;
    entregado: boolean;            // true: se entrega y cobra en la clínica; false: se compra afuera
}

// Medicamento recetado
export interface CitaMedicamento {
    medicamento_id: number;
    medicamento: string;
    marca: string;
    presentacion: string;
    contenido: string;
    cantidad: number;
    dosis: string;
    entregado: boolean | number;
    precio_unitario: number | string | null;
}
