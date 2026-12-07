/**
 * Script mínimo para interacciones puntuales del mapa SVG:
 * - Controles de zoom (+, -, 1:1) en el mapa general
 * - Selección de marcador para actualizar tarjeta emergente o navegar a ?sede_id=...
 * - Confirmación puntual antes de eliminar registros
 */
(function () {
  "use strict";

  const viewportGroup = document.getElementById("map-viewport-group");
  const zoomInBtn = document.getElementById("zoom-in");
  const zoomOutBtn = document.getElementById("zoom-out");
  const zoomResetBtn = document.getElementById("zoom-reset");

  if (viewportGroup && zoomInBtn && zoomOutBtn && zoomResetBtn) {
    let zoomLevel = 1;
    const applyZoom = () => {
      const cx = 350;
      const cy = 195;
      const tx = cx - cx * zoomLevel;
      const ty = cy - cy * zoomLevel;
      viewportGroup.setAttribute("transform", `translate(${tx}, ${ty}) scale(${zoomLevel})`);
    };

    zoomInBtn.addEventListener("click", () => {
      zoomLevel = Math.min(1.8, +(zoomLevel + 0.2).toFixed(1));
      applyZoom();
    });

    zoomOutBtn.addEventListener("click", () => {
      zoomLevel = Math.max(0.8, +(zoomLevel - 0.2).toFixed(1));
      applyZoom();
    });

    zoomResetBtn.addEventListener("click", () => {
      zoomLevel = 1;
      applyZoom();
    });
  }

  // Tarjeta emergente en index.php al hacer clic en marcadores o lista lateral
  const popupTitle = document.getElementById("popup-title");
  const popupAddress = document.getElementById("popup-address");
  const popupBadge = document.getElementById("popup-badge");
  const popupLink = document.getElementById("popup-link");

  if (popupTitle && popupAddress && popupBadge && popupLink) {
    const quickItems = document.querySelectorAll("[data-sede-id]");
    quickItems.forEach((el) => {
      el.addEventListener("click", (ev) => {
        if (el.tagName === "A" && !el.classList.contains("js-preview-only")) {
          return;
        }
        ev.preventDefault();
        const id = el.dataset.sedeId || "";
        popupTitle.textContent = el.dataset.nombre || "";
        popupAddress.textContent = el.dataset.direccion || "";
        popupBadge.textContent = el.dataset.resumen || "";
        popupLink.href = "explorar.php?sede_id=" + encodeURIComponent(id);

        document.querySelectorAll(".school-quick-item").forEach((item) => {
          item.classList.toggle("active", item.dataset.sedeId === id);
        });
      });
    });
  }

  // Confirmación mínima para eliminación
  document.querySelectorAll("[data-confirm]").forEach((btn) => {
    btn.addEventListener("click", (ev) => {
      const msg = btn.getAttribute("data-confirm") || "¿Confirmas esta acción?";
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    });
  });
})();
