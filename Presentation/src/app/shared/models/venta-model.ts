// Venta de mostrador o pedido en línea
export const METODOS_PAGO = ['Efectivo', 'Tarjeta', 'SINPE Móvil'] as const;
export type EstadoVenta = 'Pendiente' | 'Entregada' | 'Cancelada';

export interface VentaDetalle {
    medicamento_id: number;
    medicamento: string;
    marca: string;
    presentacion: string;
    contenido: string;
    cantidad: number;
    precio_unitario: number | string;
    subtotal: number | string;
}

export interface VentaModel {
    id: number;
    fecha: string;                  // formato 'YYYY-MM-DD HH:MM:SS' (venta o pedido)
    fecha_entrega: string | null;   // cuándo se pagó y cuando se entregó
    fecha_limite: string | null;    // pedidos en línea, indica hasta cuándo se puede retirar
    dueno_id: number | null;
    cliente: string | null;         // null = cliente no registrado
    usuario_id: number;
    vendedor: string;
    origen: 'Mostrador' | 'En línea';
    estado: EstadoVenta;
    metodo_pago: string | null;
    observaciones: string | null;
    total: number | string;
    unidades: number | string;
    detalles?: VentaDetalle[];
}

// Días hábiles para retirar (igual que la API)
export const DIAS_PARA_RETIRAR = 3;

export interface PedidoNuevo {
    observaciones?: string;
    detalles: { medicamento_id: number; cantidad: number }[];
}

export interface VentaNueva {
    dueno_id?: number | null;
    metodo_pago: string;
    observaciones?: string;
    detalles: { medicamento_id: number; cantidad: number }[];
}
