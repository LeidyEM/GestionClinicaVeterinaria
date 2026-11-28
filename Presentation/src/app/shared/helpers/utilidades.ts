// Cédula de 9 dígitos o DIMEX de 11-12
export const CEDULA = /^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/;
export const MENSAJE_CEDULA = '9 dígitos sin guiones (ej. 701230456) o DIMEX de 11 a 12 dígitos';

// Tipos de identificación
export type TipoIdentificacion = 'NACIONAL' | 'DIMEX';
export const TIPOS_IDENTIFICACION: { valor: TipoIdentificacion; texto: string }[] = [
  { valor: 'NACIONAL', texto: 'Cédula nacional' },
  { valor: 'DIMEX', texto: 'DIMEX' },
];
export const FORMATO_IDENTIFICACION: Record<TipoIdentificacion, { patron: RegExp; mensaje: string; ejemplo: string; max: number }> = {
  NACIONAL: { patron: /^[1-9][0-9]{8}$/, mensaje: 'La cédula nacional tiene 9 dígitos sin guiones (ej. 701230456)', ejemplo: '701230456', max: 9 },
  DIMEX: { patron: /^[1-9][0-9]{10,11}$/, mensaje: 'El DIMEX tiene 11 o 12 dígitos sin guiones (ej. 155812345678)', ejemplo: '155812345678', max: 12 },
};

// Fecha local YYYY-MM-DD (toISOString usa UTC)
export function fechaLocal(fecha: Date = new Date()): string {
    const a = fecha.getFullYear();
    const m = String(fecha.getMonth() + 1).padStart(2, '0');
    const d = String(fecha.getDate()).padStart(2, '0');
    return `${a}-${m}-${d}`;
}

export function sumarDias(dias: number, desde: Date = new Date()): string {
    const fecha = new Date(desde);
    fecha.setDate(fecha.getDate() + dias);
    return fechaLocal(fecha);
}

// MySQL devuelve 1/0
export function esActivo(valor: unknown): boolean {
    return valor === true || Number(valor) === 1;
}
