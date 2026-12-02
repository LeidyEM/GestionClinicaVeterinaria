import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { finalize } from 'rxjs';
import { AuthService } from '../../services/auth-service';

// Renueva o cierra la sesión después de cada petición
export const refreshInterceptor: HttpInterceptorFn = (req, next) => {
  const srvAuth = inject(AuthService);
  // Evita los ciclos en /auth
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
