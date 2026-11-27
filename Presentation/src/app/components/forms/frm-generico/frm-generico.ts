import { Component, inject, signal } from '@angular/core';
import { form, FormField, FormRoot, maxLength, required, validate } from '@angular/forms/signals';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { CampoForm } from '../../../shared/models/interfaces';

const TEXTO = ['text', 'email', 'password', 'textarea'];

// Formulario reutilizable (signal forms): recibe la lista de campos y arma
// los controles y validaciones. Lo usan personal, servicios, dueños, mascotas, etc.
@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule,
            MatFormFieldModule, MatInputModule, FormRoot, FormField],
  selector: 'app-frm-generico',
  styleUrl: './frm-generico.css',
  templateUrl: './frm-generico.html',
})
export class FrmGenerico {
  readonly data = inject<{ titulo: string; campos: CampoForm[]; datos?: Record<string, any> }>(MAT_DIALOG_DATA);
  readonly dialogRef = inject(MatDialogRef<FrmGenerico>);

  readonly editando = this.data.datos !== undefined;
  readonly campos = this.data.campos.filter((c) => !(this.editando && c.soloCrear));

  readonly modelo = signal<Record<string, any>>(this.valoresIniciales());

  readonly frm: any = form(this.modelo, (s: any) => {
    for (const campo of this.campos) {
      this.reglas(s, campo);
    }
  }, {
    submission: {
      action: async () => {
        this.dialogRef.close(this.salida());
      }
    }
  });

  private reglas(s: any, c: CampoForm): void {
    const ruta = s[c.nombre];

    if (c.requerido && c.tipo === 'casillas') {
      validate(ruta, (context: any) => (context.value() ?? []).length
        ? null
        : { kind: 'required', message: `Elija al menos una opción en ${c.etiqueta}` });
    } else if (c.requerido && c.tipo !== 'checkbox') {
      required(ruta, { message: `${c.etiqueta} es requerido` });
    }
    if (c.max && TEXTO.includes(c.tipo)) {
      maxLength(ruta, c.max, { message: `${c.etiqueta}: máximo ${c.max} caracteres` });
    }
    if (c.patron) {
      const patron = c.patron;
      validate(ruta, (context: any) => {
        const valor = context.value();
        return (valor === '' || valor === null || patron.test(String(valor)))
          ? null
          : { kind: 'pattern', message: c.mensajePatron ?? `${c.etiqueta} tiene un formato inválido` };
      });
    }
  }

  private valoresIniciales(): Record<string, any> {
    const valores: Record<string, any> = {};
    for (const c of this.campos) {
      const actual = this.data.datos?.[c.nombre] ?? c.porDefecto;
      switch (c.tipo) {
        case 'checkbox':
          valores[c.nombre] = actual === undefined ? false : !!Number(actual === true ? 1 : actual);
          break;
        case 'number':
          valores[c.nombre] = actual === undefined || actual === null || actual === '' ? null : Number(actual);
          break;
        case 'select':
          valores[c.nombre] = actual === undefined || actual === null ? '' : String(actual);
          break;
        case 'time':
          valores[c.nombre] = actual ? String(actual).slice(0, 5) : '';
          break;
        case 'casillas':
          // Puede venir como lista o como texto "1,2" (lo que devuelve la API)
          valores[c.nombre] = (Array.isArray(actual) ? actual : String(actual ?? '').split(','))
            .map((v: any) => String(v).trim()).filter((v: string) => v !== '');
          break;
        default:
          valores[c.nombre] = actual ?? '';
      }
    }
    return valores;
  }

  // Casillas: ¿está marcada la opción? / marca o desmarca
  marcado(nombre: string, valor: string | number): boolean {
    return (this.modelo()[nombre] ?? []).includes(String(valor));
  }

  alternar(nombre: string, valor: string | number, marcar: boolean): void {
    const v = String(valor);
    this.modelo.update((m) => {
      const lista: string[] = (m[nombre] ?? []).filter((x: string) => x !== v);
      return { ...m, [nombre]: marcar ? [...lista, v] : lista };
    });
  }

  // Convierte los valores al tipo que espera la API
  private salida(): Record<string, any> {
    const modelo = this.modelo();
    const salida: Record<string, any> = {};
    for (const c of this.campos) {
      let valor = modelo[c.nombre];
      if (c.tipo === 'casillas') {
        valor = (valor ?? []).map((v: string) => (c.numerico ? Number(v) : v));
      } else if (c.tipo === 'select' && c.numerico) {
        valor = valor === '' ? null : Number(valor);
      } else if (c.tipo === 'number') {
        valor = valor === null || valor === '' ? null : Number(valor);
      } else if (typeof valor === 'string') {
        valor = valor.trim();
      }
      if (valor === '' && !c.requerido) {
        valor = null;
      }
      // Al crear no se envían los opcionales vacíos
      if (valor === null && !this.editando) {
        continue;
      }
      salida[c.nombre] = valor;
    }
    return salida;
  }
}
