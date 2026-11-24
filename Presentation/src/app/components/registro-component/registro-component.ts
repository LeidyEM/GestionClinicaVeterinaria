import { Component, inject, signal } from '@angular/core';
import { form, FormField, FormRoot, maxLength, minLength, required, validate } from '@angular/forms/signals';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../shared/services/auth-service';
import { UiService } from '../../shared/services/ui-service';
import { FORMATO_IDENTIFICACION, TIPOS_IDENTIFICACION, TipoIdentificacion } from '../../shared/helpers/utilidades';

interface RegistroForm {
  nombre_completo: string;
  tipo_identificacion: TipoIdentificacion;
  cedula: string;
  telefono: string;
  correo: string;
  direccion: string;
  username: string;
  password: string;
  confirmar: string;
}

// Mismas reglas que DuenoValidator de la capa de negocio
function patron(campo: any, regex: RegExp, mensaje: string, opcional = false) {
  validate(campo, (context: any) => {
    const valor = context.value();
    return (opcional && !valor) || regex.test(valor) ? null : { kind: 'pattern', message: mensaje };
  });
}

// Registro público de clientes: el rol Cliente lo asigna la capa de negocio
@Component({
  imports: [MatFormFieldModule, MatInputModule, FormRoot, FormField, RouterLink],
  selector: 'app-registro-component',
  styleUrl: './registro-component.css',
  templateUrl: './registro-component.html',
})
export class RegistroComponent {
  private readonly srvAuth = inject(AuthService);
  private readonly ui = inject(UiService);
  private readonly router = inject(Router);

  enviando = signal(false);

  readonly tipos = TIPOS_IDENTIFICACION;
  // Formato de la identificación según el tipo elegido (cédula nacional o DIMEX)
  formato() {
    return FORMATO_IDENTIFICACION[this.objRegistro().tipo_identificacion];
  }

  objRegistro = signal<RegistroForm>({
    nombre_completo: '', tipo_identificacion: 'NACIONAL', cedula: '', telefono: '', correo: '',
    direccion: '', username: '', password: '', confirmar: ''
  });

  frmRegistro = form(this.objRegistro, (s) => {
    required(s.nombre_completo, { message: 'El nombre completo es requerido' });
    minLength(s.nombre_completo, 6, { message: 'El nombre debe tener al menos 6 caracteres' });
    maxLength(s.nombre_completo, 150, { message: 'El nombre no puede tener más de 150 caracteres' });
    patron(s.nombre_completo, /^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}){1,4}$/, 'Escriba nombre y apellidos, solo letras');

    required(s.tipo_identificacion, { message: 'Elija el tipo de identificación' });
    required(s.cedula, { message: 'La identificación es requerida' });
    // El formato depende del tipo elegido
    validate(s.cedula, (context: any) => {
      const valor = context.value();
      const formato = FORMATO_IDENTIFICACION[this.objRegistro().tipo_identificacion];
      return !valor || formato.patron.test(valor) ? null : { kind: 'pattern', message: formato.mensaje };
    });

    patron(s.telefono, /^[2-9][0-9]{3}-[0-9]{4}$/, 'Formato ####-####', true);
    patron(s.correo, /^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Correo inválido', true);
    maxLength(s.direccion, 255, { message: 'Máximo 255 caracteres' });

    required(s.username, { message: 'El usuario es requerido' });
    patron(s.username, /^[a-z0-9]{8,16}$/, 'Entre 8 y 16 letras minúsculas o números, sin espacios');

    required(s.password, { message: 'La contraseña es requerida' });
    patron(s.password, /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/,
      'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)');

    validate(s.confirmar, (context: any) =>
      context.value() === this.objRegistro().password ? null : { kind: 'igual', message: 'Las contraseñas no coinciden' });
  }, {
    submission: {
      action: async () => {
        this.registrar();
      }
    }
  });

  private registrar() {
    const { confirmar, ...datos } = this.objRegistro();
    const payload: Record<string, string> = {};
    for (const [clave, valor] of Object.entries(datos)) {
      if (valor.trim() !== '') {
        payload[clave] = valor.trim();
      }
    }

    this.enviando.set(true);
    this.srvAuth.registrar(payload).subscribe({
      next: () => {
        this.enviando.set(false);
        this.ui.exito('Cuenta creada. Ya puede iniciar sesión.');
        this.router.navigate(['/login']);
      },
      error: (err) => {
        this.enviando.set(false);
        this.ui.error(err);
      }
    });
  }
}
