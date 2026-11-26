/**
 * Cliente HTTP de la API de Star Bites.
 *
 * Todas las peticiones del panel de administración pasan por esta clase.
 * Usa fetch con la sesión PHP y normaliza los errores para que la interfaz
 * pueda mostrarlos.
 */
class Api {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
    }

    construirUrl(accion, params) {
        const url = new URL(this.baseUrl);
        url.searchParams.set('controller', 'api');
        url.searchParams.set('action', accion);

        Object.entries(params || {}).forEach(([clave, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                url.searchParams.set(clave, valor);
            }
        });

        return url.toString();
    }

    async solicitar(accion, opciones = {}) {
        const metodo = opciones.method || 'GET';
        const params = opciones.params || {};
        const cuerpo = opciones.body === undefined ? null : opciones.body;

        const cabeceras = { Accept: 'application/json' };

        if (cuerpo !== null) {
            cabeceras['Content-Type'] = 'application/json';
        }

        const respuesta = await fetch(this.construirUrl(accion, params), {
            method: metodo,
            headers: cabeceras,
            credentials: 'same-origin',
            body: cuerpo !== null ? JSON.stringify(cuerpo) : undefined
        });

        let datos = null;

        try {
            datos = await respuesta.json();
        } catch (error) {
            datos = null;
        }

        if (!respuesta.ok || !datos || datos.ok !== true) {
            const mensaje = datos && datos.error ? datos.error : 'No se ha podido completar la operación.';
            throw new Error(mensaje);
        }

        return datos.data;
    }

    get(accion, params = {}) {
        return this.solicitar(accion, { method: 'GET', params });
    }

    post(accion, body, params = {}) {
        return this.solicitar(accion, { method: 'POST', params, body });
    }

    put(accion, body, params = {}) {
        return this.solicitar(accion, { method: 'PUT', params, body });
    }

    borrar(accion, params = {}) {
        return this.solicitar(accion, { method: 'DELETE', params });
    }
}

/**
 * Pequeña capa sobre localStorage y sessionStorage.
 */
class Almacen {
    constructor(prefijo = 'starbites.admin.') {
        this.prefijo = prefijo;
    }

    guardar(clave, valor, persistente = true) {
        const almacen = persistente ? window.localStorage : window.sessionStorage;
        almacen.setItem(this.prefijo + clave, JSON.stringify(valor));
    }

    leer(clave, defecto = null, persistente = true) {
        const almacen = persistente ? window.localStorage : window.sessionStorage;
        const valor = almacen.getItem(this.prefijo + clave);

        if (valor === null) {
            return defecto;
        }

        try {
            return JSON.parse(valor);
        } catch (error) {
            return defecto;
        }
    }

    borrar(clave, persistente = true) {
        const almacen = persistente ? window.localStorage : window.sessionStorage;
        almacen.removeItem(this.prefijo + clave);
    }
}
