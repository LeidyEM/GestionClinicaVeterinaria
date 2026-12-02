import { Component, inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';

// Foto en grande tanto de las mascotas como los productos
@Component({
  imports: [MatDialogModule, MatIconModule, MatTooltipModule],
  selector: 'app-ver-foto-mascota',
  styleUrl: './ver-foto-mascota.css',
  templateUrl: './ver-foto-mascota.html',
})
export class VerFotoMascota {
  readonly data = inject<{ url: string; nombre: string; detalle: string; alt?: string }>(MAT_DIALOG_DATA);
}
