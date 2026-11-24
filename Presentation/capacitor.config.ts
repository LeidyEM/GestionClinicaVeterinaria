import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.ucr.clinicaveterinaria',
  appName: 'Ailumi Veterinaria',
  webDir: 'dist/clinica_veterinaria/browser',
  server: {
    // Igual que CitasMedicas: la WebView sirve la app desde http://localhost (no https)
    // para que las llamadas a la capa de negocio por HTTP no se bloqueen como "mixed content".
    androidScheme: 'http',
    // Permite tráfico HTTP sin cifrar hacia la API (10.0.2.2 / IP de la red local)
    cleartext: true,
  },
};

export default config;
