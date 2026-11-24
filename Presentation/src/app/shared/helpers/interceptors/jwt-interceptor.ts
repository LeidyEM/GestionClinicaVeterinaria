import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { TokenService } from '../../services/token-service';
import { AuthService } from '../../services/auth-service';

// Agrega el token a cada petición. Si la capa de negocio responde 401 (token vencido),
// cierra la sesión y manda al login.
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
      // En las rutas de sesión un 401 es parte de la respuesta (clave incorrecta, refresco vencido)
      const esAuth = req.url.includes('/auth/login') || req.url.includes('/auth/password')
        || req.url.includes('/auth/refresh-session') || req.url.includes('/auth/loggout');
      if (error.status === 401 && !esAuth) {
        srvAuth.logout();
      }
      return throwError(() => error);
    })
  );
};
