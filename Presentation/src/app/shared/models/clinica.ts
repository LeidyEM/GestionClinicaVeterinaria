// Datos públicos de la clínica: se usan en la página de inicio, el encabezado y el pie de página.
// Teléfonos, correo y redes son de ejemplo: cámbielos por los reales.
export const CLINICA = {
  nombre: 'Ailumi',
  subtitulo: 'Clínica Veterinaria',
  logo: 'imagenes/logo.jpeg',
  telefono: '2758-4321',
  whatsapp: '8800-1100',
  correo: 'contacto@ailumivet.cr',
  direccion: 'Limón centro, 150 m oeste del Parque Vargas, frente a la Avenida 2',
  horario: [
    { dias: 'Lunes a sábado', horas: '8:00 a. m. – 12:00 m. d.' },
    { dias: '', horas: '1:00 p. m. – 5:00 p. m.' },
    { dias: 'Domingos y feriados', horas: 'Cerrado' },
  ],
  redes: [
    { nombre: 'WhatsApp', usuario: '8800-1100', icono: 'whatsapp' },
    { nombre: 'Facebook', usuario: 'Ailumi Clínica Veterinaria', icono: 'facebook' },
    { nombre: 'Instagram', usuario: '@ailumi.vet', icono: 'instagram' },
    { nombre: 'TikTok', usuario: '@ailumi.vet', icono: 'tiktok'},
  ],
  anio: 2026,
} as const;

// Secciones de la página de inicio (el encabezado las enlaza con #fragmento)
export const SECCIONES = [
  { id: 'quienes-somos', texto: 'Quiénes somos' },
  { id: 'servicios', texto: 'Servicios' },
  { id: 'ubicacion', texto: 'Ubicación' },
  { id: 'contacto', texto: 'Contacto y redes' },
] as const;
