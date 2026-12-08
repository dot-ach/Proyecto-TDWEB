function buildCampusSvg(title, subtitle, colorHex) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="600" height="330" viewBox="0 0 600 330">
    <rect width="600" height="330" fill="#FEFCE8"/>
    <rect x="0" y="245" width="600" height="85" fill="#FDE68A"/>
    <rect x="90" y="95" width="420" height="150" rx="4" fill="#FFFFFF" stroke="#CA8A04" stroke-width="2"/>
    <rect x="90" y="80" width="420" height="20" fill="${colorHex}"/>
    <rect x="125" y="122" width="55" height="38" fill="#FEF9C3" stroke="#CA8A04"/>
    <rect x="200" y="122" width="55" height="38" fill="#FEF9C3" stroke="#CA8A04"/>
    <rect x="275" y="122" width="55" height="38" fill="#FEF9C3" stroke="#CA8A04"/>
    <rect x="350" y="122" width="55" height="38" fill="#FEF9C3" stroke="#CA8A04"/>
    <rect x="425" y="122" width="55" height="38" fill="#FEF9C3" stroke="#CA8A04"/>
    <rect x="265" y="182" width="70" height="63" fill="${colorHex}"/>
    <text x="300" y="282" font-family="Segoe UI, sans-serif" font-size="16" font-weight="bold" fill="#0F172A" text-anchor="middle">${title}</text>
    <text x="300" y="304" font-family="Segoe UI, sans-serif" font-size="13" fill="#78350F" text-anchor="middle">${subtitle}</text>
  </svg>`;
  return "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(svg);
}

const datasets = [
  {
    id: 1,
    nombre: "Instituto Tecnológico Norte (Unidad Zacatenco)",
    categoria: "Ingeniería y Computación",
    modalidad: "Presencial",
    plazas: 14,
    horas: 20,
    salario: 19500,
    direccion: "Av. Juan de Dios Bátiz s/n, Gustavo A. Madero, CDMX",
    referencia: "A 400 m de Metro Politécnico · Edificio de Posgrado",
    lat: 19.5045,
    lng: -99.1469,
    mapX: 430,
    mapY: 58,
    seriePlazas: [8, 12, 10, 14, 16, 14],
    serieHoras: [16, 18, 18, 20, 22, 20],
    foto: buildCampusSvg("UNIDAD ZACATENCO", "Fotografía de fachada principal · Sede Norte", "#EAB308")
  },
  {
    id: 2,
    nombre: "Colegio de Ciencias San Ángel",
    categoria: "Ciencias Exactas",
    modalidad: "Híbrida",
    plazas: 9,
    horas: 18,
    salario: 16000,
    direccion: "Av. Insurgentes Sur 2410, Álvaro Obregón, CDMX",
    referencia: "Frente a estación Metrobús La Bombilla · Zona Sur",
    lat: 19.3142,
    lng: -99.1835,
    mapX: 345,
    mapY: 256,
    seriePlazas: [5, 7, 6, 9, 11, 9],
    serieHoras: [14, 16, 16, 18, 20, 18],
    foto: buildCampusSvg("CAMPUS SAN ÁNGEL", "Fotografía de edificio académico · Zona Sur", "#CA8A04")
  },
  {
    id: 3,
    nombre: "Instituto Pedagógico Minerva",
    categoria: "Idiomas",
    modalidad: "Presencial",
    plazas: 6,
    horas: 16,
    salario: 14500,
    direccion: "Blvd. Manuel Ávila Camacho 420, Naucalpan, Edo. Méx.",
    referencia: "A 5 min de Torres de Satélite · Zona Poniente",
    lat: 19.4839,
    lng: -99.2371,
    mapX: 185,
    mapY: 108,
    seriePlazas: [4, 5, 6, 5, 7, 6],
    serieHoras: [12, 15, 16, 15, 18, 16],
    foto: buildCampusSvg("PLANTEL MINERVA", "Fotografía de centro de idiomas · Zona Poniente", "#D97706")
  },
  {
    id: 4,
    nombre: "Centro Universitario Del Valle",
    categoria: "Humanidades",
    modalidad: "En línea",
    plazas: 8,
    horas: 18,
    salario: 17500,
    direccion: "Av. División del Norte 915, Benito Juárez, CDMX",
    referencia: "Cerca de Parque de los Venados · Sede Central",
    lat: 19.3895,
    lng: -99.1622,
    mapX: 400,
    mapY: 182,
    seriePlazas: [6, 6, 8, 9, 7, 8],
    serieHoras: [15, 16, 18, 18, 16, 18],
    foto: buildCampusSvg("SEDE DEL VALLE", "Fotografía de campus central · Benito Juárez", "#F59E0B")
  }
];

let selectedId = 1;

function renderExploreMarkers(filtered) {
  const layer = document.getElementById("explore-markers-layer");
  layer.innerHTML = "";

  filtered.forEach((d) => {
    const isSelected = d.id === selectedId;
    const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
    g.setAttribute("transform", `translate(${d.mapX}, ${d.mapY})`);
    g.style.cursor = "pointer";

    if (isSelected) {
      const halo = document.createElementNS("http://www.w3.org/2000/svg", "circle");
      halo.setAttribute("r", "22");
      halo.setAttribute("fill", "#FACC15");
      halo.setAttribute("fill-opacity", "0.5");
      g.appendChild(halo);
    }

    const pin = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    pin.setAttribute("r", isSelected ? "13" : "11");
    pin.setAttribute("fill", isSelected ? "#CA8A04" : "#EAB308");
    pin.setAttribute("stroke", "#0F172A");
    pin.setAttribute("stroke-width", "2");
    g.appendChild(pin);

    const num = document.createElementNS("http://www.w3.org/2000/svg", "text");
    num.setAttribute("y", "4");
    num.setAttribute("text-anchor", "middle");
    num.setAttribute("font-size", "10");
    num.setAttribute("font-weight", "800");
    num.setAttribute("fill", isSelected ? "#FFFFFF" : "#0F172A");
    num.textContent = d.plazas;
    g.appendChild(num);

    const title = document.createElementNS("http://www.w3.org/2000/svg", "text");
    title.setAttribute("y", "-16");
    title.setAttribute("text-anchor", "middle");
    title.setAttribute("font-size", "10.5");
    title.setAttribute("font-weight", "700");
    title.setAttribute("fill", "#0F172A");
    title.textContent = d.nombre.split("(")[0].trim();
    g.appendChild(title);

    g.addEventListener("click", () => {
      renderAnalytics(d);
      highlightRow(d.id);
      renderExploreMarkers(filtered);
    });

    layer.appendChild(g);
  });
}

function renderAnalytics(item) {
  selectedId = item.id;
  document.getElementById("explore-map-status").innerHTML = `Sede seleccionada: <strong>${item.nombre}</strong> (${item.plazas} plazas)`;
  document.getElementById("ref-photo").src = item.foto;
  document.getElementById("ref-category").textContent = item.categoria;
  document.getElementById("ref-name").textContent = item.nombre;
  document.getElementById("ref-address").textContent = item.direccion;
  document.getElementById("ref-reference").textContent = "Referencia: " + item.referencia;
  document.getElementById("ref-coords").textContent = `${item.lat.toFixed(4)}° N, ${item.lng.toFixed(4)}° W`;

  const metric = document.getElementById("chart-metric").value;
  const values = metric === "plazas" ? item.seriePlazas : item.serieHoras;
  const maxVal = metric === "plazas" ? 20 : 28;
  const unitText = metric === "plazas"
    ? "Unidad: Plazas docentes publicadas (vacantes)"
    : "Unidad: Horas-Semana-Mes (HSM promedio)";

  document.getElementById("chart-unit-label").textContent = unitText;
  document.getElementById("chart-legend-cat").textContent = `Categoría: ${item.categoria}`;

  const yLabels = [maxVal, Math.round(maxVal * 0.75), Math.round(maxVal * 0.5), Math.round(maxVal * 0.25), 0];
  document.getElementById("chart-y-axis").innerHTML = yLabels.map((v) => `<span>${v}</span>`).join("");

  const barsHtml = values.map((val) => {
    const pct = Math.min(100, Math.round((val / maxVal) * 100));
    return `
      <div class="bar-col">
        <span class="bar-val">${val}</span>
        <div class="bar-fill" style="height: ${pct}%;"></div>
      </div>
    `;
  }).join("");

  document.getElementById("chart-bars").innerHTML = barsHtml;
}

function updateView() {
  const q = document.getElementById("filter-text").value.trim().toLowerCase();
  const cat = document.getElementById("filter-category").value;
  const mod = document.getElementById("filter-modality").value;

  const filtered = datasets.filter((d) => {
    const matchText = !q || d.nombre.toLowerCase().includes(q) || d.categoria.toLowerCase().includes(q);
    const matchCat = cat === "todas" || d.categoria === cat;
    const matchMod = mod === "todas" || d.modalidad === mod;
    return matchText && matchCat && matchMod;
  });

  document.getElementById("map-count-badge").textContent = `${filtered.length} ubicaciones visibles`;

  const tbody = document.getElementById("summary-tbody");
  if (filtered.length === 0) {
    renderExploreMarkers([]);
    document.getElementById("explore-map-status").textContent = "Sin sedes visibles con los filtros actuales.";
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 1.5rem;">No se encontraron registros con los filtros seleccionados.</td></tr>`;
    document.getElementById("total-plazas").textContent = "0 plazas";
    document.getElementById("avg-horas").textContent = "0 hrs/sem";
    document.getElementById("avg-salario").textContent = "$0 MXN";
    return;
  }

  if (!filtered.some((d) => d.id === selectedId)) {
    selectedId = filtered[0].id;
  }

  tbody.innerHTML = filtered.map((d) => `
    <tr data-id="${d.id}" class="${d.id === selectedId ? "selected-row" : ""}">
      <td><strong>${d.nombre}</strong></td>
      <td><span class="badge">${d.categoria}</span></td>
      <td>${d.modalidad}</td>
      <td>${d.plazas} plazas</td>
      <td>${d.horas} hrs/sem</td>
      <td>$${d.salario.toLocaleString("es-MX")} MXN</td>
      <td><button type="button" class="btn btn-outline btn-sm">Ver gráfica</button></td>
    </tr>
  `).join("");

  const sumPlazas = filtered.reduce((acc, d) => acc + d.plazas, 0);
  const avgHoras = (filtered.reduce((acc, d) => acc + d.horas, 0) / filtered.length).toFixed(1);
  const avgSalario = Math.round(filtered.reduce((acc, d) => acc + d.salario, 0) / filtered.length);

  document.getElementById("total-plazas").textContent = `${sumPlazas} plazas`;
  document.getElementById("avg-horas").textContent = `${avgHoras} hrs/sem`;
  document.getElementById("avg-salario").textContent = `$${avgSalario.toLocaleString("es-MX")} MXN`;

  tbody.querySelectorAll("tr").forEach((row) => {
    row.addEventListener("click", () => {
      const id = Number(row.dataset.id);
      const item = datasets.find((x) => x.id === id);
      if (item) {
        renderAnalytics(item);
        highlightRow(id);
        renderExploreMarkers(filtered);
      }
    });
  });

  const currentItem = filtered.find((d) => d.id === selectedId) || filtered[0];
  renderAnalytics(currentItem);
  renderExploreMarkers(filtered);
}

function highlightRow(id) {
  document.querySelectorAll("#summary-tbody tr").forEach((tr) => {
    tr.classList.toggle("selected-row", Number(tr.dataset.id) === id);
  });
}

document.getElementById("filter-text").addEventListener("input", updateView);
document.getElementById("filter-category").addEventListener("change", updateView);
document.getElementById("filter-modality").addEventListener("change", updateView);
document.getElementById("chart-metric").addEventListener("change", updateView);

document.getElementById("btn-reset").addEventListener("click", () => {
  document.getElementById("filter-text").value = "";
  document.getElementById("filter-category").value = "todas";
  document.getElementById("filter-modality").value = "todas";
  document.getElementById("chart-metric").value = "plazas";
  updateView();
});

const params = new URLSearchParams(window.location.search);
if (params.get("q")) document.getElementById("filter-text").value = params.get("q");
if (params.get("categoria")) document.getElementById("filter-category").value = params.get("categoria");
if (params.get("modalidad")) document.getElementById("filter-modality").value = params.get("modalidad");

updateView();
  
