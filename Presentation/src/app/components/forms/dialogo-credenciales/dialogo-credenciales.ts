import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Credenciales } from '../../../shared/models/interfaces';
import { CLINICA } from '../../../shared/models/clinica';

// Muestra una sola vez el usuario y la contraseña temporal que generó el sistema,
// para copiarlos o imprimirlos y entregárselos al cliente
@Component({
  imports: [MatDialogModule, MatButtonModule, MatIconModule, MatTooltipModule],
  selector: 'app-dialogo-credenciales',
  styleUrl: './dialogo-credenciales.css',
  templateUrl: './dialogo-credenciales.html',
})
export class DialogoCredenciales {
  readonly data = inject<{ titulo: string; credenciales: Credenciales }>(MAT_DIALOG_DATA);
  readonly copiado = signal(false);

  private get texto(): string {
    const c = this.data.credenciales;
    return `${CLINICA.nombre} ${CLINICA.subtitulo}\n` +
      `Su cuenta web:\n` +
      `Usuario: ${c.username}\n` +
      `Contraseña temporal: ${c.password_temporal}\n` +
      `Al entrar por primera vez el sistema le pedirá crear su propia contraseña.`;
  }

  copiar() {
    navigator.clipboard?.writeText(this.texto).then(() => this.copiado.set(true));
  }

  // Imprime solo una tarjeta con los datos, no la página completa
  imprimir() {
    const c = this.data.credenciales;
    const ventana = window.open('', '_blank', 'width=480,height=560');
    if (!ventana) {
      return;
    }
    const esc = (t: string | null) => (t ?? '').replace(/[&<>"]/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]!));
    ventana.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Cuenta web</title>
      <style>
        body { font-family: Arial, sans-serif; padding: 24px; color: #222; }
        .tarjeta { border: 2px dashed #6a1b9a; border-radius: 12px; padding: 20px; max-width: 360px; }
        h1 { font-size: 18px; color: #6a1b9a; margin: 0 0 4px; }
        p { margin: 6px 0; }
        .dato { font-size: 20px; font-family: Consolas, monospace; font-weight: bold; letter-spacing: 1px; }
        small { color: #555; }
      </style></head><body>
      <div class="tarjeta">
        <h1>${esc(CLINICA.nombre + ' ' + CLINICA.subtitulo)}</h1>
        <p>Cuenta web de <strong>${esc(c.nombre_completo)}</strong></p>
        <p>Usuario:<br><span class="dato">${esc(c.username)}</span></p>
        <p>Contraseña temporal:<br><span class="dato">${esc(c.password_temporal)}</span></p>
        <p><small>Al entrar por primera vez el sistema le pedirá crear su propia contraseña.</small></p>
      </div></body></html>`);
    ventana.document.close();
    ventana.focus();
    ventana.print();
    ventana.close();
  }
}
