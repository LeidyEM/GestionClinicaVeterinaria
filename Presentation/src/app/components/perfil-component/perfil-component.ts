import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { form, FormField, FormRoot, required, validate } from '@angular/forms/signals';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatIconModule } from '@angular/material/icon';
import { AuthService } from '../../shared/services/auth-service';
import { DuenoService } from '../../shared/services/dueno-service';
import { UiService } from '../../shared/services/ui-service';
import { DuenoModel } from '../../shared/models/dueno-model';
import { CampoForm } from '../../shared/models/interfaces';
import { Roles } from '../../shared/models/roles';

interface CambioPassword {
  password_actual: string;
  password_nueva: string;
  confirmar: string;
}

// Datos del dueño que el propio cliente puede actualizar
const CAMPOS_MIS_DATOS: CampoForm[] = [
  { nombre: 'nombre_completo', etiqueta: 'Nombre completo', tipo: 'text', requerido: true, max: 150 },
  { nombre: 'telefono', etiqueta: 'Teléfono', tipo: 'text', patron: /^[2-9][0-9]{3}-[0-9]{4}$/, mensajePatron: 'Formato ####-####' },
  { nombre: 'correo', etiqueta: 'Correo', tipo: 'email', max: 120, patron: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, mensajePatron: 'Correo inválido' },
  { nombre: 'direccion', etiqueta: 'Dirección', tipo: 'textarea', max: 255 },
];

@Component({
  imports: [MatFormFieldModule, MatInputModule, MatIconModule, FormRoot, FormField],
  selector: 'app-perfil-component',
  styleUrl: './perfil-component.css',
  templateUrl: './perfil-component.html',
})
export class PerfilComponent implements OnInit {
  private readonly srvAuth = inject(AuthService);
  private readonly srvDueno = inject(DuenoService);
  private readonly ui = inject(UiService);

  readonly usuario = this.srvAuth.usuario;
  readonly esCliente = computed(() => this.srvAuth.rol() === Roles.Cliente);
  readonly misDatos = signal<DuenoModel | null>(null);
  readonly guardando = signal(false);

  objPassword = signal<CambioPassword>({ password_actual: '', password_nueva: '', confirmar: '' });

  frmPassword = form(this.objPassword, (s) => {
    required(s.password_actual, { message: 'Escriba su contraseña actual' });
    required(s.password_nueva, { message: 'Escriba la nueva contraseña' });
    validate(s.password_nueva, (context: any) =>
      /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/.test(context.value())
        ? null
        : { kind: 'pattern', message: 'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)' });
    validate(s.confirmar, (context: any) =>
      context.value() === this.objPassword().password_nueva ? null : { kind: 'igual', message: 'Las contraseñas no coinciden' });
  }, {
    submission: {
      action: async () => {
        this.cambiarPassword();
      }
    }
  });

  ngOnInit(): void {
    if (this.esCliente()) {
      this.cargarMisDatos();
    }
  }

  private cargarMisDatos() {
    const id = this.usuario().perfil_id;
    if (!id) {
      return;
    }
    this.srvDueno.obtener(id).subscribe({
      next: (r) => this.misDatos.set(r.data),
      error: (e) => this.ui.error(e),
    });
  }

  editarMisDatos() {
    const datos = this.misDatos();
    if (!datos?.id) {
      return;
    }
    this.ui.formulario('Mis datos', CAMPOS_MIS_DATOS, datos).subscribe((cambios) => {
      if (!cambios) {
        return;
      }
      this.srvDueno.actualizar(datos.id!, cambios).subscribe({
        next: () => {
          this.ui.exito('Datos actualizados');
          this.cargarMisDatos();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  private cambiarPassword() {
    const { password_actual, password_nueva } = this.objPassword();
    this.guardando.set(true);
    this.srvAuth.cambiarPassword({ password_actual, password_nueva }).subscribe({
      next: () => {
        this.guardando.set(false);
        this.ui.exito('Contraseña actualizada');
      },
      error: (e) => {
        this.guardando.set(false);
        this.ui.error(e);
      },
    });
  }
}
