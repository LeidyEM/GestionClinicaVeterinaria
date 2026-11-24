// Build de producción (ng build, contenedor de presentación).
// La SPA llama a /api y /uploads en su MISMO dominio y nginx (nginx/default.conf.template)
// los reenvía a la capa de negocio. Igual que en CitasMedicas.
export const environment = {
    servidor: '/api',     // capa de negocio (por el proxy de nginx)
    archivos: '/',        // fotos de mascotas: /uploads/mascotas/... (también por la capa de negocio)
};
