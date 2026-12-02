import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { TokenService } from '../../services/token-service';
import { AuthService } from '../../services/auth-service';

// Agrega el token y con 401 cierra la sesión
export const jwtInterceptor: HttpInterceptorFn = (req, next) => {
  const token = inject(TokenService).token;
  const srvAuth = inject(AuthService);

  if (token) {
    req = req.clone({
      setHeaders: {
        Authorization: `Bearer ${token}`
      }
    });
  }

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      // En /auth un 401 es una respuesta normal
      const esAuth = req.url.includes('/auth/login') || req.url.includes('/auth/password')
        || req.url.includes('/auth/refresh-session') || req.url.includes('/auth/loggout');
      if (error.status === 401 && !esAuth) {
        srvAuth.logout();
      }
      return throwError(() => error);
    })
  );
};
