import { Injectable } from '@angular/core';
import { JwtHelperService } from '@auth0/angular-jwt';
import { IToken } from '../models/interfaces';
import { User } from '../models/User';

// Guarda el token de acceso, el token de refresco y los datos del usuario en el localStorage
// (mismos nombres que el TokenService de CitasMedicas: JWT_TOKEN y REFRESH_TOKEN)
@Injectable({ providedIn: 'root' })
export class TokenService {

    private readonly JWT_TOKEN = 'JWT_TOKEN';
    private readonly REFRESH_TOKEN = 'REFRESH_TOKEN';
    private readonly USUARIO = 'USUARIO';
    private readonly helper = new JwtHelperService();

    public guardar(respuesta: IToken): void {
        localStorage.setItem(this.JWT_TOKEN, respuesta.token);
        localStorage.setItem(this.REFRESH_TOKEN, respuesta.tkRef);
        localStorage.setItem(this.USUARIO, JSON.stringify(respuesta.user));
    }

    public get token(): string | null {
        return localStorage.getItem(this.JWT_TOKEN);
    }

    public get refreshToken(): string | null {
        return localStorage.getItem(this.REFRESH_TOKEN);
    }

    public eliminar(): void {
        localStorage.removeItem(this.JWT_TOKEN);
        localStorage.removeItem(this.REFRESH_TOKEN);
        localStorage.removeItem(this.USUARIO);
    }

    public decodeToken(): any {
        return this.token ? this.helper.decodeToken(this.token) : null;
    }

    public expirado(): boolean {
        const token = this.token;
        if (!token) {
            return true;
        }
        try {
            return this.helper.isTokenExpired(token) as boolean;
        } catch {
            return true;
        }
    }

    // Segundos que le quedan al token de acceso (0 si no hay o ya venció)
    public tiempoRestante(): number {
        const exp = Number(this.decodeToken()?.exp ?? 0);
        return Math.max(exp - Date.now() / 1000, 0);
    }

    // Usuario guardado al iniciar sesión (o uno vacío si no hay sesión válida)
    public usuario(): User {
        if (this.expirado()) {
            return new User();
        }
        const tk = this.decodeToken();
        let guardado: Partial<User> = {};
        try {
            guardado = JSON.parse(localStorage.getItem(this.USUARIO) ?? '{}');
        } catch {
            guardado = {};
        }
        return new User({
            id: Number(tk?.sub ?? 0),
            username: tk?.username ?? '',
            rol: tk?.rol ?? '',
            perfil_id: tk?.perfil_id ?? null,
            nombre_completo: guardado.nombre_completo ?? null,
            debe_cambiar_password: !!tk?.cambiar_password,
        });
    }
}
