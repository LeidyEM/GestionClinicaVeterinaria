import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { VentaModel } from '../../../shared/models/venta-model';
import { VentaService } from '../../../shared/services/venta-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';
import { CLINICA } from '../../../shared/models/clinica';

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule, ColonesPipe, FechaPipe],
  selector: 'app-detalle-venta',
  styleUrl: './detalle-venta.css',
  templateUrl: './detalle-venta.html',
})
export class DetalleVenta implements OnInit {
  readonly data = inject<{ id: number }>(MAT_DIALOG_DATA);
  private readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);

  readonly venta = signal<VentaModel | null>(null);

  ngOnInit(): void {
    this.srv.obtener(this.data.id).subscribe({
      next: (r) => this.venta.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  // Comprobante para imprimir o guardar en PDF
  imprimir() {
    const v = this.venta();
    if (!v) {
      return;
    }
    const ventana = window.open('', '_blank', 'width=720,height=900');
    if (!ventana) {
      this.ui.exito('Permita las ventanas emergentes para imprimir el comprobante');
      return;
    }
    const colones = new ColonesPipe();
    const fecha = new FechaPipe();
    const esc = (t: unknown) => String(t ?? '').replace(/[&<>"]/g,
      (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]!));

    const titulo = v.estado === 'Pendiente' ? 'Pedido por retirar (pendiente de pago)' : 'Comprobante de venta';
    const numero = String(v.id).padStart(6, '0');
    const filas = (v.detalles ?? []).map((d) => `
        <tr>
          <td>${esc(d.medicamento)} ${esc(d.contenido)}<br><small>${esc(d.marca)} · ${esc(d.presentacion)}</small></td>
          <td class="num">${esc(d.cantidad)}</td>
          <td class="num">${esc(colones.transform(d.precio_unitario))}</td>
          <td class="num">${esc(colones.transform(d.subtotal))}</td>
        </tr>`).join('');
    const sello = v.estado === 'Cancelada' ? '<div class="sello">ANULADA</div>' : '';

    ventana.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">
      <title>${titulo} N.º ${numero}</title>
      <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 0; padding: 28px; font-size: 13px; }
        .hoja { position: relative; max-width: 640px; margin: 0 auto; }
        header { display: flex; align-items: center; gap: 16px; padding-bottom: 14px; border-bottom: 3px solid #6a1b9a; }
        header img { width: 72px; height: 72px; border-radius: 50%; object-fit: contain; border: 2px solid #9c6ade; }
        header h1 { margin: 0; font-size: 22px; color: #4a148c; }
        header p { margin: 2px 0; color: #555; font-size: 12px; }
        .doc { margin-left: auto; text-align: right; }
        .doc strong { display: block; font-size: 15px; color: #4a148c; }
        .doc span { font-size: 18px; font-weight: bold; }
        .datos { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin: 18px 0; }
        .datos b { color: #4a148c; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background: #f3e8fa; color: #4a148c; text-align: left; padding: 8px; font-size: 12px; }
        td { padding: 8px; border-bottom: 1px solid #eee; vertical-align: top; }
        td small { color: #777; }
        .num { text-align: right; white-space: nowrap; }
        .total td { border: none; font-size: 16px; font-weight: bold; color: #4a148c; padding-top: 12px; }
        footer { margin-top: 28px; padding-top: 12px; border-top: 1px dashed #bbb; text-align: center; color: #666; font-size: 11px; }
        footer strong { display: block; color: #4a148c; font-size: 13px; margin-bottom: 4px; }
        .sello { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-20deg);
                 font-size: 72px; font-weight: bold; color: rgba(198, 40, 40, 0.18); border: 6px solid rgba(198, 40, 40, 0.18);
                 padding: 4px 24px; border-radius: 12px; pointer-events: none; }
        @page { margin: 12mm; }
      </style></head>
      <body>
      <div class="hoja">
        ${sello}
        <header>
          <img src="${location.origin}/${CLINICA.logo}" alt="">
          <div>
            <h1>${esc(CLINICA.nombre)} ${esc(CLINICA.subtitulo)}</h1>
            <p>${esc(CLINICA.direccion)}</p>
            <p>Tel. ${esc(CLINICA.telefono)} · WhatsApp ${esc(CLINICA.whatsapp)} · ${esc(CLINICA.correo)}</p>
          </div>
          <div class="doc"><strong>${titulo}</strong><span>N.º ${numero}</span></div>
        </header>
        <div class="datos">
          <div><b>Fecha:</b> ${esc(fecha.transform(v.fecha_entrega ?? v.fecha))}</div>
          <div><b>Origen:</b> ${v.origen === 'En línea' ? 'Pedido en línea' : 'Mostrador'}</div>
          <div><b>Cliente:</b> ${esc(v.cliente || 'Cliente no registrado')}</div>
          <div><b>Método de pago:</b> ${esc(v.metodo_pago || 'Pendiente')}</div>
          <div><b>Atendió:</b> ${esc(v.vendedor)}</div>
          <div><b>Estado:</b> ${esc(v.estado === 'Pendiente' ? 'Por retirar' : v.estado)}</div>
          ${v.observaciones ? `<div style="grid-column: 1 / -1"><b>Nota:</b> ${esc(v.observaciones)}</div>` : ''}
        </div>
        <table>
          <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">Precio unit.</th><th class="num">Subtotal</th></tr></thead>
          <tbody>${filas}</tbody>
          <tfoot><tr class="total"><td colspan="3">Total</td><td class="num">${esc(colones.transform(v.total))}</td></tr></tfoot>
        </table>
        <footer>
          <strong>¡Gracias por su compra!</strong>
          Comprobante interno de la clínica; no sustituye la factura electrónica de Hacienda.
        </footer>
      </div>
      </body></html>`);
    ventana.document.close();

    
    //no deja ejecutar codigo escrito dentro del HTML
    const imprimirHoja = () => {
      ventana.focus();
      ventana.print();
    };
    ventana.onafterprint = () => ventana.close();
    const logo = ventana.document.querySelector('img');
    if (logo && !logo.complete) {
      logo.onload = imprimirHoja;
      logo.onerror = imprimirHoja;
    } else {
      imprimirHoja();
    }
  }
}
