/**
 * Panel de administración de Star Bites.
 *
 * La clase AdminApp gestiona las vistas (pestañas), las tablas y los
 * formularios. Toda la comunicación se hace con la API mediante fetch,
 * sin recargar la página.
 */
class AdminApp {
  constructor(panel, api, almacen) {
    this.panel = panel;
    this.api = api;
    this.almacen = almacen;
    this.vista = "resumen";
    this.datos = {
      productos: [],
      categorias: [],
      ingredientes: [],
      ofertas: [],
      pedidos: [],
      usuarios: [],
    };
    this.usuariosTodos = [];
    this.pedidoDetalleActual = 0;
    this.solicitudHistorial = 0;

    this.estadosPedido = [
      "pendiente",
      "confirmado",
      "preparando",
      "enviado",
      "entregado",
      "cancelado",
    ];
    this.estadosPago = ["pendiente", "pagado", "fallido", "reembolsado"];
  }

  async iniciar() {
    this.enlazarEventos();

    try {
      await this.cargarCategorias();
      this.restaurarFiltros();
      const vistasValidas = [
        "resumen",
        "productos",
        "categorias",
        "ingredientes",
        "ofertas",
        "pedidos",
        "usuarios",
      ];
      const vistaGuardada = this.almacen.leer("vista", "resumen");
      await this.activarVista(
        vistasValidas.includes(vistaGuardada) ? vistaGuardada : "resumen",
      );
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  enlazarEventos() {
    // cerrar historial
    document
      .getElementById("cerrar-historial-usuario")
      .addEventListener("click", () => {
        this.solicitudHistorial++;
        document.getElementById("panel-historial-usuario").hidden = true;
      });

    // enviar producto
    document
      .getElementById("form-anadir-producto")
      .addEventListener("submit", (evento) => {
        evento.preventDefault();
        this.anadirProductoPedido(evento.target);
      });

    document.querySelectorAll(".admin-tab").forEach((boton) => {
      boton.addEventListener("click", () =>
        this.activarVista(boton.dataset.vista),
      );
    });

    document.querySelectorAll("[data-nuevo]").forEach((boton) => {
      boton.addEventListener("click", () =>
        this.abrirFormulario(boton.dataset.nuevo),
      );
    });

    document.querySelectorAll("[data-cancelar]").forEach((boton) => {
      boton.addEventListener("click", () => {
        if (boton.dataset.cancelar === "pedido") {
          document.getElementById("panel-pedido-detalle").hidden = true;
        } else {
          this.cerrarFormulario(boton.dataset.cancelar);
        }
      });
    });

    ["producto", "categoria", "ingrediente", "oferta"].forEach((tipo) => {
      const formulario = document.getElementById("form-" + tipo);

      if (formulario) {
        formulario.addEventListener("submit", (evento) => {
          evento.preventDefault();
          this.guardar(tipo, formulario);
        });

        // Borrador de sesión: se conserva si el navegador recarga la página.
        formulario.addEventListener("input", () =>
          this.guardarBorrador(tipo, formulario),
        );
        formulario.addEventListener("change", () =>
          this.guardarBorrador(tipo, formulario),
        );
      }
    });

    const filtros = {
      "filtro-productos": () => this.cargarProductos(),
      "filtro-ingredientes": () => this.cargarIngredientes(),
      "filtro-ofertas": () => this.cargarOfertas(),
      "filtro-pedidos": () => this.cargarPedidos(),
      "filtro-usuarios": () => this.cargarUsuarios(),
    };

    Object.entries(filtros).forEach(([id, cargar]) => {
      const formulario = document.getElementById(id);

      if (formulario) {
        formulario.addEventListener("submit", (evento) => {
          evento.preventDefault();
          this.guardarFiltros(formulario);
          cargar().catch((error) => this.avisar(error.message, true));
        });
      }
    });

    this.panel.addEventListener("click", (evento) => {
      const editar = evento.target.closest("[data-editar]");
      const eliminar = evento.target.closest("[data-eliminar]");
      const detalle = evento.target.closest("[data-detalle-pedido]");
      const guardarPedido = evento.target.closest("[data-guardar-pedido]");
      const guardarUsuario = evento.target.closest("[data-guardar-usuario]");
      const historialUsuario = evento.target.closest(
        "[data-historial-usuario]",
      );
      const eliminarLinea = evento.target.closest("[data-eliminar-linea]");
      const guardarLinea = evento.target.closest("[data-guardar-linea]");
      const estadoOferta = evento.target.closest("[data-estado-oferta]");

      if (editar) {
        this.editar(editar.dataset.editar, Number(editar.dataset.id));
      }

      if (eliminar) {
        this.eliminar(eliminar.dataset.eliminar, Number(eliminar.dataset.id));
      }

      if (detalle) {
        this.verDetallePedido(Number(detalle.dataset.detallePedido));
      }

      if (guardarPedido) {
        this.guardarPedido(Number(guardarPedido.dataset.guardarPedido));
      }

      if (guardarUsuario) {
        this.guardarUsuario(Number(guardarUsuario.dataset.guardarUsuario));
      }
      if (historialUsuario) {
        this.verHistorialUsuario(
          Number(historialUsuario.dataset.historialUsuario),
        );
      }
      if (eliminarLinea) {
        this.eliminarLineaPedido(Number(eliminarLinea.dataset.eliminarLinea));
      }

      if (guardarLinea) {
        this.guardarLineaPedido(Number(guardarLinea.dataset.guardarLinea));
      }
      if (estadoOferta) {
        this.cambiarEstadoOferta(
          Number(estadoOferta.dataset.estadoOferta),
          Number(estadoOferta.dataset.activa),
        );
      }
    });
  }

  async activarVista(vista) {
    this.vista = vista;
    this.almacen.guardar("vista", vista);

    document.querySelectorAll(".admin-vista").forEach((seccion) => {
      seccion.hidden = seccion.id !== "vista-" + vista;
    });

    document.querySelectorAll(".admin-tab").forEach((boton) => {
      boton.classList.toggle("activo", boton.dataset.vista === vista);
    });

    try {
      if (vista === "resumen") {
        await this.cargarResumen();
      } else if (vista === "productos") {
        await this.cargarProductos();
      } else if (vista === "categorias") {
        await this.cargarCategoriasTabla();
      } else if (vista === "ingredientes") {
        await this.cargarIngredientes();
      } else if (vista === "ofertas") {
        await this.cargarOfertas();
      } else if (vista === "pedidos") {
        await this.cargarPedidos();
      } else if (vista === "usuarios") {
        await this.cargarUsuarios();
      }
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  async recargarVista() {
    await this.activarVista(this.vista);
  }

  // ---------------------------------------------------------------
  // Categorías y selects
  // ---------------------------------------------------------------

  async cargarCategorias() {
    this.datos.categorias = await this.api.get("categorias");

    const filtro = document.getElementById("filtro-producto-categoria");
    const producto = document.getElementById("producto-categoria");
    const oferta = document.getElementById("oferta-categoria");

    if (filtro) {
      this.rellenarSelect(filtro, this.datos.categorias, true);
    }

    if (producto) {
      this.rellenarSelect(producto, this.datos.categorias, false);
    }

    if (oferta) {
      this.rellenarSelect(oferta, this.datos.categorias, true);
    }
  }

  rellenarSelect(select, elementos, incluirVacio) {
    const valorActual = select.value;
    select.innerHTML = "";

    if (incluirVacio) {
      const opcion = document.createElement("option");
      opcion.value = "";
      opcion.textContent = "Todas";
      select.appendChild(opcion);
    }

    elementos.forEach((elemento) => {
      const opcion = document.createElement("option");
      opcion.value = elemento.id;
      opcion.textContent = elemento.nombre;
      select.appendChild(opcion);
    });

    if (valorActual !== "") {
      select.value = valorActual;
    }
  }

  nombreCategoria(id) {
    const categoria = this.datos.categorias.find(
      (item) => Number(item.id) === Number(id),
    );
    return categoria ? categoria.nombre : "—";
  }

  nombreUsuario(id) {
    const usuario = this.usuariosTodos.find(
      (item) => Number(item.id) === Number(id),
    );
    return usuario
      ? (usuario.nombre + " " + (usuario.apellidos || "")).trim()
      : "Usuario #" + id;
  }

  // ---------------------------------------------------------------
  // Resumen
  // ---------------------------------------------------------------

  async cargarResumen() {
    const resumen = await this.api.get("resumen");

    this.texto("kpi-productos", resumen.productos);
    this.texto("kpi-pedidos", resumen.pedidos);
    this.texto("kpi-usuarios", resumen.usuarios);
    this.texto("kpi-ventas", this.formatearPrecio(resumen.ventas));
    this.texto("kpi-ofertas", resumen.ofertas);
    this.texto("kpi-pendientes", resumen.pendientes);
  }

  // ---------------------------------------------------------------
  // Productos
  // ---------------------------------------------------------------

  async cargarProductos() {
    const filtros = this.leerFiltros("filtro-productos");
    this.datos.productos = await this.api.get("productos", filtros);
    this.renderProductos();
  }

  renderProductos() {
    const cuerpo = document.getElementById("tabla-productos");

    if (this.datos.productos.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="8" class="text-secondary">No hay productos con esos filtros.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.productos
      .map(
        (producto) => `
            <tr>
                <td>${producto.id}</td>
                <td>${this.escapar(producto.nombre)}</td>
                <td>${this.escapar(this.nombreCategoria(producto.categoria_id))}</td>
                <td>${this.formatearPrecio(producto.precio)}</td>
                <td>${producto.iva_porcentaje}%</td>
                <td>${producto.activo ? "Sí" : "No"}</td>
                <td>${producto.destacado ? "Sí" : "No"}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-editar="producto" data-id="${producto.id}">Editar</button>
                    <button type="button" class="boton-mini boton-mini--peligro" data-eliminar="producto" data-id="${producto.id}">Desactivar</button>
                </td>
            </tr>
        `,
      )
      .join("");
  }

  // ---------------------------------------------------------------
  // Categorías
  // ---------------------------------------------------------------

  async cargarCategoriasTabla() {
    await this.cargarCategorias();
    this.renderCategorias();
  }

  renderCategorias() {
    const cuerpo = document.getElementById("tabla-categorias");

    if (this.datos.categorias.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="6" class="text-secondary">No hay categorías.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.categorias
      .map(
        (categoria) => `
            <tr>
                <td>${categoria.id}</td>
                <td>${this.escapar(categoria.nombre)}</td>
                <td>${this.escapar(categoria.descripcion || "—")}</td>
                <td>${categoria.orden}</td>
                <td>${categoria.activa ? "Sí" : "No"}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-editar="categoria" data-id="${categoria.id}">Editar</button>
                    <button type="button" class="boton-mini boton-mini--peligro" data-eliminar="categoria" data-id="${categoria.id}">Desactivar</button>
                </td>
            </tr>
        `,
      )
      .join("");
  }

  // ---------------------------------------------------------------
  // Ingredientes
  // ---------------------------------------------------------------

  async cargarIngredientes() {
    const filtros = this.leerFiltros("filtro-ingredientes");
    this.datos.ingredientes = await this.api.get("ingredientes", filtros);
    this.renderIngredientes();
  }

  renderIngredientes() {
    const cuerpo = document.getElementById("tabla-ingredientes");

    if (this.datos.ingredientes.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="5" class="text-secondary">No hay ingredientes con esos filtros.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.ingredientes
      .map(
        (ingrediente) => `
            <tr>
                <td>${ingrediente.id}</td>
                <td>${this.escapar(ingrediente.nombre)}</td>
                <td>${this.formatearPrecio(ingrediente.precio_extra)}</td>
                <td>${ingrediente.activo ? "Sí" : "No"}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-editar="ingrediente" data-id="${ingrediente.id}">Editar</button>
                    <button type="button" class="boton-mini boton-mini--peligro" data-eliminar="ingrediente" data-id="${ingrediente.id}">Desactivar</button>
                </td>
            </tr>
        `,
      )
      .join("");
  }

  // ---------------------------------------------------------------
  // Ofertas
  // ---------------------------------------------------------------

  async cargarOfertas() {
    const filtros = this.leerFiltros("filtro-ofertas");
    this.datos.ofertas = await this.api.get("ofertas", filtros);
    this.renderOfertas();
  }

  renderOfertas() {
    const cuerpo = document.getElementById("tabla-ofertas");

    if (this.datos.ofertas.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="8" class="text-secondary">No hay ofertas con esos filtros.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.ofertas
      .map(
        (oferta) => `
            <tr>
                <td>${oferta.id}</td>
                <td>${this.escapar(oferta.nombre)}</td>
                <td>${this.escapar(oferta.tipo)}</td>
                <td>${this.escapar(oferta.ambito)}</td>
                <td>${oferta.valor !== null ? oferta.valor : "—"}</td>
                <td>${this.escapar(oferta.codigo || "—")}</td>
                <td>${oferta.activa ? "Sí" : "No"}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-editar="oferta" data-id="${oferta.id}">Editar</button>
                    <button type="button"
                        class="boton-mini ${oferta.activa ? "boton-mini--peligro" : ""}"
                        data-estado-oferta="${oferta.id}"
                        data-activa="${oferta.activa ? 0 : 1}">
                        ${oferta.activa ? "Desactivar" : "Activar"}
                    </button>

                </td>
            </tr>
        `,
      )
      .join("");
  }

  // ---------------------------------------------------------------
  // Pedidos
  // ---------------------------------------------------------------

  async cargarPedidos() {
    await this.cargarUsuariosTodos();
    const filtros = this.leerFiltros("filtro-pedidos");
    this.datos.pedidos = await this.api.get("pedidos", filtros);
    this.renderPedidos();
  }

  renderPedidos() {
    const cuerpo = document.getElementById("tabla-pedidos");

    if (this.datos.pedidos.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="7" class="text-secondary">No hay pedidos con esos filtros.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.pedidos
      .map(
        (pedido) => `
            <tr data-id="${pedido.id}">
                <td>#${pedido.id}</td>
                <td>${this.formatearFecha(pedido.fecha_pedido)}</td>
                <td>${this.escapar(this.nombreUsuario(pedido.usuario_id))}</td>
                <td>
                    <select data-campo="estado" aria-label="Estado del pedido ${pedido.id}">
                        ${this.opciones(this.estadosPedido, pedido.estado)}
                    </select>
                </td>
                <td>
                    <select data-campo="estado_pago" aria-label="Estado del pago ${pedido.id}">
                        ${this.opciones(this.estadosPago, pedido.estado_pago)}
                    </select>
                </td>
                <td>${this.formatearPrecio(pedido.total)}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-guardar-pedido="${pedido.id}">Guardar</button>
                    <button type="button" class="boton-mini" data-detalle-pedido="${pedido.id}">Detalle</button>
                </td>
            </tr>
        `,
      )
      .join("");
  }

  async guardarPedido(id) {
    const fila = document.querySelector(
      '#tabla-pedidos tr[data-id="' + id + '"]',
    );

    if (!fila) {
      return;
    }

    const estado = fila.querySelector('[data-campo="estado"]').value;
    const estadoPago = fila.querySelector('[data-campo="estado_pago"]').value;

    try {
      await this.api.put(
        "pedidos",
        { estado, estado_pago: estadoPago },
        { id },
      );
      this.avisar("Pedido #" + id + " actualizado.");
      await this.cargarPedidos();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  // cargar productos disponibles
  async cargarProductosParaPedido() {
    const productos = await this.api.get("productos", {
      activo: 1,
      order: "nombre",
    });

    const select = document.getElementById("pedido-producto");

    select.innerHTML = '<option value="">Selecciona un producto</option>';

    productos.forEach((producto) => {
      const opcion = document.createElement("option");

      opcion.value = producto.id;
      opcion.textContent =
        producto.nombre + " - " + this.formatearPrecio(producto.precio);

      select.appendChild(opcion);
    });
  }

  async verDetallePedido(id) {
    this.pedidoDetalleActual = id;

    try {
      const lineas = await this.api.get("pedidoDetalle", { pedido_id: id });
      const contenedor = document.getElementById("detalle-pedido-contenido");
      const titulo = document.getElementById("titulo-detalle-pedido");

      titulo.textContent = "Detalle del pedido #" + id;

      if (lineas.length === 0) {
        contenedor.innerHTML =
          '<p class="text-secondary mb-0">Este pedido no tiene líneas.</p>';
      } else {
        contenedor.innerHTML = lineas
          .map(
            (linea) => `
                    
<div class="pedido-linea flex-column" data-linea-id="${linea.id}">

    <div class="d-flex justify-content-between align-items-center">
        <div>
            <strong class="text-white">
                ${this.escapar(linea.nombre_producto)}
            </strong>

            <div class="text-secondary small">
                IVA ${linea.iva_porcentaje}%
            </div>

            ${this.renderMods(linea.mods)}
        </div>

        <strong class="text-white">
            ${this.formatearPrecio(linea.subtotal)}
        </strong>
    </div>

    <div class="row g-2">
        <div class="col-12 col-md-4">
            <label class="text-secondary small">Cantidad</label>
            <input type="number" data-campo="cantidad"
                   class="form-control campo-contacto"
                   value="${linea.cantidad}" min="1" max="99">
        </div>

        <div class="col-12 col-md-4">
            <label class="text-secondary small">Precio unidad (€)</label>
            <input type="number" data-campo="precio"
                   class="form-control campo-contacto"
                   value="${Number(linea.precio_unitario).toFixed(2)}"
                   min="0" step="0.01">
        </div>

        <div class="col-12 col-md-4">
            <label class="text-secondary small">Descuento (€)</label>
            <input type="number" data-campo="descuento"
                   class="form-control campo-contacto"
                   value="${Math.max(0, linea.precio_unitario * linea.cantidad - linea.subtotal).toFixed(2)}"
                   min="0" step="0.01">
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="button" class="boton-mini"
                data-guardar-linea="${linea.id}">
            Guardar
        </button>

        <button type="button" class="boton-mini boton-mini--peligro"
                data-eliminar-linea="${linea.id}">
            Quitar
        </button>
    </div>

</div>

                `,
          )
          .join("");
      }
      await this.cargarProductosParaPedido();
      document.getElementById("form-anadir-producto").reset();
      document.getElementById("panel-pedido-detalle").hidden = false;
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  renderMods(mods) {
    if (!mods || mods.length === 0) {
      return "";
    }

    return (
      '<ul class="pedido-mods">' +
      mods
        .map((mod) => {
          const clase =
            mod.accion === "quitado"
              ? "quitado"
              : mod.accion === "añadido"
                ? "anadido"
                : "";
          const prefijo =
            mod.accion === "quitado"
              ? "Sin "
              : mod.accion === "añadido"
                ? "+ "
                : "";
          return (
            '<li class="' +
            clase +
            '">' +
            prefijo +
            this.escapar(mod.nombre_ingrediente) +
            "</li>"
          );
        })
        .join("") +
      "</ul>"
    );
  }

  // añadir producto pedido
  async anadirProductoPedido(formulario) {
    const productoId = Number(formulario.elements["producto_id"].value);
    const cantidad = Number(formulario.elements["cantidad"].value);
    const pedidoId = this.pedidoDetalleActual;
    const boton = formulario.querySelector('button[type="submit"]');

    if (
      !pedidoId ||
      !productoId ||
      !Number.isInteger(cantidad) ||
      cantidad < 1 ||
      cantidad > 99
    ) {
      this.avisar("Selecciona un producto y una cantidad válida.", true);
      return;
    }

    boton.disabled = true;

    try {
      const resultado = await this.api.post("pedidoDetalle", {
        pedido_id: pedidoId,
        producto_id: productoId,
        cantidad: cantidad,
      });

      this.avisar(
        "Producto añadido. Nuevo total: " +
          this.formatearPrecio(resultado.totales.total),
      );

      if (this.pedidoDetalleActual === pedidoId) {
        await this.verDetallePedido(pedidoId);
      }

      await this.cargarPedidos();
    } catch (error) {
      this.avisar(error.message, true);
    } finally {
      boton.disabled = false;
    }
  }

  // guardar linea pedido
  async guardarLineaPedido(idLinea) {
    const fila = document.querySelector('[data-linea-id="' + idLinea + '"]');

    if (!fila) {
      return;
    }

    const campoCantidad = fila.querySelector('[data-campo="cantidad"]');
    const campoPrecio = fila.querySelector('[data-campo="precio"]');
    const campoDescuento = fila.querySelector('[data-campo="descuento"]');

    const cantidad = Number(campoCantidad.value);
    const precio = Number(campoPrecio.value);
    const descuento = Number(campoDescuento.value);

    // validar campos
    if (
      campoCantidad.value === "" ||
      campoPrecio.value === "" ||
      campoDescuento.value === "" ||
      !Number.isInteger(cantidad) ||
      cantidad < 1 ||
      cantidad > 99 ||
      !Number.isFinite(precio) ||
      precio < 0 ||
      !Number.isFinite(descuento) ||
      descuento < 0 ||
      descuento > precio * cantidad
    ) {
      this.avisar("Revisa la cantidad, el precio y el descuento.", true);
      return;
    }

    const pedidoId = this.pedidoDetalleActual;
    const boton = fila.querySelector("[data-guardar-linea]");
    boton.disabled = true;

    try {
      const resultado = await this.api.put(
        "pedidoDetalle",
        {
          cantidad: cantidad,
          precio_unitario: precio,
          descuento: descuento,
        },
        { id: idLinea },
      );

      this.avisar(
        "Producto actualizado. Nuevo total: " +
          this.formatearPrecio(resultado.totales.total),
      );

      if (this.pedidoDetalleActual === pedidoId) {
        await this.verDetallePedido(pedidoId);
      }

      await this.cargarPedidos();
    } catch (error) {
      this.avisar(error.message, true);
    } finally {
      boton.disabled = false;
    }
  }

  async eliminarLineaPedido(idLinea) {
    if (
      !window.confirm("¿Quitar esta línea del pedido y recalcular los totales?")
    ) {
      return;
    }

    try {
      const resultado = await this.api.borrar("pedidoDetalle", { id: idLinea });
      this.avisar(
        "Línea eliminada. Nuevo total: " +
          this.formatearPrecio(resultado.totales.total),
      );
      await this.verDetallePedido(this.pedidoDetalleActual);
      await this.cargarPedidos();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  // ---------------------------------------------------------------
  // Usuarios
  // ---------------------------------------------------------------

  async cargarUsuariosTodos() {
    if (this.usuariosTodos.length === 0) {
      this.usuariosTodos = await this.api.get("usuarios");
    }
  }

  async cargarUsuarios() {
    const filtros = this.leerFiltros("filtro-usuarios");
    this.datos.usuarios = await this.api.get("usuarios", filtros);
    await this.cargarUsuariosTodos();
    this.renderUsuarios();
  }

  renderUsuarios() {
    const cuerpo = document.getElementById("tabla-usuarios");

    if (this.datos.usuarios.length === 0) {
      cuerpo.innerHTML =
        '<tr><td colspan="7" class="text-secondary">No hay usuarios con esos filtros.</td></tr>';
      return;
    }

    cuerpo.innerHTML = this.datos.usuarios
      .map(
        (usuario) => `
            <tr data-id="${usuario.id}">
                <td>${usuario.id}</td>
                <td>${this.escapar((usuario.nombre + " " + (usuario.apellidos || "")).trim())}</td>
                <td>${this.escapar(usuario.email)}</td>
                <td>
                    <select data-campo="rol" aria-label="Rol de ${usuario.id}">
                        <option value="usuario" ${usuario.rol === "usuario" ? "selected" : ""}>Usuario</option>
                        <option value="admin" ${usuario.rol === "admin" ? "selected" : ""}>Administrador</option>
                    </select>
                </td>
                <td>
                    <select data-campo="activo" aria-label="Activo de ${usuario.id}">
                        <option value="1" ${Number(usuario.activo) === 1 ? "selected" : ""}>Sí</option>
                        <option value="0" ${Number(usuario.activo) === 0 ? "selected" : ""}>No</option>
                    </select>
                </td>
                <td>${this.formatearFecha(usuario.fecha_registro)}</td>
                <td class="acciones">
                    <button type="button" class="boton-mini" data-guardar-usuario="${usuario.id}">Guardar</button>
                    <button type="button" class="boton-mini"
                          data-historial-usuario="${usuario.id}">
                        Historial
                    </button>
                    <button type="button" class="boton-mini boton-mini--peligro" data-eliminar="usuario" data-id="${usuario.id}">Desactivar</button>
                </td>
            </tr>
        `,
      )
      .join("");
  }

  // consultar historial usuario
  async verHistorialUsuario(id) {
    const solicitud = ++this.solicitudHistorial;

    try {
      const pedidos = await this.api.get("usuarioPedidos", { id });
      if (solicitud !== this.solicitudHistorial) {
        return;
      }

      const panel = document.getElementById("panel-historial-usuario");
      const cuerpo = document.getElementById("tabla-historial-usuario");

      document.getElementById("titulo-historial-usuario").textContent =
        "Historial de " + this.nombreUsuario(id);

      document.getElementById("resumen-historial-usuario").textContent =
        "Pedidos realizados: " + pedidos.length;

      // mostrar pedidos
      if (pedidos.length === 0) {
        cuerpo.innerHTML = `
                <tr>
                    <td colspan="5" class="text-secondary">
                        Este usuario todavía no tiene pedidos.
                    </td>
                </tr>
            `;
      } else {
        cuerpo.innerHTML = pedidos
          .map(
            (pedido) => `
                <tr>
                    <td>#${pedido.id}</td>
                    <td>${this.formatearFecha(pedido.fecha_pedido)}</td>
                    <td>${this.escapar(pedido.estado)}</td>
                    <td>${this.escapar(pedido.estado_pago)}</td>
                    <td>${this.formatearPrecio(pedido.total)}</td>
                </tr>
            `,
          )
          .join("");
      }

      panel.hidden = false;
    } catch (error) {
      if (solicitud === this.solicitudHistorial) {
        this.avisar(error.message, true);
      }
    }
  }

  async guardarUsuario(id) {
    const fila = document.querySelector(
      '#tabla-usuarios tr[data-id="' + id + '"]',
    );

    if (!fila) {
      return;
    }

    const rol = fila.querySelector('[data-campo="rol"]').value;
    const activo = fila.querySelector('[data-campo="activo"]').value;

    try {
      await this.api.put("usuarios", { rol, activo }, { id });
      this.avisar("Usuario #" + id + " actualizado.");
      this.usuariosTodos = [];
      await this.cargarUsuarios();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  // ---------------------------------------------------------------
  // Formularios
  // ---------------------------------------------------------------

  editar(tipo, id) {
    const coleccion = this.datos[tipo + "s"] || [];
    const datos = coleccion.find((item) => Number(item.id) === Number(id));

    if (datos) {
      this.abrirFormulario(tipo, datos);
    }
  }

  abrirFormulario(tipo, datos = null) {
    const panel = document.getElementById("panel-" + tipo);
    const formulario = document.getElementById("form-" + tipo);
    const titulo = document.getElementById("titulo-form-" + tipo);

    if (!panel || !formulario) {
      return;
    }

    formulario.reset();
    formulario.elements["id"].value = "";

    this.aplicarValoresIniciales(tipo, formulario);

    if (datos) {
      this.rellenarFormulario(formulario, datos);
      formulario.elements["id"].value = datos.id;
      if (titulo) {
        titulo.textContent = "Editar " + tipo;
      }
    } else if (titulo) {
      titulo.textContent = "Nuevo " + tipo;
    }

    if (this.restaurarBorrador(tipo, formulario)) {
      this.avisar("Se ha recuperado el borrador que tenías sin guardar.");
    }

    panel.hidden = false;
    panel.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  aplicarValoresIniciales(tipo, formulario) {
    if (tipo === "producto") {
      formulario.elements["iva_porcentaje"].value = "10";
      formulario.elements["activo"].value = "1";
      formulario.elements["destacado"].value = "0";
      formulario.elements["orden"].value = "0";
    }

    if (tipo === "categoria") {
      formulario.elements["activa"].value = "1";
      formulario.elements["orden"].value = "0";
    }

    if (tipo === "ingrediente") {
      formulario.elements["precio_extra"].value = "0";
      formulario.elements["activo"].value = "1";
    }

    if (tipo === "oferta") {
      formulario.elements["tipo"].value = "descuento";
      formulario.elements["ambito"].value = "producto";
      formulario.elements["cantidad_minima"].value = "1";
      formulario.elements["importe_minimo"].value = "0";
      formulario.elements["activa"].value = "1";
      formulario.elements["fecha_inicio"].value = this.aDatetimeLocal(
        new Date().toISOString(),
      );
    }
  }

  rellenarFormulario(formulario, datos) {
    Object.entries(datos).forEach(([clave, valor]) => {
      const campo = formulario.elements[clave];

      if (!campo) {
        return;
      }

      if (campo.type === "datetime-local") {
        campo.value = this.aDatetimeLocal(valor);
      } else {
        campo.value = valor === null || valor === undefined ? "" : valor;
      }
    });
  }

  cerrarFormulario(tipo) {
    const panel = document.getElementById("panel-" + tipo);
    const formulario = document.getElementById("form-" + tipo);

    if (formulario) {
      this.borrarBorrador(tipo, formulario);
    }

    if (panel) {
      panel.hidden = true;
    }
  }

  async guardar(tipo, formulario) {
    const datos = Object.fromEntries(new FormData(formulario).entries());
    const id = datos.id;
    delete datos.id;

    if (tipo === "oferta") {
      datos.fecha_inicio =
        this.aMysqlDatetime(datos.fecha_inicio) ||
        this.aMysqlDatetime(new Date().toISOString());
      datos.fecha_fin = this.aMysqlDatetime(datos.fecha_fin);
    }

    const recurso = this.recursoDe(tipo);

    try {
      if (id) {
        await this.api.put(recurso, datos, { id });
      } else {
        await this.api.post(recurso, datos);
      }

      this.avisar("Cambios guardados correctamente.");
      this.cerrarFormulario(tipo);

      if (tipo === "categoria") {
        await this.cargarCategorias();
      }

      await this.recargarVista();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  // cambiar estado oferta para el boton de activar/desactivar en la tabla de ofertas
  async cambiarEstadoOferta(id, activa) {
    try {
      await this.api.put("ofertas", { activa }, { id });

      this.avisar(activa ? "Oferta activada." : "Oferta desactivada.");

      await this.cargarOfertas();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  async eliminar(tipo, id) {
    if (!window.confirm("¿Seguro que quieres desactivar este registro?")) {
      return;
    }

    try {
      await this.api.borrar(this.recursoDe(tipo), { id });
      this.avisar("Registro desactivado.");
      this.usuariosTodos = [];
      await this.recargarVista();
    } catch (error) {
      this.avisar(error.message, true);
    }
  }

  recursoDe(tipo) {
    const recursos = {
      producto: "productos",
      categoria: "categorias",
      ingrediente: "ingredientes",
      oferta: "ofertas",
      usuario: "usuarios",
    };

    return recursos[tipo] || tipo;
  }

  // ---------------------------------------------------------------
  // Utilidades
  // ---------------------------------------------------------------

  leerFiltros(idFormulario) {
    const formulario = document.getElementById(idFormulario);

    if (!formulario) {
      return {};
    }

    return Object.fromEntries(new FormData(formulario).entries());
  }

  guardarFiltros(formulario) {
    const datos = Object.fromEntries(new FormData(formulario).entries());
    this.almacen.guardar("filtros." + formulario.getAttribute("id"), datos);
  }

  restaurarFiltros() {
    document.querySelectorAll("form.admin-filtros").forEach((formulario) => {
      const guardados = this.almacen.leer(
        "filtros." + formulario.getAttribute("id"),
        null,
      );

      if (!guardados) {
        return;
      }

      Object.entries(guardados).forEach(([clave, valor]) => {
        const campo = formulario.elements[clave];

        if (campo && valor !== null && valor !== undefined) {
          campo.value = valor;
        }
      });
    });
  }

  claveBorrador(tipo, formulario) {
    const id = formulario.elements["id"] ? formulario.elements["id"].value : "";
    return "borrador." + tipo + "." + (id === "" ? "nuevo" : id);
  }

  guardarBorrador(tipo, formulario) {
    const datos = Object.fromEntries(new FormData(formulario).entries());
    this.almacen.guardar(this.claveBorrador(tipo, formulario), datos, false);
  }

  restaurarBorrador(tipo, formulario) {
    const datos = this.almacen.leer(
      this.claveBorrador(tipo, formulario),
      null,
      false,
    );

    if (!datos) {
      return false;
    }

    Object.entries(datos).forEach(([clave, valor]) => {
      const campo = formulario.elements[clave];

      if (campo && valor !== null && valor !== undefined) {
        campo.value = valor;
      }
    });

    return true;
  }

  borrarBorrador(tipo, formulario) {
    this.almacen.borrar(this.claveBorrador(tipo, formulario), false);
  }

  opciones(lista, actual) {
    return lista
      .map((valor) => {
        const seleccionado =
          String(valor) === String(actual) ? " selected" : "";
        return (
          '<option value="' +
          this.escapar(valor) +
          '"' +
          seleccionado +
          ">" +
          this.escapar(valor) +
          "</option>"
        );
      })
      .join("");
  }

  aDatetimeLocal(valor) {
    if (!valor) {
      return "";
    }

    return String(valor).replace(" ", "T").slice(0, 16);
  }

  aMysqlDatetime(valor) {
    if (!valor) {
      return "";
    }

    const texto = String(valor).replace("T", " ");
    return texto.length === 16 ? texto + ":00" : texto;
  }

  formatearPrecio(valor) {
    return (
      Number(valor || 0)
        .toFixed(2)
        .replace(".", ",") + " €"
    );
  }

  formatearFecha(valor) {
    if (!valor) {
      return "—";
    }

    const fecha = new Date(String(valor).replace(" ", "T"));

    if (Number.isNaN(fecha.getTime())) {
      return String(valor);
    }

    return fecha.toLocaleString("es-ES", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  texto(id, valor) {
    const elemento = document.getElementById(id);

    if (elemento) {
      elemento.textContent = valor;
    }
  }

  escapar(valor) {
    return String(valor === null || valor === undefined ? "" : valor).replace(
      /[&<>"']/g,
      (caracter) => {
        const mapa = {
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        };
        return mapa[caracter];
      },
    );
  }

  avisar(mensaje, error = false) {
    if (!this.panel.isConnected) {
      return;
    }

    const caja = this.panel.querySelector("#admin-aviso");
    caja.textContent = mensaje;
    caja.className = "alert " + (error ? "alert-danger" : "alert-warning");
  }
}

class SesionAdmin {
  constructor(contenido) {
    this.contenido = contenido;
    this.url = contenido.dataset.url;
    this.api = new Api(this.url);
    this.almacen = new Almacen();
    this.acceso = document.getElementById("acceso-admin");
    this.formulario = document.getElementById("form-login-admin");
    this.aviso = document.getElementById("aviso-acceso-admin");
    this.plantilla = document.getElementById("plantilla-admin");
    this.peticionesPanel = null;
  }

  async iniciar() {
    this.formulario.addEventListener("submit", (evento) => {
      evento.preventDefault();
      this.entrar();
    });

    try {
      const { usuario } = await this.api.get("sesion");
      this.mostrarPanel(usuario);
    } catch (error) {
      const sesionAnterior = this.almacen.leer("sesion", null, false);
      const sinSesionAnterior = error.estado === 401 && !sesionAnterior;
      this.mostrarAcceso(sinSesionAnterior ? "" : error.message);
    }
  }

  async entrar() {
    const boton = this.formulario.querySelector('button[type="submit"]');
    if (boton.disabled) {
      return;
    }

    boton.disabled = true;
    const datos = new FormData(this.formulario);

    try {
      const { usuario } = await this.api.post("loginAdmin", {
        email: datos.get("email"),
        password: datos.get("password"),
      });
      this.mostrarPanel(usuario);
    } catch (error) {
      this.mostrarAcceso(error.message);
    } finally {
      this.formulario.elements.password.value = "";
      boton.disabled = false;
    }
  }

  mostrarPanel(usuario) {
    this.almacen.guardar("sesion", usuario, false);
    this.formulario.reset();
    this.acceso.hidden = true;
    this.contenido.replaceChildren(this.plantilla.content.cloneNode(true));

    const panel = this.contenido.firstElementChild;
    panel.querySelector("#nombre-admin").textContent = usuario.nombre;
    panel.querySelector("#titulo-panel-admin").focus();

    this.peticionesPanel = new AbortController();
    const apiPanel = new Api(this.url, {
      signal: this.peticionesPanel.signal,
      sinPermiso: (mensaje) => this.mostrarAcceso(mensaje),
    });
    const app = new AdminApp(panel, apiPanel, this.almacen);
    const boton = panel.querySelector("#cerrar-sesion-admin");
    boton.addEventListener("click", () => this.salir(boton, app));
    app.iniciar();
  }

  mostrarAcceso(mensaje = "") {
    this.peticionesPanel?.abort();
    this.peticionesPanel = null;
    this.contenido.replaceChildren();
    this.almacen.borrar("sesion", false);
    this.aviso.textContent = mensaje;
    this.aviso.hidden = mensaje === "";
    this.acceso.hidden = false;
    this.formulario.hidden = false;
    this.formulario.elements.email.focus();
  }

  async salir(boton, app) {
    boton.disabled = true;
    try {
      await this.api.post("logoutAdmin", {});
      this.mostrarAcceso();
    } catch (error) {
      app.avisar(error.message, true);
    } finally {
      boton.disabled = false;
    }
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const contenido = document.getElementById("contenido-admin");
  if (contenido) {
    new SesionAdmin(contenido).iniciar();
  }
});
