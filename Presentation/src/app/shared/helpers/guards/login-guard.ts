import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../../services/auth-service';

// Si ya hay sesión, el login y el registro mandan al inicio
export const loginGuard: CanActivateFn = () => {
  const srvAuth = inject(AuthService);
  return srvAuth.isLoggedIn() ? inject(Router).createUrlTree(['/home']) : true;
};
