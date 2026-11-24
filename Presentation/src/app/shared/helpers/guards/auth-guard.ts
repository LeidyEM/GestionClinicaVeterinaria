import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../../services/auth-service';

// Exige sesión iniciada y, si la ruta lo indica, uno de los roles de data.role
export const authGuard: CanActivateFn = (route) => {
  const srvAuth = inject(AuthService);
  const router = inject(Router);

  if (!srvAuth.isLoggedIn()) {
    srvAuth.logout();
    return router.createUrlTree(['/login']);
  }

  const roles = route.data['role'] as string[] | undefined;
  if (roles && !srvAuth.tieneRol(...roles)) {
    return router.createUrlTree(['/error403']);
  }
  return true;
};
