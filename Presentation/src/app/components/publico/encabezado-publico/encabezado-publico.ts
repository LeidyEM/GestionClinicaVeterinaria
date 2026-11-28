import { ViewportScroller } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { MatIconModule } from '@angular/material/icon';
import { CLINICA, SECCIONES } from '../../../shared/models/clinica';

// Encabezado público
@Component({
  imports: [RouterLink, MatIconModule],
  selector: 'app-encabezado-publico',
  styleUrl: './encabezado-publico.css',
  templateUrl: './encabezado-publico.html',
})
export class EncabezadoPublico {
  readonly clinica = CLINICA;
  readonly secciones = SECCIONES;
  readonly menuAbierto = signal(false);
  // Sección activa según el #fragmento
  readonly activa = signal('');
  private readonly router = inject(Router);

  constructor() {
    // Espacio para el encabezado fijo
    inject(ViewportScroller).setOffset([0, 84]);

    // Marca la sección al cambiar la URL
    this.router.events.pipe(takeUntilDestroyed()).subscribe((evento) => {
      if (evento instanceof NavigationEnd) {
        this.activa.set(this.router.parseUrl(evento.urlAfterRedirects).fragment ?? '');
      }
    });
  }

  cerrarMenu() {
    this.menuAbierto.set(false);
  }
}