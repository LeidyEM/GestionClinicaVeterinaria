// Inventario de medicamentos (tabla medicamentos + marcas)
export const PRESENTACIONES = ['Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral',
    'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Shampoo', 'Collar'] as const;

export interface MedicamentoModel {
    id?: number;
    nombre: string;
    marca_id?: number;
    marca: string;
    presentacion: string;
    contenido: string;              // concentración o rango de peso: "16 mg", "Perros hasta 10 kg"
    precio: number | string;        // precio por unidad
    stock: number;
    stock_minimo: number;
    activo?: boolean | number;
    venta_libre?: boolean | number; // se puede encargar en línea sin receta
    stock_bajo?: boolean | number;  // stock <= stock_minimo
}

export interface MarcaModel {
    id: number;
    nombre: string;
}

// Línea de la receta que el veterinario envía al atender
export interface LineaReceta {
    medicamento_id: number;
    cantidad: number;
    dosis: string;
    entregado: boolean;            // true: se entrega y cobra en la clínica; false: se compra afuera
}

// Medicamento recetado en una cita (GET /citas/{id})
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
