// Cédula física de 9 dígitos sin guiones o DIMEX de 11 a 12 dígitos (mismo formato que la capa de negocio)
export const CEDULA = /^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/;
export const MENSAJE_CEDULA = '9 dígitos sin guiones (ej. 701230456) o DIMEX de 11 a 12 dígitos';

// Fecha local en formato 'YYYY-MM-DD' (toISOString usa UTC y en la noche de Costa Rica da el día siguiente)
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

// MySQL devuelve los booleanos como 1/0
export function esActivo(valor: unknown): boolean {
    return valor === true || Number(valor) === 1;
}
