const KATEGORIE = {
  cpu: "Procesory (CPU)",
  gpu: "Grafické karty (GPU)",
  ram: "Operační paměti (RAM)",
  ssd: "SSD disky",
  motherboard: "Základní desky",
  psu: "Napájecí zdroje",
  case: "Počítačové skříně",
  cooler: "Chladiče CPU"
};

const BARVY = {
  cpu: "#e4572e",
  gpu: "#76b900",
  ram: "#8b5cf6",
  ssd: "#0ea5a4",
  motherboard: "#f59e0b",
  psu: "#64748b",
  case: "#475569",
  cooler: "#0284c7"
};

function formatujCenu(castka) {
  return `${castka.toLocaleString("cs-CZ")} Kč`;
}

function bezpecnyText(text) {
  return String(text)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
}

function ikonaKategorie(typ) {
  const barva = BARVY[typ] || "#888";
  const vypln = `fill="${barva}" fill-opacity=".15"`;
  let vnitrniSvg = "";

  if (typ === "cpu") {
    vnitrniSvg = `<rect x="34" y="14" width="52" height="52" rx="6" ${vypln}/><rect x="46" y="26" width="28" height="28" rx="3"/>`;
    for (let i = 0; i < 4; i++) {
      vnitrniSvg += `<path d="M${44 + i * 11} 14V8M${44 + i * 11} 66v6M34 ${24 + i * 11}h-6M86 ${24 + i * 11}h6"/>`;
    }
  } else if (typ === "gpu") {
    vnitrniSvg = `<rect x="8" y="22" width="104" height="44" rx="6" ${vypln}/><circle cx="40" cy="44" r="14"/><circle cx="80" cy="44" r="14"/><circle cx="40" cy="44" r="3"/><circle cx="80" cy="44" r="3"/><path d="M14 66v8h40"/>`;
  } else if (typ === "ram") {
    vnitrniSvg = `<rect x="8" y="30" width="104" height="30" rx="3" ${vypln}/>`;
    for (let i = 0; i < 4; i++) {
      vnitrniSvg += `<rect x="${16 + i * 20}" y="36" width="14" height="14" rx="2"/>`;
    }
    vnitrniSvg += `<path d="M8 64v6h42M60 64v6h52"/>`;
  } else if (typ === "ssd") {
    vnitrniSvg = `<rect x="12" y="28" width="96" height="34" rx="4" ${vypln}/><rect x="20" y="36" width="26" height="18" rx="2"/><rect x="54" y="36" width="14" height="18" rx="2"/><path d="M100 28v34M108 40h4M108 50h4"/>`;
  } else if (typ === "motherboard") {
    vnitrniSvg = `<rect x="26" y="8" width="68" height="74" rx="4" ${vypln}/><rect x="36" y="18" width="24" height="24" rx="3"/><path d="M70 16v28M78 16v28M86 16v28M36 54h50M36 62h50M36 70h50"/>`;
  } else if (typ === "psu") {
    vnitrniSvg = `<rect x="18" y="16" width="84" height="58" rx="6" ${vypln}/><circle cx="52" cy="45" r="19"/><path d="M52 26v38M33 45h38M39 32l26 26M65 32L39 58M82 30h12M82 40h12M82 50h12"/>`;
  } else if (typ === "case") {
    vnitrniSvg = `<rect x="30" y="6" width="60" height="78" rx="5" ${vypln}/><rect x="38" y="14" width="36" height="46" rx="3"/><circle cx="56" cy="34" r="9"/><path d="M40 70h22M80 14v60"/>`;
  } else {
    vnitrniSvg = `<rect x="30" y="8" width="60" height="74" rx="8" ${vypln}/><circle cx="60" cy="45" r="22"/><circle cx="60" cy="45" r="4"/><path d="M60 41c0-10 8-14 14-10M64 45c10 0 14 8 10 14M60 49c0 10-8 14-14 10M56 45c-10 0-14-8-10-14"/>`;
  }

  return `<svg viewBox="0 0 120 90" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="${barva}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">${vnitrniSvg}</svg>`;
}