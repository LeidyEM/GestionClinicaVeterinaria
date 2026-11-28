// Producción: nginx reenvía /api y /uploads
export const environment = {
    servidor: '/api',     // capa de negocio (por el proxy de nginx)
    archivos: '/',        // fotos de mascotas: /uploads/mascotas/... (también por la capa de negocio)
};
