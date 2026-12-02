import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../../services/auth-service';

// Exige sesión y, si este aplica, el rol
export const authGuard: CanActivateFn = (route) => {
  const srvAuth = inject(AuthService);
  const router = inject(Router);

  if (!srvAuth.isLoggedIn()) {
    srvAuth.logout();
    return router.createUrlTree(['/login']);
  }

  // Con contraseña temporal solo la pantalla de cambio
  const enCambio = route.routeConfig?.path === 'cambiar-password';
  if (srvAuth.usuario().debe_cambiar_password && !enCambio) {
    return router.createUrlTree(['/cambiar-password']);
  }
  if (!srvAuth.usuario().debe_cambiar_password && enCambio) {
    return router.createUrlTree(['/home']);
  }

  const roles = route.data['role'] as string[] | undefined;
  if (roles && !srvAuth.tieneRol(...roles)) {
    return router.createUrlTree(['/error403']);
  }
  return true;
};
