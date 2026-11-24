import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { finalize } from 'rxjs';
import { AuthService } from '../../services/auth-service';

// Igual que en CitasMedicas: después de cada petición revisa la sesión.
// Si el token ya venció se cierra la sesión; si está por vencer se renueva con el token de refresco.
export const refreshInterceptor: HttpInterceptorFn = (req, next) => {
  const srvAuth = inject(AuthService);
  // Las rutas de sesión no disparan otra renovación (evita ciclos)
  const esAuth = req.url.includes('/auth/');

  return next(req).pipe(
    finalize(() => {
      if (esAuth) {
        return;
      }
      if (srvAuth.sesionVencida()) {
        srvAuth.logout();
      } else {
        srvAuth.refreshSession().subscribe();
      }
    })
  );
};
