// Venta de productos sin cita (mostrador). origen/estado quedan listos para pedidos en línea.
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
    fecha: string;                  // 'YYYY-MM-DD HH:MM:SS'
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

export interface VentaNueva {
    dueno_id?: number | null;
    metodo_pago: string;
    observaciones?: string;
    detalles: { medicamento_id: number; cantidad: number }[];
}
