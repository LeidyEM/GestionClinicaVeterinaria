import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { CLINICA, SECCIONES } from '../../../shared/models/clinica';

@Component({
  imports: [RouterLink],
  selector: 'app-pie-publico',
  styleUrl: './pie-publico.css',
  templateUrl: './pie-publico.html',
})
export class PiePublico {
  readonly clinica = CLINICA;
  readonly secciones = SECCIONES;
}
