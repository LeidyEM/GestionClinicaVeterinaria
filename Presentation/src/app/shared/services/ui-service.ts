import { inject, Injectable } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { MatSnackBar } from '@angular/material/snack-bar';
import { map, Observable } from 'rxjs';
import { DialogoGeneral } from '../../components/forms/dialogo-general/dialogo-general';
import { FrmGenerico } from '../../components/forms/frm-generico/frm-generico';
import { DialogoCredenciales } from '../../components/forms/dialogo-credenciales/dialogo-credenciales';
import { CampoForm, Credenciales } from '../models/interfaces';

// Mensajes, confirmaciones y el formulario genérico, para no repetirlos en cada componente
@Injectable({ providedIn: 'root' })
export class UiService {
  private readonly dialog = inject(MatDialog);
  private readonly snack = inject(MatSnackBar);

  public exito(mensaje: string): void {
    this.snack.open(mensaje, 'Cerrar', { duration: 3500, panelClass: 'snack-exito' });
  }

  // Muestra el mensaje que devuelve la API: {error: '...'} o {errors: {campo: '...'}}
  public error(err: HttpErrorResponse | unknown): void {
    this.dialog.open(DialogoGeneral, {
      width: '90vw',
      maxWidth: '28rem',
      data: { icono: 'error', titulo: 'No se pudo completar', texto: this.mensaje(err), textoAceptado: 'Cerrar' },
    });
  }

  public mensaje(err: HttpErrorResponse | unknown): string {
    if (!(err instanceof HttpErrorResponse)) {
      return 'Ocurrió un error inesperado.';
    }
    if (err.status === 0) {
      return 'No hay conexión con el servidor. Verifique que los contenedores estén levantados.';
    }
    const cuerpo = err.error;
    if (cuerpo?.errors && typeof cuerpo.errors === 'object') {
      return Object.values(cuerpo.errors).join('\n');
    }
    if (cuerpo?.error) {
      return cuerpo.error;
    }
    if (err.status === 403) {
      return 'Su rol no tiene permiso para realizar esta acción.';
    }
    return `Error ${err.status}.`;
  }

  // Aviso que se debe aceptar: solo tiene el botón Aceptar y no se cierra haciendo clic afuera
  public aviso(titulo: string, texto: string, icono = 'info', textoAceptado = 'Aceptar'): Observable<boolean> {
    return this.dialog.open(DialogoGeneral, {
      width: '90vw',
      maxWidth: '28rem',
      disableClose: true,
      data: { icono, titulo, texto, textoAceptado },
    }).afterClosed().pipe(map((r) => r === true));
  }

  public confirmar(texto: string, textoAceptado = 'Sí, continuar'): Observable<boolean> {
    return this.dialog.open(DialogoGeneral, {
      width: '90vw',
      maxWidth: '26rem',
      data: { icono: 'help', titulo: 'Confirmar', texto, textoAceptado, textoCancelar: 'Cancelar' },
    }).afterClosed().pipe(map((r) => r === true));
  }

  // Usuario y contraseña temporal recién generados, para entregárselos al cliente.
  // No se cierra al hacer clic afuera, para que no se pierdan sin querer.
  public credenciales(titulo: string, credenciales: Credenciales): Observable<unknown> {
    return this.dialog.open(DialogoCredenciales, {
      width: '95vw',
      maxWidth: '30rem',
      disableClose: true,
      data: { titulo, credenciales },
    }).afterClosed();
  }

  // Abre el formulario genérico; emite los datos capturados o undefined si se canceló
  public formulario(titulo: string, campos: CampoForm[], datos?: Record<string, any>): Observable<Record<string, any> | undefined> {
    return this.dialog.open(FrmGenerico, {
      width: '95vw',
      maxWidth: '36rem',
      disableClose: true,
      data: { titulo, campos, datos },
    }).afterClosed().pipe(map((r) => (r ? r : undefined)));
  }
}
