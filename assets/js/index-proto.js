const planteles = [
  {
    nombre: "Instituto Tecnológico Norte (Unidad Zacatenco)",
    categoria: "Ingeniería y Computación",
    plazas: 14,
    direccion: "Av. Juan de Dios Bátiz s/n, Gustavo A. Madero, CDMX",
    x: 375,
    y: 72
  },
  {
    nombre: "Colegio de Ciencias San Ángel",
    categoria: "Ciencias Exactas",
    plazas: 9,
    direccion: "Av. Insurgentes Sur 2410, Álvaro Obregón, CDMX",
    x: 298,
    y: 325
  },
  {
    nombre: "Instituto Pedagógico Minerva",
    categoria: "Idiomas",
    plazas: 6,
    direccion: "Blvd. Manuel Ávila Camacho 420, Naucalpan, Edo. Méx.",
    x: 158,
    y: 132
  },
  {
    nombre: "Centro Universitario Del Valle",
    categoria: "Humanidades",
    plazas: 8,
    direccion: "Av. División del Norte 915, Benito Juárez, CDMX",
    x: 345,
    y: 225
  }
];

let activeIndex = 0;
let zoomLevel = 1;

const markersLayer = document.getElementById("map-markers-layer");
const viewportGroup = document.getElementById("map-viewport-group");

function selectPlantel(idx) {
  activeIndex = idx;
  const p = planteles[idx];

  document.getElementById("popup-title").textContent = p.nombre;
  document.getElementById("popup-address").textContent = p.direccion;
  document.getElementById("popup-badge").textContent = `${p.categoria} · ${p.plazas} vacantes activas`;

  document.querySelectorAll(".school-quick-item").forEach((el, i) => {
    el.classList.toggle("active", i === idx);
  });

  renderMarkers();
}

function renderMarkers() {
  markersLayer.innerHTML = "";
  planteles.forEach((p, idx) => {
    const isSelected = idx === activeIndex;
    const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
    g.setAttribute("transform", `translate(${p.x}, ${p.y})`);
    g.style.cursor = "pointer";

    if (isSelected) {
      const halo = document.createElementNS("http://www.w3.org/2000/svg", "circle");
      halo.setAttribute("r", "22");
      halo.setAttribute("fill", "#FACC15");
      halo.setAttribute("fill-opacity", "0.45");
      g.appendChild(halo);
    }

    const pin = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    pin.setAttribute("r", isSelected ? "13" : "11");
    pin.setAttribute("fill", isSelected ? "#CA8A04" : "#EAB308");
    pin.setAttribute("stroke", "#0F172A");
    pin.setAttribute("stroke-width", "2");
    g.appendChild(pin);

    const label = document.createElementNS("http://www.w3.org/2000/svg", "text");
    label.setAttribute("y", "4");
    label.setAttribute("text-anchor", "middle");
    label.setAttribute("font-size", "10");
    label.setAttribute("font-weight", "800");
    label.setAttribute("fill", isSelected ? "#FFFFFF" : "#0F172A");
    label.textContent = p.plazas;
    g.appendChild(label);

    const tag = document.createElementNS("http://www.w3.org/2000/svg", "text");
    tag.setAttribute("y", "-17");
    tag.setAttribute("text-anchor", "middle");
    tag.setAttribute("font-size", "10.5");
    tag.setAttribute("font-weight", "700");
    tag.setAttribute("fill", "#0F172A");
    tag.textContent = p.nombre.split("(")[0].trim();
    g.appendChild(tag);

    g.addEventListener("click", () => selectPlantel(idx));
    markersLayer.appendChild(g);
  });
}

document.querySelectorAll(".school-quick-item").forEach((item) => {
  item.addEventListener("click", () => {
    selectPlantel(Number(item.dataset.idx));
  });
});

function applyZoom() {
  const cx = 350;
  const cy = 195;
  const tx = cx - cx * zoomLevel;
  const ty = cy - cy * zoomLevel;
  viewportGroup.setAttribute("transform", `translate(${tx}, ${ty}) scale(${zoomLevel})`);
}

document.getElementById("zoom-in").addEventListener("click", () => {
  zoomLevel = Math.min(1.8, +(zoomLevel + 0.2).toFixed(1));
  applyZoom();
});

document.getElementById("zoom-out").addEventListener("click", () => {
  zoomLevel = Math.max(0.8, +(zoomLevel - 0.2).toFixed(1));
  applyZoom();
});

document.getElementById("zoom-reset").addEventListener("click", () => {
  zoomLevel = 1;
  applyZoom();
});

selectPlantel(0);
  
