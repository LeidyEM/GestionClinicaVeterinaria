// Venta de productos sin cita: en mostrador (entregada al instante) o pedido en línea
// (Pendiente hasta que el cliente lo retira y paga en la clínica).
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
    fecha: string;                  // 'YYYY-MM-DD HH:MM:SS' (venta o pedido)
    fecha_entrega: string | null;   // cuándo se pagó y entregó
    fecha_limite: string | null;    // pedidos en línea: hasta cuándo se puede retirar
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

// Días hábiles que tiene el cliente para retirar un pedido en línea (igual que la capa de datos).
// No cuentan domingos ni feriados en que la clínica cierra; vence a la hora de cierre.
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
