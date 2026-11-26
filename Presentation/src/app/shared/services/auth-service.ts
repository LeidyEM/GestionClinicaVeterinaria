import { computed, inject, Injectable, signal } from '@angular/core';
import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { catchError, map, Observable, of, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { TokenService } from './token-service';
import { User } from '../models/User';
import { IToken, LoginForm } from '../models/interfaces';

const servidor = environment.servidor + '/auth';

// Segundos antes del vencimiento en que se pide un token nuevo
const MARGEN_REFRESCO = 60;

@Injectable({ providedIn: 'root' })
export class AuthService {
    private readonly http = inject(HttpClient);
    private readonly srvTokens = inject(TokenService);
    private readonly router = inject(Router);

    // Usuario actual como signal: el menú y las pantallas reaccionan al iniciar o cerrar sesión
    public readonly usuario = signal<User>(this.srvTokens.usuario());
    public readonly sesionActiva = computed(() => this.usuario().id > 0);
    public readonly rol = computed(() => this.usuario().rol);

    private timerExp?: ReturnType<typeof setTimeout>;
    private refrescando = false;

    constructor() {
        // Al recargar la página con una sesión vigente se vuelve a programar el cierre
        if (this.isLoggedIn()) {
            this.programarCierre();
        }
    }

    // Devuelve true si inició sesión, o el código HTTP del error (401, 429, 0…)
    public login(datos: LoginForm): Observable<true | number> {
        return this.http.post<IToken>(`${servidor}/login`, datos).pipe(
            tap((respuesta) => this.doLogin(respuesta)),
            map(() => true as const),
            catchError((error: HttpErrorResponse) => of(error.status)),
        );
    }

    // Registro público de clientes: el rol Cliente lo asigna la capa de negocio
    public registrar(datos: Record<string, unknown>) {
        return this.http.post<any>(`${servidor}/register`, datos);
    }

    // Si tenía la contraseña temporal, la capa de negocio devuelve una sesión nueva ya sin esa marca
    public cambiarPassword(datos: { password_actual: string; password_nueva: string }) {
        return this.http.put<{ message: string; sesion?: IToken }>(`${servidor}/password`, datos).pipe(
            tap((respuesta) => {
                if (respuesta?.sesion) {
                    this.doLogin(respuesta.sesion);
                }
            }),
        );
    }

    public isLoggedIn(): boolean {
        return !!this.srvTokens.token && !this.srvTokens.expirado();
    }

    // Hay token guardado pero ya venció
    public sesionVencida(): boolean {
        return !!this.srvTokens.token && this.srvTokens.expirado();
    }

    public tieneRol(...roles: string[]): boolean {
        return roles.includes(this.usuario().rol);
    }

    // Avisa a la capa de negocio (borra el token de refresco) y limpia la sesión local
    public logout(): void {
        const id = this.usuario().id;
        if (this.isLoggedIn() && id > 0) {
            this.http.delete(`${servidor}/loggout/${id}`).subscribe({ error: () => undefined });
        }
        this.doLogOut();
    }

    // Igual que refreshSession de CitasMedicas: si al token le queda poco, se pide uno nuevo
    // con el token de refresco. Lo llama el refreshInterceptor después de cada petición.
    public refreshSession(): Observable<boolean> {
        const id = this.usuario().id;
        if (this.refrescando || !this.isLoggedIn() || this.srvTokens.tiempoRestante() > MARGEN_REFRESCO || id <= 0) {
            return of(false);
        }
        this.refrescando = true;
        return this.http.patch<IToken>(`${servidor}/refresh-session/${id}`, { tkRef: this.srvTokens.refreshToken }).pipe(
            tap((respuesta) => {
                this.refrescando = false;
                if (this.srvTokens.token) {   // si mientras tanto se cerró la sesión, se ignora
                    this.doLogin(respuesta);
                }
            }),
            map(() => true),
            catchError(() => {
                this.refrescando = false;
                return of(false);
            }),
        );
    }

    private doLogin(respuesta: IToken): void {
        this.srvTokens.guardar(respuesta);
        this.usuario.set(this.srvTokens.usuario());
        this.programarCierre();
    }

    private doLogOut(): void {
        clearTimeout(this.timerExp);
        this.srvTokens.eliminar();
        this.usuario.set(new User());
        this.router.navigate(['/login']);
    }

    // Cierra la sesión cuando vence el token (si antes no se renovó)
    private programarCierre(): void {
        clearTimeout(this.timerExp);
        const ms = Math.max(this.srvTokens.tiempoRestante() * 1000 - 1000, 0);
        // setTimeout aunque sea 0 para no hacer peticiones mientras se construye el servicio
        this.timerExp = setTimeout(() => this.logout(), ms);
    }
}
