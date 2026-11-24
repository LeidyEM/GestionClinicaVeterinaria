import { Component, inject, OnDestroy, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { FrmLogin } from '../forms/frm-login/frm-login';
import { AuthService } from '../../shared/services/auth-service';

// Igual que en el proyecto de clase: la página abre el formulario de login en un diálogo.
//
// Arreglo: al iniciar sesión, app.html cambia de la vista pública a la privada y Angular
// destruye este componente y lo vuelve a crear en el otro <router-outlet> (la URL sigue en /login
// unos milisegundos). Antes, esa segunda copia abría otro diálogo que quedaba encima del inicio.
// Ahora no se abre el diálogo si ya hay sesión, y el diálogo se cierra cuando el componente se destruye.
@Component({
  imports: [],
  selector: 'app-login-component',
  styleUrl: './login-component.css',
  templateUrl: './login-component.html',
})
export class LoginComponent implements OnInit, OnDestroy {
  private readonly dialogo = inject(MatDialog);
  private readonly srvAuth = inject(AuthService);
  private readonly router = inject(Router);
  private dialogRef?: MatDialogRef<FrmLogin>;

  ngOnInit(): void {
    if (this.srvAuth.isLoggedIn()) {
      this.router.navigate(['/home']);
      return;
    }
    this.dialogRef = this.dialogo.open(FrmLogin, {
      width: '100%',
      maxWidth: '400px',
      disableClose: true
    });
  }

  ngOnDestroy(): void {
    this.dialogRef?.close();
  }
}
