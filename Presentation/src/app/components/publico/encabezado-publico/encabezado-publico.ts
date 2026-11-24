import { ViewportScroller } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { MatIconModule } from '@angular/material/icon';
import { CLINICA, SECCIONES } from '../../../shared/models/clinica';

// Encabezado de las páginas públicas (antes de iniciar sesión):
// logo y nombre arriba, enlaces a las secciones del inicio e "Iniciar sesión" en la misma línea.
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
  // Sección marcada en el menú (la que está en la URL: /#servicios → 'servicios')
  readonly activa = signal('');
  private readonly router = inject(Router);

  constructor() {
    // Al saltar a una sección, deja espacio para el encabezado fijo
    inject(ViewportScroller).setOffset([0, 84]);

    // Cada vez que cambia la URL, se marca la opción que corresponde al #fragmento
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