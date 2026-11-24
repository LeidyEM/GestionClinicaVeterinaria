import { Component, computed, inject, OnDestroy, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';

// Tamaño del recuadro de vista previa (px) y de la foto que se guarda
const VISOR = 280;
const SALIDA = 600;

// Antes de subir la foto, el usuario la acomoda: arrastrar para mover, zoom y girar.
// Se recorta en un cuadrado con <canvas> y se devuelve como Blob JPEG (más liviano que la original).
@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatIconModule, MatTooltipModule],
  selector: 'app-frm-foto-mascota',
  styleUrl: './frm-foto-mascota.css',
  templateUrl: './frm-foto-mascota.html',
})
export class FrmFotoMascota implements OnInit, OnDestroy {
  readonly data = inject<{ archivo: File; nombre: string }>(MAT_DIALOG_DATA);
  private readonly dialogRef = inject(MatDialogRef<FrmFotoMascota>);

  readonly visor = VISOR;
  readonly src = signal('');
  readonly ancho = signal(0);     // tamaño natural de la imagen
  readonly alto = signal(0);
  readonly zoom = signal(1);      // 1 = la imagen cubre justo el recuadro
  readonly x = signal(0);         // desplazamiento del centro, en px del visor
  readonly y = signal(0);
  readonly error = signal('');

  private urlTemporal = '';
  private imagen: HTMLImageElement | null = null;
  private arrastre: { px: number; py: number; x: number; y: number } | null = null;

  // Escala para que la imagen cubra el recuadro sin dejar espacios vacíos
  private readonly escalaBase = computed(() =>
    this.ancho() && this.alto() ? Math.max(VISOR / this.ancho(), VISOR / this.alto()) : 1);
  readonly anchoVisible = computed(() => this.ancho() * this.escalaBase() * this.zoom());
  readonly altoVisible = computed(() => this.alto() * this.escalaBase() * this.zoom());
  readonly izquierda = computed(() => (VISOR - this.anchoVisible()) / 2 + this.x());
  readonly arriba = computed(() => (VISOR - this.altoVisible()) / 2 + this.y());

  ngOnInit(): void {
    this.urlTemporal = URL.createObjectURL(this.data.archivo);
    this.cargar(this.urlTemporal);
  }

  ngOnDestroy(): void {
    if (this.urlTemporal) {
      URL.revokeObjectURL(this.urlTemporal);
    }
  }

  private cargar(src: string) {
    const img = new Image();
    img.onload = () => {
      this.imagen = img;
      this.ancho.set(img.naturalWidth);
      this.alto.set(img.naturalHeight);
      this.src.set(src);
      this.centrar();
    };
    img.onerror = () => this.error.set('No se pudo leer la imagen. Pruebe con otra foto (jpg o png).');
    img.src = src;
  }

  // ---------- Mover (mouse o dedo)
  iniciarArrastre(e: PointerEvent) {
    (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
    this.arrastre = { px: e.clientX, py: e.clientY, x: this.x(), y: this.y() };
  }

  arrastrar(e: PointerEvent) {
    if (!this.arrastre) {
      return;
    }
    this.mover(this.arrastre.x + e.clientX - this.arrastre.px, this.arrastre.y + e.clientY - this.arrastre.py);
  }

  terminarArrastre() {
    this.arrastre = null;
  }

  // Con las flechas del teclado también se puede mover
  teclado(e: KeyboardEvent) {
    const paso = e.shiftKey ? 20 : 5;
    const movs: Record<string, [number, number]> = {
      ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso],
    };
    const m = movs[e.key];
    if (m) {
      e.preventDefault();
      this.mover(this.x() + m[0], this.y() + m[1]);
    }
  }

  // No deja que quede espacio vacío dentro del recuadro
  private mover(x: number, y: number) {
    const maxX = Math.max(0, (this.anchoVisible() - VISOR) / 2);
    const maxY = Math.max(0, (this.altoVisible() - VISOR) / 2);
    this.x.set(Math.min(maxX, Math.max(-maxX, x)));
    this.y.set(Math.min(maxY, Math.max(-maxY, y)));
  }

  // ---------- Zoom
  cambiarZoom(valor: number) {
    this.zoom.set(Math.min(3, Math.max(1, valor)));
    this.mover(this.x(), this.y());
  }

  rueda(e: WheelEvent) {
    e.preventDefault();
    this.cambiarZoom(this.zoom() + (e.deltaY < 0 ? 0.1 : -0.1));
  }

  centrar() {
    this.zoom.set(1);
    this.x.set(0);
    this.y.set(0);
  }

  // Gira 90° dibujando la imagen girada en un canvas
  girar() {
    const img = this.imagen;
    if (!img) {
      return;
    }
    const canvas = document.createElement('canvas');
    canvas.width = img.naturalHeight;
    canvas.height = img.naturalWidth;
    const ctx = canvas.getContext('2d')!;
    ctx.translate(canvas.width / 2, canvas.height / 2);
    ctx.rotate(Math.PI / 2);
    ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
    this.cargar(canvas.toDataURL('image/jpeg', 0.92));
  }

  // ---------- Guardar: recorta lo que se ve en el recuadro
  guardar() {
    const img = this.imagen;
    if (!img) {
      return;
    }
    const k = SALIDA / VISOR;
    const canvas = document.createElement('canvas');
    canvas.width = SALIDA;
    canvas.height = SALIDA;
    const ctx = canvas.getContext('2d')!;
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, SALIDA, SALIDA);
    ctx.drawImage(img, this.izquierda() * k, this.arriba() * k, this.anchoVisible() * k, this.altoVisible() * k);
    canvas.toBlob((blob) => {
      if (blob) {
        this.dialogRef.close(blob);
      } else {
        this.error.set('No se pudo preparar la foto.');
      }
    }, 'image/jpeg', 0.9);
  }
}
