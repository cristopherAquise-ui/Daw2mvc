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

    obtener(persistente) {
        return persistente ? window.localStorage : window.sessionStorage;
    }

    guardar(clave, valor, persistente = true) {
        try {
            this.obtener(persistente).setItem(this.prefijo + clave, JSON.stringify(valor));
        } catch (error) {
            // Si el navegador bloquea el almacenamiento, la aplicación sigue funcionando.
        }
    }

    leer(clave, defecto = null, persistente = true) {
        try {
            const valor = this.obtener(persistente).getItem(this.prefijo + clave);
            return valor === null ? defecto : JSON.parse(valor);
        } catch (error) {
            return defecto;
        }
    }

    borrar(clave, persistente = true) {
        try {
            this.obtener(persistente).removeItem(this.prefijo + clave);
        } catch (error) {
            // Si no hay almacenamiento disponible, no hay nada que borrar.
        }
    }
}
