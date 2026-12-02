import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.ucr.clinicaveterinaria',
  appName: 'Ailumi Veterinaria',
  webDir: 'dist/clinica_veterinaria/browser',
  server: {
    // La WebView usa http://localhost para que no se bloqueen las llamadas HTTP
    androidScheme: 'http',
    // Este permite tráfico HTTP sin cifrar hacia la API (10.0.2.2 / IP de la red local)
    cleartext: true,
  },
};

export default config;
