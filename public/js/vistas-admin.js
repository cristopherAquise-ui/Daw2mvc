class VistasAdmin {
  constructor(panel, almacen) {
    this.botones = panel.querySelectorAll(".admin-tab");
    this.secciones = panel.querySelectorAll(".admin-vista");
    this.almacen = almacen;
    this.actual = "resumen";
  }

  enlazar(alCambiar) {
    this.botones.forEach((boton) => {
      boton.addEventListener("click", () => alCambiar(boton.dataset.vista));
    });
  }

  recuperar() {
    const guardada = this.almacen.leer("vista", this.actual);
    const existe = Array.from(this.botones).some(
      (boton) => boton.dataset.vista === guardada,
    );
    return existe ? guardada : this.actual;
  }

  activar(vista) {
    this.actual = vista;
    this.almacen.guardar("vista", vista);

    this.secciones.forEach((seccion) => {
      seccion.hidden = seccion.id !== "vista-" + vista;
    });

    this.botones.forEach((boton) => {
      boton.classList.toggle("activo", boton.dataset.vista === vista);
    });
  }
}
