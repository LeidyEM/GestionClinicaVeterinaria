import { Component, inject, OnDestroy, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { FrmLogin } from '../forms/frm-login/frm-login';
import { AuthService } from '../../shared/services/auth-service';

// Abre el login en un diálogo (solo si no hay sesión)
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
