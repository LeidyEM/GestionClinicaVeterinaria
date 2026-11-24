import { Pipe, PipeTransform } from '@angular/core';

// 15000 → '₡15 000'
@Pipe({ name: 'colones' })
export class ColonesPipe implements PipeTransform {
  transform(valor: number | string | null | undefined): string {
    const numero = Number(valor ?? 0);
    return '₡' + numero.toLocaleString('es-CR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  }
}
