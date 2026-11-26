import { Component, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { form, FormField, FormRoot, required, validate } from '@angular/forms/signals';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatIconModule } from '@angular/material/icon';
import { MatButtonModule } from '@angular/material/button';
import { AuthService } from '../../shared/services/auth-service';
import { UiService } from '../../shared/services/ui-service';

interface CambioTemporal {
  password_actual: string;
  password_nueva: string;
  confirmar: string;
}

// Primera vez que entra con la contraseña temporal que le dio la clínica: debe poner la suya.
// Hasta que la cambie no tiene menú y el authGuard lo regresa aquí (la capa de negocio también lo bloquea).
@Component({
  imports: [MatFormFieldModule, MatInputModule, MatIconModule, MatButtonModule, FormRoot, FormField],
  selector: 'app-cambiar-password-component',
  styleUrl: './cambiar-password-component.css',
  templateUrl: './cambiar-password-component.html',
})
export class CambiarPasswordComponent {
  private readonly srvAuth = inject(AuthService);
  private readonly ui = inject(UiService);
  private readonly router = inject(Router);

  readonly usuario = this.srvAuth.usuario;
  readonly guardando = signal(false);
  readonly ocultar = signal(true);

  objPassword = signal<CambioTemporal>({ password_actual: '', password_nueva: '', confirmar: '' });

  frmPassword = form(this.objPassword, (s) => {
    required(s.password_actual, { message: 'Escriba la contraseña temporal que le dieron' });
    required(s.password_nueva, { message: 'Escriba su nueva contraseña' });
    validate(s.password_nueva, (context: any) =>
      /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/.test(context.value())
        ? null
        : { kind: 'pattern', message: 'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)' });
    validate(s.password_nueva, (context: any) =>
      context.value() && context.value() === this.objPassword().password_actual
        ? { kind: 'distinta', message: 'Debe ser diferente de la contraseña temporal' }
        : null);
    validate(s.confirmar, (context: any) =>
      context.value() === this.objPassword().password_nueva ? null : { kind: 'igual', message: 'Las contraseñas no coinciden' });
  }, {
    submission: {
      action: async () => {
        this.guardar();
      }
    }
  });

  private guardar() {
    const { password_actual, password_nueva } = this.objPassword();
    this.guardando.set(true);
    this.srvAuth.cambiarPassword({ password_actual, password_nueva }).subscribe({
      next: () => {
        this.guardando.set(false);
        this.ui.exito('¡Listo! Ya puede usar su cuenta');
        this.router.navigate(['/home']);
      },
      error: (e) => {
        this.guardando.set(false);
        this.ui.error(e);
      },
    });
  }

  salir() {
    this.srvAuth.logout();
  }
}
