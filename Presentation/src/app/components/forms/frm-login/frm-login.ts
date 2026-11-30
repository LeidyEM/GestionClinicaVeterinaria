import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { FormField, FormRoot, form, required } from '@angular/forms/signals';
import { MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { LoginForm } from '../../../shared/models/interfaces';
import { AuthService } from '../../../shared/services/auth-service';

@Component({
  selector: 'app-frm-login',
  imports: [MatCardModule, MatIconModule, MatButtonModule,
            MatFormFieldModule, MatInputModule, FormRoot, FormField],
  templateUrl: './frm-login.html',
  styleUrl: './frm-login.css',
})
export class FrmLogin {
  private readonly srvAuth = inject(AuthService);
  private readonly router = inject(Router);
  readonly dialogRef = inject(MatDialogRef<FrmLogin>);

  public mostrarError = signal('');
  public cargando = signal(false);
  public ocultarPassword = signal(true);

  objLogin = signal<LoginForm>({
    username: '',
    password: ''
  });

  frmLogin = form(this.objLogin, (s) => {
    required(s.username, { message: 'Usuario es requerido' });
    required(s.password, { message: 'Contraseña es requerida' });
  },
  {
    submission: {
      action: async () => {
        this.loggin(this.objLogin());
      }
    }
  });

  loggin(datos: LoginForm) {
    this.cargando.set(true);
    this.srvAuth.login(datos).subscribe({
      next: (res) => {
        this.cargando.set(false);
        if (res === true) {
          this.dialogRef.close(true);
          // Si es temporal, primero la cambia
          this.router.navigate([this.srvAuth.usuario().debe_cambiar_password ? '/cambiar-password' : '/home']);
        } else if (res === 0) {
          this.mostrarError.set('No hay conexión con el servidor.');
        } else if (res === 502) {
          this.mostrarError.set('El servidor está iniciando. Espere un minuto e intente de nuevo.');
        } else if (res === 429) {
          this.mostrarError.set('Demasiados intentos fallidos. Espere unos minutos e intente de nuevo.');
        } else {
          this.mostrarError.set('Usuario o contraseña incorrecto');
        }
      },
    });
  }

  irAInicio() {
    this.dialogRef.close(false);
    this.router.navigate(['/']);
  }

  irARegistro() {
    this.dialogRef.close(false);
    this.router.navigate(['/registro']);
  }
}
