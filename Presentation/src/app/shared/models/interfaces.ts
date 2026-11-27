import { User } from './User';

// Respuesta de POST /auth/login y de PATCH /auth/refresh-session/{id}
export interface IToken {
    token: string;
    tkRef: string;          // token de refresco
    expires_in: number;
    user: User;
}

// Cuenta web que genera el sistema para un cliente (se muestra una sola vez para entregársela)
export interface Credenciales {
    nombre_completo: string | null;
    username: string;
    password_temporal: string;
}

export interface LoginForm {
    username: string;
    password: string;
}

export interface Paginacion {
    offset: number;
    limit: number;
    total: number;
}

export interface RespuestaLista<T> {
    data: T[];
    pagination?: Paginacion;
}

export interface Respuesta<T> {
    data: T;
    message?: string;
}

export type Parametros = Record<string, string | number | boolean | null | undefined>;

// Configuración de un campo del formulario genérico (FrmGenerico)
export interface Opcion {
    valor: string | number;
    texto: string;
}

export interface CampoForm {
    nombre: string;
    etiqueta: string;
    // casillas: varias casillas de verificación; el valor es una lista (ej. especies de un medicamento)
    tipo: 'text' | 'email' | 'password' | 'number' | 'date' | 'time' | 'textarea' | 'select' | 'checkbox' | 'casillas';
    requerido?: boolean;
    max?: number;              // máximo de caracteres
    patron?: RegExp;
    mensajePatron?: string;
    opciones?: Opcion[];       // para select y casillas
    numerico?: boolean;        // el valor del select se envía como número
    soloCrear?: boolean;       // solo se muestra al crear (usuario, contraseña…)
    porDefecto?: string | number | boolean;
    ayuda?: string;
}
