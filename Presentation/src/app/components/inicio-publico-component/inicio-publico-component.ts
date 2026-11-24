import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatIconModule } from '@angular/material/icon';
import { CLINICA } from '../../shared/models/clinica';

// Página pública de la clínica: solo se ve antes de iniciar sesión (loginGuard manda a /home si ya hay sesión)
@Component({
  imports: [RouterLink, MatIconModule],
  selector: 'app-inicio-publico-component',
  styleUrl: './inicio-publico-component.css',
  templateUrl: './inicio-publico-component.html',
})
export class InicioPublicoComponent {
  readonly clinica = CLINICA;


  readonly servicios = [
    { icono: 'stethoscope', nombre: 'Consulta general', texto: 'Revisión completa, diagnóstico y tratamiento.' },
    { icono: 'vaccines', nombre: 'Vacunación', texto: 'Esquemas para cachorros y gatitos, y refuerzos anuales.' },
    { icono: 'pest_control', nombre: 'Desparasitación', texto: 'Interna y externa, según la edad y el peso.' },
    { icono: 'dermatology', nombre: 'Dermatología', texto: 'Alergias, picazón, hongos y problemas de piel o pelaje.' },
    { icono: 'medical_services', nombre: 'Cirugía', texto: 'Castraciones y cirugías programadas con anestesia monitoreada.' },
    { icono: 'monitor_heart', nombre: 'Control y seguimiento', texto: 'Revisiones después de un tratamiento o una cirugía.' },
  ];

  readonly pasos = [
    { imagen: 'imagenes/dueno.jpg', titulo: 'Cree su cuenta', texto: 'Con su cédula y un correo. Toma un par de minutos.' },
    { imagen: 'imagenes/mascota.jpg', titulo: 'Registre a su mascota', texto: 'Nombre, especie, raza y, si quiere, una foto.' },
    { imagen: 'imagenes/cita.jpg', titulo: 'Escoja día y hora', texto: 'Solo verá las horas libres de cada veterinario.' },
  ];
}
