import { Pipe, PipeTransform } from '@angular/core';

// Para los formatos de la fecha
// 'YYYY-MM-DD HH:MM:SS' → '05/11/2026 09:30'   ·   'YYYY-MM-DD' → '05/11/2026'
@Pipe({ name: 'fecha' })
export class FechaPipe implements PipeTransform {
  transform(valor: string | null | undefined, soloHora = false): string {
    if (!valor) {
      return '';
    }
    const [fecha, hora] = valor.split(' ');
    if (soloHora) {
      return (hora ?? '').slice(0, 5);
    }
    const [a, m, d] = fecha.split('-');
    const texto = `${d}/${m}/${a}`;
    return hora ? `${texto} ${hora.slice(0, 5)}` : texto;
  }
}
