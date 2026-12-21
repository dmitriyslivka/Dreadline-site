(() => {
  "use strict";

  const SVG = "http://www.w3.org/2000/svg";
  const $ = (id) => document.getElementById(id);
  const map = $("zoneMap");
  const stage = $("mapStage");
  const capture = $("pdaCapture");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const SIM_DURATION = 300;
  const factionNames = ["free", "military", "duty", "freedom", "mercenary", "scientists", "bandit", "monolith"];
  const factionLabel = { free: "Вільні", military: "Військові", duty: "Долг", freedom: "Свобода", mercenary: "Найманці", scientists: "Вчені", bandit: "Бандити", monolith: "Моноліт", mutants: "Мутанти" };
  const shelters = [{ x: 164, y: 414 }, { x: 404, y: 146 }, { x: 824, y: 286 }, { x: 823, y: 475 }, { x: 205, y: 151 }];
  const route = $("convoyRoute");
  const routeLength = route.getTotalLength();
  const layers = { actors: $("actors"), vehicles: $("convoyUnits"), tracers: $("tracers"), deaths: $("deathMarks"), loot: $("lootMarks"), labels: $("dynamicGroups") };
  const state = {
    seed: 0,
    rng: 1,
    time: 0,
    speed: 1,
    playing: true,
    inView: false,
    lastFrame: 0,
    raf: 0,
    actors: [],
    actionLabels: [],
    tracers: [],
    deaths: [],
    loot: [],
    anomalies: [],
    combat: null,
    convoy: null,
    helicopter: null,
    emission: null,
    eventQueue: [],
    cache: null,
    currentEvent: null,
    joined: false,
    player: { x: 338, y: 474, fromX: 338, fromY: 474, toX: 338, toY: 474, moveStart: 0, moveDuration: 0, sheltered: false, seekingShelter: false, dead: false },
    toastUntil: 0,
    nextAmbient: 8,
    anomalyPreviewTimer: 0
  };

  const playerNode = $("playerMarker");
  const baseAnomalyNode = document.querySelector(".anomaly-mark");
  const eventZone = $("eventZone");
  const eventRadius = $("eventRadius");
  const eventTag = $("eventTag");
  const emissionLayer = $("emissionLayer");
  const emissionFill = $("emissionFill");
  const emissionFront = $("emissionFront");
  const emissionFrontGlow = $("emissionFrontGlow");
  const arrows = $("frontArrows");
  const anomalyPreview = $("anomalyPreview");
  const toast = $("mapToast");
  const journal = $("journalEntries");
  const timeline = $("timeline");

  function rng() {
    state.rng = (state.rng * 1664525 + 1013904223) >>> 0;
    return state.rng / 4294967296;
  }
  const between = (a, b) => a + rng() * (b - a);
  const pick = (items) => items[Math.floor(rng() * items.length)];
  const clamp = (n, a, b) => Math.max(a, Math.min(b, n));
  const smooth = (p) => { const x = clamp(p, 0, 1); return x * x * (3 - 2 * x); };
  const approach = (value, target, amount) => value < target ? Math.min(value + amount, target) : Math.max(value - amount, target);
  const angleDelta = (from, to) => ((to - from + 540) % 360) - 180;
  const svgEl = (name, attrs = {}) => {
    const node = document.createElementNS(SVG, name);
    for (const [key, value] of Object.entries(attrs)) node.setAttribute(key, String(value));
    return node;
  };
  const formatTime = (seconds) => {
    const s = Math.max(0, Math.floor(seconds));
    return `${String(Math.floor(s / 60)).padStart(2, "0")}:${String(s % 60).padStart(2, "0")}`;
  };
  const empty = (node) => { while (node.firstChild) node.removeChild(node.firstChild); };

  function staticMapTextBounds() {
    const rootInverse = map.getScreenCTM()?.inverse();
    if (!rootInverse) return [];
    return [...map.querySelectorAll(".map-labels text, .duty-base-label")].map((node) => {
      const box = node.getBBox();
      const toMap = rootInverse.multiply(node.getScreenCTM());
      const corners = [
        [box.x, box.y], [box.x + box.width, box.y],
        [box.x, box.y + box.height], [box.x + box.width, box.y + box.height]
      ].map(([x, y]) => new DOMPoint(x, y).matrixTransform(toMap));
      const xs = corners.map((point) => point.x);
      const ys = corners.map((point) => point.y);
      return { x: Math.min(...xs), y: Math.min(...ys), width: Math.max(...xs) - Math.min(...xs), height: Math.max(...ys) - Math.min(...ys) };
    });
  }

  function log(message, kind = "") {
    const li = document.createElement("li");
    if (kind) li.classList.add(kind);
    const time = document.createElement("time");
    time.textContent = formatTime(state.time);
    const text = document.createElement("span");
    text.className = "journal-text";
    text.textContent = message;
    li.append(time, text);
    journal.prepend(li);
    while (journal.children.length > 9) journal.lastElementChild.remove();
  }

  function announce(message, danger = false, duration = 2.8) {
    toast.textContent = message;
    toast.classList.toggle("is-danger", danger);
    toast.classList.add("is-visible");
    state.toastUntil = state.time + duration;
  }

  function setEvent({ code, category, title, description, risk, x, y, radius = 86, danger = false, anomaly = false, type = "observation" }) {
    state.joined = false;
    state.currentEvent = { code, type, x, y, radius };
    eventZone.setAttribute("transform", `translate(${x} ${y})`);
    eventZone.setAttribute("visibility", "visible");
    eventRadius.setAttribute("r", radius);
    eventTag.setAttribute("transform", `translate(-91 ${-radius - 27})`);
    $("eventCode").textContent = code;
    eventZone.classList.toggle("is-danger", Boolean(danger));
    eventZone.classList.toggle("is-anomaly", Boolean(anomaly));
    eventZone.classList.add("is-pulsing");
    $("eventCategory").textContent = category;
    $("eventTitle").textContent = title;
    $("eventDescription").textContent = description;
    $("eventRisk").textContent = risk;
    document.querySelector(".npc-chip").textContent = "NPC";
    $("playerState").textContent = state.joined ? "PLAYER · У ПОДІЇ" : state.player.sheltered ? "PLAYER · В УКРИТТІ" : "PLAYER · СПОСТЕРІГАЄ";
    $("lootActions").hidden = true;
    $("seekShelter").hidden = type !== "emission-warning" && type !== "emission";
  }

  function hideEventZone() {
    eventZone.setAttribute("visibility", "hidden");
    eventZone.classList.remove("is-pulsing", "is-danger", "is-anomaly");
  }

  function createActor(faction, x, y, extra = {}) {
    const g = svgEl("g", { class: `actor ${faction}`, tabindex: "-1", role: "img", "aria-label": `${extra.kind === "player" ? "PLAYER" : "NPC"} · ${factionLabel[faction] || "Персонаж"}` });
    if (faction === "mutants") {
      g.append(svgEl("circle", { class: "actor-halo", r: 7.2 }), svgEl("path", { class: "mutant-silhouette", d: "M-5-2 Q-3-6 1-4 L5-1 4 2 1 3 -1 6 -3 5 -2 2 -6 1 Z M3-3 L6-5 M4 3 L7 5" }));
    } else {
      g.append(svgEl("circle", { class: "actor-halo", r: 5.2 }), svgEl("circle", { class: "actor-dot", r: 3.1 }), svgEl("circle", { class: "actor-core", r: 1.15 }));
    }
    const label = svgEl("text", { class: "actor-label", x: 7, y: -6, visibility: "hidden" });
    label.textContent = "NPC";
    g.append(label);
    layers.actors.append(g);
    const a = {
      id: extra.id || `npc-${state.actors.length + 1}`,
      faction,
      x,
      y,
      fromX: x,
      fromY: y,
      toX: x,
      toY: y,
      moveStart: 0,
      moveDuration: 0,
      nextWander: between(3, 10),
      alive: true,
      sheltered: false,
      role: extra.role || "npc",
      node: g,
      label,
      deathAt: null,
      target: null,
      motionMode: "idle",
      motionComplete: true,
      goal: null,
      route: null,
      routeIndex: 0,
      routeLoop: false,
      routeFinished: false,
      routeStart: 0,
      vx: 0,
      vy: 0,
      heading: between(-180, 180),
      maxSpeed: between(13, 21),
      acceleration: between(24, 34),
      braking: between(32, 44),
      phase: between(0, Math.PI * 2)
    };
    state.actors.push(a);
    return a;
  }

  function actorPosition(actor, at = state.time) {
    if (actor.motionMode === "idle" || actor.motionMode === "goal" || actor.motionMode === "route") return { x: actor.x, y: actor.y };
    if (!actor.moveDuration || at >= actor.moveStart + actor.moveDuration) return { x: actor.toX, y: actor.toY };
    const p = smooth((at - actor.moveStart) / actor.moveDuration);
    return { x: actor.fromX + (actor.toX - actor.fromX) * p, y: actor.fromY + (actor.toY - actor.fromY) * p };
  }

  function moveActor(actor, x, y, duration = between(3.5, 8.5)) {
    if (!actor || !actor.alive) return;
    const pos = actorPosition(actor);
    actor.x = pos.x; actor.y = pos.y;
    actor.fromX = pos.x; actor.fromY = pos.y;
    actor.toX = clamp(x, 24, 976); actor.toY = clamp(y, 24, 538);
    const distance = Math.hypot(actor.toX - actor.x, actor.toY - actor.y);
    actor.goal = { x: actor.toX, y: actor.toY };
    actor.route = null;
    actor.routeIndex = 0;
    actor.routeFinished = false;
    actor.routeStart = state.time;
    actor.motionMode = "goal";
    actor.motionComplete = false;
    actor.moveStart = state.time;
    actor.moveDuration = Math.max(.4, duration);
    actor.maxSpeed = clamp(distance / actor.moveDuration * 1.55, 9, 48);
    actor.acceleration = clamp(actor.maxSpeed * 2.4, 22, 52);
    actor.braking = clamp(actor.maxSpeed * 2.8, 28, 64);
    if (distance > 1) actor.heading = Math.atan2(actor.toY - actor.y, actor.toX - actor.x) * 180 / Math.PI;
  }

  function setActorRoute(actor, points, { duration = 0, loop = false, delay = 0, speed = null } = {}) {
    if (!actor || !actor.alive) return;
    const routePoints = points
      .filter((point) => point && Number.isFinite(point.x) && Number.isFinite(point.y))
      .map((point) => ({ x: clamp(point.x, 24, 976), y: clamp(point.y, 24, 538) }));
    if (!routePoints.length) return;
    const current = actorPosition(actor);
    actor.x = current.x; actor.y = current.y;
    actor.fromX = current.x; actor.fromY = current.y;
    actor.route = routePoints;
    actor.routeIndex = 0;
    actor.routeLoop = loop;
    actor.routeFinished = false;
    actor.routeStart = state.time + Math.max(0, delay);
    actor.goal = null;
    actor.motionMode = "route";
    actor.motionComplete = false;
    actor.moveStart = actor.routeStart;
    const distance = routePoints.reduce((total, point, index) => {
      const previous = index === 0 ? current : routePoints[index - 1];
      return total + Math.hypot(point.x - previous.x, point.y - previous.y);
    }, 0);
    actor.maxSpeed = speed || clamp(distance / Math.max(duration, 1) * 1.22, 10, 42);
    actor.acceleration = clamp(actor.maxSpeed * 2.1, 22, 50);
    actor.braking = clamp(actor.maxSpeed * 2.7, 26, 58);
    actor.moveDuration = Math.max(.6, duration || distance / Math.max(actor.maxSpeed, 1));
    actor.toX = routePoints[routePoints.length - 1].x;
    actor.toY = routePoints[routePoints.length - 1].y;
  }

  function tickActorMotion(actor, dt) {
    if (!actor.alive || !dt || state.time < actor.routeStart) return;
    if (actor.motionMode !== "goal" && actor.motionMode !== "route") {
      actor.vx = approach(actor.vx, 0, actor.braking * dt);
      actor.vy = approach(actor.vy, 0, actor.braking * dt);
      return;
    }

    let target = actor.goal;
    if (actor.motionMode === "route") {
      target = actor.route?.[actor.routeIndex];
      if (!target) {
        actor.routeFinished = true;
        actor.motionComplete = true;
        actor.motionMode = "idle";
        actor.vx = 0; actor.vy = 0;
        return;
      }
    }

    const dx = target.x - actor.x;
    const dy = target.y - actor.y;
    const distance = Math.hypot(dx, dy);
    if (distance < 2.2) {
      actor.x = target.x; actor.y = target.y;
      if (actor.motionMode === "route" && actor.routeIndex < actor.route.length - 1) {
        actor.routeIndex += 1;
        return;
      }
      if (actor.motionMode === "route" && actor.routeLoop) {
        actor.routeIndex = 0;
        return;
      }
      actor.goal = null;
      actor.motionMode = "idle";
      actor.motionComplete = true;
      actor.routeFinished = true;
      actor.vx = 0; actor.vy = 0;
      return;
    }

    const currentSpeed = Math.hypot(actor.vx, actor.vy);
    const brakingDistance = currentSpeed * currentSpeed / Math.max(actor.braking * 2, 1);
    const desiredSpeed = distance < brakingDistance + 7
      ? Math.sqrt(Math.max(0, distance * actor.braking * 1.55))
      : actor.maxSpeed;
    const desiredVx = dx / distance * Math.min(actor.maxSpeed, desiredSpeed);
    const desiredVy = dy / distance * Math.min(actor.maxSpeed, desiredSpeed);
    const steering = 1 - Math.exp(-actor.acceleration * dt);
    actor.vx += (desiredVx - actor.vx) * steering;
    actor.vy += (desiredVy - actor.vy) * steering;
    const nextX = actor.x + actor.vx * dt;
    const nextY = actor.y + actor.vy * dt;
    actor.x = clamp(nextX, 24, 976);
    actor.y = clamp(nextY, 24, 538);
    if (currentSpeed > .7) {
      const nextHeading = Math.atan2(actor.vy, actor.vx) * 180 / Math.PI;
      actor.heading += angleDelta(actor.heading, nextHeading) * (1 - Math.exp(-9 * dt));
    }
  }

  function wanderActors() {
    if (state.time < state.nextAmbient) return;
    state.nextAmbient = state.time + between(2.4, 4.2);
    const moving = state.actors.filter((a) => a.alive && !a.sheltered && !a.target && state.time >= a.moveStart + a.moveDuration);
    for (const actor of moving) {
      if (rng() < .32) moveActor(actor, actor.x + between(-38, 38), actor.y + between(-31, 31), between(4, 9));
    }
  }

  function addActionLabel(x, y, text, kind = "", duration = 2.7, actor = null) {
    const origin = actor ? actorPosition(actor) : { x, y };
    const width = Math.max(28, text.length * 5.5);
    const staticText = staticMapTextBounds();
    const candidates = [[0, -13], [-65, -25], [65, -25], [-86, -38], [86, -38], [0, -50], [-86, 10], [86, 10], [0, -62], [-108, -24], [108, -24], [0, 24]];
    const placed = candidates.map(([dx, dy]) => ({
      x: clamp(origin.x + dx, width / 2 + 4, 996 - width / 2),
      y: clamp(origin.y - 13 + dy, 10, 552)
    })).find((point) => !state.actionLabels.some((entry) => {
      if (entry.expires <= state.time) return false;
      const horizontalOverlap = Math.abs(point.x - entry.x) < (width + entry.width) / 2 + 5;
      const verticalOverlap = Math.abs(point.y - entry.y) < 10;
      return horizontalOverlap && verticalOverlap;
    }) && !state.deaths.some((mark) => {
      const centerX = mark.labelX + mark.labelWidth / 2;
      const horizontalOverlap = Math.abs(point.x - centerX) < (width + mark.labelWidth) / 2 + 5;
      const verticalOverlap = Math.abs(point.y - (mark.labelY - 4)) < 10;
      return horizontalOverlap && verticalOverlap;
    }) && !staticText.some((box) => {
      const horizontalOverlap = point.x - width / 2 < box.x + box.width + 3 && point.x + width / 2 > box.x - 3;
      const verticalOverlap = point.y - 9 < box.y + box.height + 2 && point.y + 2 > box.y - 2;
      return horizontalOverlap && verticalOverlap;
    })) || { x: clamp(origin.x, width / 2 + 4, 996 - width / 2), y: clamp(origin.y - 80, 10, 552) };
    const label = svgEl("text", { class: `action-label ${kind}`.trim(), x: placed.x, y: placed.y, opacity: 1 });
    label.textContent = text;
    layers.labels.append(label);
    state.actionLabels.push({ node: label, x: placed.x, y: placed.y, width, born: state.time, expires: state.time + duration });
  }

  function addDeath(x, y) {
    const nearby = state.deaths.filter((mark) => Math.hypot(mark.x - x, mark.y - y) < 30).length;
    const markOffsets = [[0, 0], [-10, -10], [10, -10], [-14, 0], [14, 0], [-10, 12], [10, 12], [-20, -14], [20, -14], [0, -21]];
    const [markDx, markDy] = markOffsets[Math.min(nearby, markOffsets.length - 1)];
    const markX = clamp(x + markDx, 15, 985); const markY = clamp(y + markDy, 15, 547);
    const g = svgEl("g", { class: "death-mark", transform: `translate(${markX} ${markY})` });
    g.append(svgEl("circle", { r: 7.2 }), svgEl("path", { d: "M-2.5-2.7 L2.5 2.7 M2.5-2.7 L-2.5 2.7 M-4.5 0 H4.5" }));
    const labelWidth = 24;
    const labelOffsets = [[14, -11], [14, 0], [14, 11], [14, 22], [33, -11], [33, 0], [33, 11], [33, 22], [52, -11], [52, 0], [52, 11], [52, 22]];
    const freeLabel = labelOffsets.map(([dx, dy]) => ({ x: clamp(markX + dx, 4, 975), y: clamp(markY + dy, 9, 554) })).find((point) => {
      const centerX = point.x + labelWidth / 2;
      const collidesWithDeath = state.deaths.some((mark) => Math.abs(centerX - (mark.labelX + mark.labelWidth / 2)) < labelWidth + 3 && Math.abs(point.y - mark.labelY) < 10);
      const collidesWithAction = state.actionLabels.some((entry) => entry.expires > state.time && Math.abs(centerX - entry.x) < (labelWidth + entry.width) / 2 + 4 && Math.abs((point.y - 4) - entry.y) < 10);
      return !collidesWithDeath && !collidesWithAction;
    }) || { x: clamp(markX + 14, 4, 975), y: clamp(markY + 22, 9, 554) };
    const labelX = freeLabel.x - markX; const labelY = freeLabel.y - markY;
    const t = svgEl("text", { class: "death-time", x: labelX, y: labelY });
    t.textContent = formatTime(state.time);
    const title = svgEl("title"); title.textContent = `Мітка загибелі · ${formatTime(state.time)}`;
    g.append(t, title); layers.deaths.append(g); state.deaths.push({ node: g, x, y, labelX: freeLabel.x, labelY: freeLabel.y, labelWidth });
  }

  function killActor(actor, cause = "загинув у перестрілці") {
    if (!actor || !actor.alive) return;
    const p = actorPosition(actor);
    actor.x = p.x; actor.y = p.y; actor.alive = false; actor.deathAt = state.time;
    actor.node.classList.add("dead");
    actor.node.setAttribute("aria-label", `NPC · ${factionLabel[actor.faction]} · загинув`);
    addDeath(p.x, p.y);
    addActionLabel(p.x, p.y, "УРАЖЕНИЙ", "is-alert", 2.7, actor);
    log(`${actor.faction === "mutants" ? "Мутант" : `${factionLabel[actor.faction]} · боец`} ${cause}.`, "is-alert");
  }

  function addLoot(x, y, kind = "crate") {
    const g = svgEl("g", { class: "loot-mark", transform: `translate(${x} ${y})` });
    g.append(svgEl("rect", { x: -6, y: -5, width: 12, height: 10, rx: 1 }));
    g.append(svgEl("path", { d: "M-5 0 H5 M0-4 V4" }));
    g.setAttribute("aria-label", kind === "body" ? "Місце обшуку" : "Ящик із припасами");
    layers.loot.append(g);
    const item = { node: g, x, y, kind, taken: false };
    state.loot.push(item);
    return item;
  }

  function setPlayerTarget(x, y, duration = 5.4, label = "PLAYER РУХАЄТЬСЯ") {
    const p = state.player;
    p.fromX = p.x; p.fromY = p.y; p.toX = x; p.toY = y; p.moveStart = state.time; p.moveDuration = duration;
    p.heading = Math.atan2(y - p.y, x - p.x) * 180 / Math.PI + 90;
    $("playerMarker").querySelector(".player-arrow").setAttribute("transform", `rotate(${p.heading})`);
    p.sheltered = false;
    p.seekingShelter = false;
    addActionLabel(p.x, p.y, label, "", 2.7);
    $("playerState").textContent = "PLAYER · У ДОРОЗІ";
  }

  function playerPosition(at = state.time) {
    const p = state.player;
    if (!p.moveDuration || at >= p.moveStart + p.moveDuration) return { x: p.toX, y: p.toY };
    const q = smooth((at - p.moveStart) / p.moveDuration);
    return { x: p.fromX + (p.toX - p.fromX) * q, y: p.fromY + (p.toY - p.fromY) * q };
  }

  function closestShelter(x, y) {
    return shelters.reduce((best, point) => Math.hypot(point.x - x, point.y - y) < Math.hypot(best.x - x, best.y - y) ? point : best, shelters[0]);
  }

  function shelterActor(actor, hurried = false) {
    const p = actorPosition(actor); const shelter = closestShelter(p.x, p.y);
    actor.seekingShelter = true;
    actor.target = "shelter";
    moveActor(actor, shelter.x + between(-9, 9), shelter.y + between(-7, 7), hurried ? between(7, 15) : between(10, 20));
    if (rng() < .48) addActionLabel(p.x, p.y, pick(["ДО УКРИТТЯ", "ШВИДШЕ!", "В УКРИТТЯ"]), "is-alert", 2.7, actor);
  }

  function showAnomalyPreview(x, y) {
    const box = stage.getBoundingClientRect();
    anomalyPreview.hidden = false;
    anomalyPreview.style.left = `${clamp(x + 14, 5, box.width - 195)}px`;
    anomalyPreview.style.top = `${clamp(y - 72, 5, box.height - 70)}px`;
  }
  function bindAnomaly(node) {
    const preview = (event) => {
      const r = stage.getBoundingClientRect();
      let x, y;
      if (event && Number.isFinite(event.clientX) && event.clientX) { x = event.clientX - r.left; y = event.clientY - r.top; }
      else {
        const p = map.createSVGPoint(); p.x = 0; p.y = 0;
        const ctm = node.getScreenCTM();
        if (ctm) { const screen = p.matrixTransform(ctm); x = screen.x - r.left; y = screen.y - r.top; }
        else { x = r.width / 2; y = r.height / 2; }
      }
      showAnomalyPreview(x, y);
    };
    node.addEventListener("pointerenter", preview);
    node.addEventListener("pointermove", preview);
    node.addEventListener("pointerleave", () => { anomalyPreview.hidden = true; });
    node.addEventListener("focus", preview);
    node.addEventListener("blur", () => { anomalyPreview.hidden = true; });
    node.addEventListener("click", (event) => {
      event.stopPropagation();
      const box = node.transform.baseVal.consolidate()?.matrix;
      const x = box?.e ?? 295; const y = box?.f ?? 352;
      setEvent({ code: "ANOMALY / GRAVITY-04", category: "НЕСТАБІЛЬНА АНОМАЛІЯ", title: "Поле змінюється разом із Зоною", description: "Точка на КПК позначає нестабільний сектор. Наближайтеся лише після перевірки детектором; демонстраційна мініатюра не є телеметрією сервера.", risk: "СКАНЕР: СИГНАЛ ПЛАВАЕТ", x, y, radius: 54, anomaly: true, type: "anomaly" });
      log("КПК оновив знімок аномального поля.");
    });
  }

  function addAnomaly(x, y, radius = 31) {
    const g = svgEl("g", { class: "anomaly-mark", transform: `translate(${x} ${y})`, tabindex: "0", role: "button", "aria-label": "Аномальне поле: відкрити мініатюру та відомості" });
    g.append(svgEl("circle", { r: radius, class: "anomaly-ring" }), svgEl("circle", { r: radius * .63, class: "anomaly-ring anomaly-ring-inner" }), svgEl("path", { d: "M0-13 C9-13 11-3 4 1 C-4 5 5 13 11 6 M-2-9 C-9-4-6 2 0 3 C7 5 5 12-1 14", class: "anomaly-swirl" }));
    $("staticMapMarks").append(g);
    bindAnomaly(g);
    return { node: g, x, y, nextChange: state.time + between(15, 28), visible: true };
  }

  function updateAnomalies() {
    for (const anomaly of state.anomalies) {
      if (state.time < anomaly.nextChange) continue;
      anomaly.visible = !anomaly.visible;
      anomaly.node.classList.toggle("is-dormant", !anomaly.visible);
      if (anomaly.visible) anomaly.nextChange = state.time + between(19, 34);
      else anomaly.nextChange = state.time + between(8, 17);
      if (!anomaly.visible && !anomalyPreview.hidden) anomalyPreview.hidden = true;
      if (anomaly.visible && rng() < .58) log("Аномальний сигнал з'явився в сусідньому секторі.");
    }
  }

  function makeVehicle(type, index) {
    const g = svgEl("g", { class: `vehicle ${type}`, visibility: "hidden", "aria-label": index === 0 ? "Головна машина конвою, вигляд згори" : "Машина конвою, вигляд згори" });
    g.append(svgEl("rect", { class: "vehicle-wheel", x: -11, y: -7, width: 22, height: 2.5, rx: 1 }), svgEl("rect", { class: "vehicle-wheel", x: -11, y: 4.5, width: 22, height: 2.5, rx: 1 }));
    if (type === "truck") {
      g.append(svgEl("rect", { class: "vehicle-body", x: -10, y: -5.5, width: 20, height: 11, rx: 2 }), svgEl("rect", { class: "vehicle-cargo", x: -2, y: -4.1, width: 10, height: 8.2, rx: 1 }), svgEl("path", { class: "vehicle-glass", d: "M7-3.5 H9.3 V3.5 H7 Z" }));
    } else {
      g.append(svgEl("path", { class: "vehicle-body", d: "M-10-4 L-6-6 H6 L10-3.5 V3.5 L6 6 H-6 L-10 4 Z" }), svgEl("rect", { class: "vehicle-glass", x: 1, y: -3.4, width: 5, height: 6.8, rx: 1 }));
    }
    g.append(svgEl("circle", { class: "vehicle-light", cx: 10, cy: -3.2, r: 1 }), svgEl("circle", { class: "vehicle-light", cx: 10, cy: 3.2, r: 1 }));
    layers.vehicles.append(g);
    return g;
  }

  function startConvoy(manual = false) {
    if (state.convoy && !state.convoy.finished) {
      announce("Конвой уже рухається картою.");
      return;
    }
    const ambush = rng() < .39;
    const unitTypes = ["humvee", "truck", "truck", "humvee"];
    const nodes = unitTypes.map(makeVehicle);
    state.convoy = {
      start: state.time,
      duration: 25,
      progress: 0,
      speed: 0,
      acceleration: .11,
      ambush,
      ambushStarted: false,
      finished: false,
      nodes,
      ambushAt: .49,
      defenders: [],
      attackers: [],
      manual
    };
    route.classList.add("is-active");
    setEvent({ code: "CONVOY / ROUTE-06", category: "РУХ · NPC", title: "Конвой перетинає сектор", description: "Сверху видна колонна: бронемашина, два грузовика и замыкающий HMMWV. Иногда маршрут проходит спокойно; иногда колонна попадает в засаду.", risk: ambush ? "РИСК ЗАСАДЫ · СРЕДНИЙ" : "МАРШРУТ · ПРОХОДИТ СПОКОЙНО", x: 300, y: 252, radius: 71, type: "convoy" });
    log("На маршрут вышла колонна: HMMWV · грузовик · грузовик · HMMWV.");
    if (manual) announce("Конвой з'явився на карті. Стежте за дорогою.");
  }

  function convoyPoint(progress) {
    const l = clamp(progress, 0, 1) * routeLength;
    const p = route.getPointAtLength(l);
    const before = route.getPointAtLength(Math.max(0, l - 2));
    const after = route.getPointAtLength(Math.min(routeLength, l + 2));
    return { x: p.x, y: p.y, angle: Math.atan2(after.y - before.y, after.x - before.x) * 180 / Math.PI };
  }

  function spawnGroup(faction, count, cx, cy, spread = 21) {
    const group = [];
    for (let i = 0; i < count; i++) {
      const actor = createActor(faction, cx + between(-spread, spread), cy + between(-spread, spread));
      actor.nextWander = Infinity;
      group.push(actor);
    }
    return group;
  }

  function startAmbush(convoy) {
    if (convoy.ambushStarted || convoy.finished) return;
    convoy.ambushStarted = true;
    convoy.stoppedAt = state.time;
    convoy.ambushAt = convoy.progress;
    const center = convoyPoint(convoy.progress);
    const x = center.x; const y = center.y;
    convoy.defenders = spawnGroup("military", 3, x + 14, y + 20, 17);
    convoy.attackers = spawnGroup("bandit", 3, x - 22, y - 22, 17);
    [...convoy.defenders, ...convoy.attackers].forEach((actor) => { actor.target = "combat"; });
    setEvent({ code: "AMBUSH / ROAD-06", category: "КОНВОЙ · ЗАСІДКА", title: "Колону перехопили біля дороги", description: "Нападники відкрили вогонь із узбіччя. Водії зупинилися; охорона намагається втримати машини, поки частина людей шукає укриття.", risk: "БОЙ · ИСХОД НЕ ПРЕДРЕШЁН", x, y, radius: 78, danger: true, type: "ambush" });
    announce("Засідка! Колона зупинилася.", true);
    log("Засада на трассе: NPC вступили в бой с охраной конвоя.", "is-alert");
    for (const actor of convoy.attackers) addActionLabel(actor.x, actor.y, "ОГОНЬ!", "is-alert", 2.5, actor);
    for (const actor of convoy.defenders) addActionLabel(actor.x, actor.y, "ЗА МАШИНУ!", "is-alert", 2.5, actor);
    state.combat = { teams: [convoy.attackers, convoy.defenders], nextShot: state.time + .7, endsAt: state.time + 9.5, context: "ambush", convoy };
  }

  function startFirefight() {
    if (state.combat) return;
    const x = between(360, 550); const y = between(240, 390);
    const aFaction = pick(["duty", "military", "mercenary"]);
    const bFaction = pick(["bandit", "freedom", "monolith"]);
    const teamA = spawnGroup(aFaction, 3, x - 23, y + 9, 17);
    const teamB = spawnGroup(bFaction, 3, x + 28, y - 6, 17);
    [...teamA, ...teamB].forEach((actor) => { actor.target = "combat"; });
    setEvent({ code: `CONTACT / ${String.fromCharCode(65 + Math.floor(rng() * 6))}${Math.floor(between(1, 9))}`, category: "КОНТАКТ · ПЕРЕСТРІЛКА", title: "Групи помітили одна одну", description: "Загони зайняли позиції по різні боки дороги. Трасери показують напрямок вогню; результат залежить від влучань, укриттів і чисельності.", risk: "КОНТАКТ · ВЫСОКИЙ РИСК", x, y, radius: 83, danger: true, type: "firefight" });
    log(`Контакт: ${factionLabel[aFaction]} столкнулись с группой «${factionLabel[bFaction]}».`, "is-alert");
    for (const actor of teamA) { moveActor(actor, x - between(8, 28), y + between(-25, 25), between(2, 4)); }
    for (const actor of teamB) { moveActor(actor, x + between(8, 28), y + between(-25, 25), between(2, 4)); }
    state.combat = { teams: [teamA, teamB], nextShot: state.time + .8, endsAt: state.time + 14, context: "firefight" };
  }

  function startBarAssault() {
    if (state.combat) return;
    const x = 205; const y = 151;
    const duty = spawnGroup("duty", 4, x - 4, y + 24, 16);
    const mutants = spawnGroup("mutants", Math.floor(between(5, 8)), x + 164, y - 56, 24);
    duty.forEach((actor, i) => {
      actor.target = "combat";
      moveActor(actor, x + between(-23, 23), y + between(-19, 19), between(1.5, 3.2));
      if (i === 0) actor.role = "bar-defender-lead";
    });
    mutants.forEach((actor, i) => {
      actor.target = "combat";
      moveActor(actor, x + between(13, 49), y + between(-23, 29), between(5.5, 9.5));
      actor.moveStart += i * .42;
    });
    setEvent({ code: "MUTANT / OLD-BAR-01", category: "ОБОРОНА · СТАРЫЙ БАР", title: "Зграя проверяет периметр Долга", description: "Долг держит базу у Старого Бара. Мутанти заходят со стороны лесополосы: бойцы занимают позиции у входов, ведут огонь по приближающимся целям и могут потерять людей, если стая прорвётся внутрь.", risk: "АТАКА · ИСХОД СИМУЛИРУЕТСЯ", x, y, radius: 104, danger: true, type: "bar-assault" });
    log(`Зграя из ${mutants.length} мутантов движется к базе Долга у Старого Бара.`, "is-alert");
    addActionLabel(x, y + 25, "ДОЛГ · ЗАНЯТЬ ПОЗИЦИИ", "is-alert", 3.2);
    addActionLabel(mutants[0].x, mutants[0].y, "СТАЯ · НА ПЕРИМЕТРЕ", "is-alert", 2.8, mutants[0]);
    state.combat = { teams: [duty, mutants], nextShot: state.time + 1.4, nextMelee: state.time + 7.5, endsAt: state.time + between(20, 25), context: "bar-assault" };
  }

  function startAnomalySurge() {
    const dormant = state.anomalies.find((item) => !item.visible);
    let field = dormant || state.anomalies[Math.floor(rng() * state.anomalies.length)];
    if (!field && state.anomalies.length < 5) {
      const node = addAnomaly(640, 270, between(24, 35));
      node.node.classList.add("anomaly-mark-surge");
      field = node;
      state.anomalies.push(field);
    }
    if (!field) return;
    field.x = between(390, 830); field.y = between(95, 440); field.visible = true;
    field.node.setAttribute("transform", `translate(${field.x} ${field.y})`);
    field.node.classList.remove("is-dormant");
    field.nextChange = state.time + between(14, 23);
    setEvent({ code: `ANOMALY / FIELD-${Math.floor(between(12, 98))}`, category: "СДВИГ · АНОМАЛЬНОЕ ПОЛЕ", title: "Новая аномалия проступает на сканере", description: "Поле меняет положение и силу сигнала. Сначала с КПК заметна нестабильная засветка, затем точка закрепляется в секторе. Снимок можно открыть наведением или клавиатурным фокусом.", risk: "ДЕТЕКТОР · СИГНАЛ НЕСТАБИЛЕН", x: field.x, y: field.y, radius: 58, anomaly: true, type: "anomaly" });
    log("На сканере возник новый нестабильный аномальный след.");
    announce("Детектор зафиксировал изменение поля.");
  }

  function startSupplyCache() {
    const x = between(300, 790); const y = between(170, 430);
    const cache = addLoot(x, y, "crate");
    const firstFaction = pick(["free", "mercenary", "scientists"]);
    const secondFaction = pick(["bandit", "freedom", "military"]);
    const groupA = spawnGroup(firstFaction, 2, x - 83, y - 51, 12);
    const groupB = spawnGroup(secondFaction, 2, x + 88, y + 46, 12);
    [...groupA, ...groupB].forEach((actor) => {
      actor.target = "cache";
      moveActor(actor, x + between(-14, 14), y + between(-13, 13), between(8, 14));
    });
    state.cache = { x, y, marker: cache, groups: [[firstFaction, groupA], [secondFaction, groupB]], resolveAt: state.time + between(13, 18), resolved: false };
    setEvent({ code: "SUPPLY / CACHE-07", category: "НАХОДКА · ПРИПАСЫ", title: "В лесополосе нашли брошенный груз", description: "К ящику уже идут две группы. Они могут договориться, забрать груз первыми или устроить короткую стычку. Пока PLAYER не вмешивается, решение принимают NPC.", risk: "КОНТАКТ · ЛУТ ОГРАНИЧЕН", x, y, radius: 76, type: "supply-cache" });
    log(`${factionLabel[firstFaction]} и ${factionLabel[secondFaction]} движутся к одному грузу.`);
  }

  function startPatrol() {
    const faction = pick(["military", "duty", "freedom", "mercenary"]);
    const from = pick([{ x: 136, y: 322 }, { x: 433, y: 105 }, { x: 680, y: 420 }, { x: 886, y: 185 }]);
    const to = pick([{ x: 294, y: 268 }, { x: 520, y: 390 }, { x: 770, y: 272 }, { x: 235, y: 470 }]);
    const squad = spawnGroup(faction, Math.floor(between(3, 6)), from.x, from.y, 13);
    squad.forEach((actor, i) => {
      actor.target = "patrol";
      const midpoint = { x: (from.x + to.x) / 2 + between(-28, 28), y: (from.y + to.y) / 2 + between(-24, 24) };
      setActorRoute(actor, [midpoint, { x: to.x + between(-20, 20), y: to.y + between(-17, 17) }], { duration: between(16, 24), delay: i * .3, speed: between(12, 17) });
      actor.role = i === 0 ? "patrol-lead" : "patrol-member";
    });
    setEvent({ code: `PATROL / SECTOR-${Math.floor(between(2, 9))}`, category: "МАРШРУТ · ПАТРУЛЬ NPC", title: `${factionLabel[faction]} меняют позиции`, description: "Отряд проходит между секторами, проверяет дорогу и может пересечься с другими группами. Это не телепорт: метки идут по карте плавно, а их маршрут существует независимо от действий PLAYER.", risk: "ПЕРЕМЕЩЕНИЕ · КОНТАКТ ВОЗМОЖЕН", x: (from.x + to.x) / 2, y: (from.y + to.y) / 2, radius: 83, type: "patrol" });
    log(`${factionLabel[faction]} выдвинулись патрулём: ${squad.length} NPC меняют сектор.`);
  }

  function fireTracer(shooter, target, hit, duration = .55, heli = false) {
    const a = actorPosition(shooter); const b = actorPosition(target);
    const line = svgEl("line", { class: `tracer${heli ? " heli-shot" : ""}`, x1: a.x, y1: a.y, x2: a.x, y2: a.y, opacity: 1 });
    const head = svgEl("circle", { class: `projectile-head${heli ? " heli-shot" : ""}`, cx: a.x, cy: a.y, r: 2.5 });
    layers.tracers.append(line, head);
    state.tracers.push({ line, head, x1: a.x, y1: a.y, x2: b.x, y2: b.y, start: state.time, duration, target, hit, applied: false });
  }

  function tickCombat() {
    const c = state.combat;
    if (!c) return;
    if (state.time >= c.nextShot && state.time < c.endsAt) {
      const side = c.context === "bar-assault" ? 0 : rng() < .5 ? 0 : 1;
      const aliveShooters = c.teams[side].filter((a) => a.alive);
      const aliveTargets = c.teams[1 - side].filter((a) => a.alive);
      if (aliveShooters.length && aliveTargets.length) {
        const shooter = pick(aliveShooters); const target = pick(aliveTargets);
        fireTracer(shooter, target, rng() < (c.context === "ambush" ? .34 : c.context === "bar-assault" ? .43 : .39), between(.36, .68));
        addActionLabel(shooter.x, shooter.y, c.context === "bar-assault" ? pick(["ДОЛГ · ОГОНЬ", "ДЕРЖАТЬ ВХОД", "ПРИКРЫВАЙТЕ!", "ЦЕЛЬ НА СЕВЕРЕ"]) : pick(["ОГОНЬ!", "ПРИКРИЙ!", "ЦІЛЬ ПРАВОРУЧ"]), "is-alert", 1.7, shooter);
      }
      c.nextShot = c.context === "bar-assault" ? state.time + between(1.35, 2.2) : state.time + between(.72, 1.5);
    }
    if (c.context === "bar-assault" && state.time >= c.nextMelee && state.time < c.endsAt) {
      const beasts = c.teams[1].filter((actor) => actor.alive);
      const defenders = c.teams[0].filter((actor) => actor.alive);
      if (beasts.length && defenders.length) {
        const attacker = pick(beasts); const defender = pick(defenders);
        const a = actorPosition(attacker); const d = actorPosition(defender);
        moveActor(attacker, d.x + between(-5, 5), d.y + between(-5, 5), between(1.1, 2.3));
        addActionLabel(a.x, a.y, pick(["РЫВОК К БАРЬЕРУ", "МУТАНТ · ПРОРЫВ", "СТАЯ СБЛИЖАЕТСЯ"]), "is-alert", 2.4, attacker);
        if (rng() < .28) killActor(defender, "загинув, прикрывая Старый Бар");
      }
      c.nextMelee = state.time + between(3.3, 5.2);
    }
    const sideEmpty = c.context === "bar-assault" && c.teams.some((team) => !team.some((actor) => actor.alive));
    if (state.time >= c.endsAt || sideEmpty) finishCombat(c);
  }

  function finishCombat(c) {
    if (state.combat !== c) return;
    for (const team of c.teams) for (const actor of team) actor.target = null;
    const deadActors = c.teams.flat().filter((a) => !a.alive);
    for (const actor of deadActors) if (actor.faction !== "mutants") addLoot(actor.x, actor.y, "body");
    const survivors = c.teams.flat().filter((a) => a.alive);
    const result = survivors.length ? pick(survivors) : null;
    if (c.context === "bar-assault") {
      const held = c.teams[0].filter((actor) => actor.alive).length;
      const remainingMutants = c.teams[1].filter((actor) => actor.alive).length;
      if (held && !remainingMutants) {
        const defender = pick(c.teams[0].filter((actor) => actor.alive));
        addActionLabel(205, 151, "ПЕРИМЕТР УДЕРЖАН", "is-loot", 3.3, defender);
        log("Долг отбил атаку. Бойцы прочёсывают подходы к Старому Бару.", "is-player");
        if (state.joined) $("lootActions").hidden = false;
      } else if (!held) {
        addActionLabel(205, 151, "ПРОРЫВ К БАЗЕ", "is-alert", 3.2);
        log("Мутанти прорвались к внешнему периметру Старого Бара; Долг отступает к укрытиям.", "is-alert");
        for (const beast of c.teams[1].filter((actor) => actor.alive)) {
          beast.target = "takeover";
          moveActor(beast, 205 + between(-17, 17), 151 + between(-14, 14), between(2.5, 4));
        }
      } else {
        const defender = pick(c.teams[0].filter((actor) => actor.alive));
        addActionLabel(205, 151, "СТАЯ ОТТЕСНЕНА", "is-alert", 3);
        log(`Долг удержал позицию у Бара; ${remainingMutants} мутантов ушли в лесополосу.`);
        if (deadActors.length && state.joined) $("lootActions").hidden = false;
        if (defender) moveActor(defender, 205 + between(-16, 16), 151 + between(-13, 13), 3);
        for (const beast of c.teams[1].filter((actor) => actor.alive)) {
          beast.target = "retreat";
          const p = actorPosition(beast);
          moveActor(beast, p.x + between(52, 94), p.y + between(-42, 42), between(6, 10));
        }
      }
    } else if (result && deadActors.length) {
      const p = actorPosition(result);
      moveActor(result, p.x + between(-11, 11), p.y + between(-8, 8), 2.1);
      addActionLabel(p.x, p.y, "МАРОДЁРСТВО", "is-loot", 2.7, result);
      log("Перестрелка стихла. Выжившие обыскивают оставленные вещи.", "is-player");
      if (state.joined) $("lootActions").hidden = false;
    } else {
      log("Группы разошлись; на КПК остались отметки контакта.");
    }
    if (c.context === "ambush" && c.convoy) {
      const escorts = c.convoy.defenders.filter((a) => a.alive).length;
      if (escorts) {
        c.convoy.releasedAt = state.time;
        c.convoy.releasedP = c.convoy.ambushAt;
        log("Охорона відновила контроль. Конвой знову набрав швидкість.");
        announce("Конвой продовжує рух.");
      } else {
        c.convoy.releasedAt = state.time;
        c.convoy.releasedP = c.convoy.ambushAt;
        log("После боя часть машин осталась у дороги.", "is-alert");
        $("lootActions").hidden = !state.joined;
      }
    }
    state.combat = null;
  }

  function startEmission(manual = false) {
    if (state.emission && state.time < state.emission.recoveryEnd) {
      announce("Сигнал викиду вже активний.", true);
      return;
    }
    const warningStart = state.time;
    const duration = between(22, 30);
    state.emission = { warningStart, start: warningStart + 9, end: warningStart + 9 + duration, recoveryEnd: warningStart + 16 + duration, casualties: new Set(), sheltered: new Set(), manual };
    setEvent({ code: "EMISSION / FRONT-01", category: "ЗАГРОЗА · ВИКИД", title: "КПК фіксує наближення фронту", description: "Спочатку зображення трохи тремтить і посилюються радіоперешкоди. Потім нерівний фронт проходить картою нерівномірно: укриття дають шанс, але NPC, що залишилися зовні, можуть загинути.", risk: "ПРЕДУПРЕЖДЕНИЕ · ИЩИТЕ УКРЫТИЕ", x: 500, y: 184, radius: 106, danger: true, type: "emission-warning" });
    $("seekShelter").hidden = false;
    log("КПК перейшов на тривожний сигнал. Загони шукають найближчі укриття.", "is-alert");
    for (const actor of state.actors.filter((a) => a.alive && !a.sheltered)) {
      if (rng() < .69) shelterActor(actor, true);
      else addActionLabel(actor.x, actor.y, pick(["НЕ УСПЕВАЕТ", "ИЩЕТ УКРЫТИЕ", "ОСТАЛСЯ СНАРУЖИ"]), "is-alert", 2.7, actor);
    }
    if (manual) announce("Предупреждение получено. Волна начнётся через несколько секунд.", true, 4.2);
  }

  function frontYAt(x, progress) {
    const p = smooth(progress);
    const base = -28 + p * 618;
    const wave = Math.sin(x * .013 + p * 5.2) * (12 + 13 * Math.sin(p * Math.PI));
    const secondary = Math.sin(x * .032 - p * 8.1) * 7 + Math.sin(x * .006 + p * 3.1) * 13;
    const localSurge = Math.exp(-Math.pow((x - (185 + p * 540)) / 135, 2)) * 27 * Math.sin(p * Math.PI);
    return base + wave + secondary + localSurge;
  }

  function renderEmission(progress) {
    const points = [];
    for (let x = 0; x <= 1000; x += 25) points.push([x, frontYAt(x, progress)]);
    const top = `M0 -30 ${points.map(([x, y]) => `L${x} ${y.toFixed(1)}`).join(" ")} L1000 -30 Z`;
    const front = `M${points.map(([x, y]) => `${x} ${y.toFixed(1)}`).join(" L")}`;
    emissionFill.setAttribute("d", top);
    emissionFront.setAttribute("d", front);
    emissionFrontGlow.setAttribute("d", front);
    const arrowParts = [];
    for (let x = 105; x < 1000; x += 110) {
      const y = frontYAt(x, progress) - 17 - (x % 3) * 2;
      arrowParts.push(`M${x - 5} ${y - 5} L${x} ${y} L${x + 5} ${y - 5} M${x} ${y} V${y - 12}`);
    }
    arrows.setAttribute("d", arrowParts.join(" "));
    emissionLayer.setAttribute("visibility", "visible");
  }

  function updateEmission() {
    const e = state.emission;
    if (!e) { capture.dataset.phase = "calm"; emissionLayer.setAttribute("visibility", "hidden"); return; }
    if (state.time < e.warningStart) return;
    if (state.time < e.start) {
      capture.dataset.phase = "warning";
      emissionLayer.setAttribute("visibility", "hidden");
      return;
    }
    if (state.time < e.end) {
      const progress = (state.time - e.start) / (e.end - e.start);
      capture.dataset.phase = "emission";
      renderEmission(progress);
      resolveEmissionCrossings(progress, e);
      return;
    }
    if (state.time < e.recoveryEnd) {
      capture.dataset.phase = "recovery";
      emissionLayer.setAttribute("visibility", "hidden");
      return;
    }
    capture.dataset.phase = "calm";
    emissionLayer.setAttribute("visibility", "hidden");
    $("seekShelter").hidden = true;
    if (!e.completed) {
      e.completed = true;
      $("phaseLabel").textContent = "ПІСЛЯ ВИКИДУ";
      $("screenMessage").textContent = "СИГНАЛ ВІДНОВЛЮЄТЬСЯ";
      log("Фронт прошёл. КПК постепенно возвращается в рабочее состояние.");
      setTimeout(() => { if (state.time >= e.recoveryEnd) $("phaseLabel").textContent = "ЗОНА СПОКІЙНА"; }, 1500);
    }
  }

  function resolveEmissionCrossings(progress, e) {
    for (const actor of state.actors) {
      if (!actor.alive || e.casualties.has(actor.id)) continue;
      const p = actorPosition(actor);
      const local = progress;
      if (p.y <= frontYAt(p.x, local)) {
        e.casualties.add(actor.id);
        if (actor.sheltered && rng() < .94) {
          addActionLabel(p.x, p.y, "УКРЫТИЕ", "", 2.4, actor);
        } else if (rng() < .77) {
          killActor(actor, "не встиг сховатися до викиду");
        } else {
          actor.node.classList.add("is-sheltered");
          addActionLabel(p.x, p.y, "ПЕРЕЖИЛ ВОЛНУ", "", 2.7, actor);
          log(`${factionLabel[actor.faction]} пережили викид поза укриттям.`);
        }
      }
    }
    const player = playerPosition();
    if (!e.playerChecked && player.y <= frontYAt(player.x, progress)) {
      e.playerChecked = true;
      if (state.player.sheltered) {
        addActionLabel(player.x, player.y, "PLAYER · УКРЫТИЕ", "", 2.7);
      } else if (rng() < .68) {
        state.player.dead = true; playerNode.classList.add("player-is-dead");
        addActionLabel(player.x, player.y, "PLAYER · ПОГИБ", "is-alert", 2.8);
        announce("PLAYER не успел добраться до укрытия.", true);
      } else {
        addActionLabel(player.x, player.y, "PLAYER · ПЕРЕЖИЛ", "", 2.8);
      }
    }
    if (progress > .8 && !e.frontLogged) {
      e.frontLogged = true;
      log("Волна выброса пересекла центральные сектора.", "is-alert");
    }
  }

  function startMutantWave() {
    const from = pick([{ x: 846, y: 414 }, { x: 150, y: 160 }, { x: 565, y: 492 }]);
    const to = pick([{ x: 770, y: 340 }, { x: 627, y: 249 }, { x: 353, y: 410 }]);
    const pack = spawnGroup("mutants", Math.floor(between(5, 8)), from.x, from.y, 17);
    pack.forEach((actor, i) => {
      actor.target = "migration";
      actor.role = i === 0 ? "migration-lead" : "migration-member";
      const dx = to.x - from.x;
      const dy = to.y - from.y;
      const length = Math.max(1, Math.hypot(dx, dy));
      const normalX = -dy / length;
      const normalY = dx / length;
      const midpoint = {
        x: from.x + dx * .48 + normalX * between(-20, 20) + between(-18, 18),
        y: from.y + dy * .48 + normalY * between(-20, 20) + between(-18, 18)
      };
      setActorRoute(actor, [midpoint, { x: to.x + between(-24, 24), y: to.y + between(-19, 19) }], { duration: between(16, 25), delay: i * .42, speed: between(13, 18) });
    });
    setEvent({ code: "MUTANT / MIGRATION-02", category: "ДВИЖЕНИЕ · МУТАНТЫ", title: "Зграя меняет район охоты", description: "Несколько мутантов пересекают открытые участки и направляются к городской окраине. Они идут отдельными плавными траекториями, теряют строй у препятствий и рассредоточиваются по прибытию.", risk: `СТАЯ · ${pack.length} ОСОБЕЙ`, x: (from.x + to.x) / 2, y: (from.y + to.y) / 2, radius: 84, danger: true, type: "mutants" });
    log(`ППК засёк стаю из ${pack.length} мутантов, меняющую район охоты.`, "is-alert");
    addActionLabel(from.x, from.y, "СТАЯ · МЕНЯЕТ МАРШРУТ", "is-alert", 2.7, pack[0]);
  }

  function startHelicopter() {
    const h = $("helicopter");
    h.setAttribute("visibility", "visible");
    const crash = rng() < .28;
    state.helicopter = { start: state.time, duration: 21, x1: -28, y1: 132, x2: 844, y2: 265, crash, attack: rng() < .62, fired: false, finished: false };
    setEvent({ code: "AIR / ROTOR-09", category: "ВОЗДУХ · NPC", title: "Гелікоптер пересекает район", description: "Борт проходит над лесным сектором. Иногда экипаж открывает огонь по замеченным целям; потеря управления и падение — возможный, но не обязательный исход.", risk: crash ? "СИГНАЛ БОРТА · НЕСТАБИЛЕН" : "ПРОЛЁТ · НАБЛЮДЕНИЕ", x: 547, y: 209, radius: 73, type: "helicopter" });
    log("КПК отметил вертолёт на северо-западном направлении.");
  }

  function tickHelicopter() {
    const h = state.helicopter;
    if (!h || h.finished) return;
    const p = clamp((state.time - h.start) / h.duration, 0, 1);
    const eased = smooth(p);
    const flightX = h.x1 + (h.x2 - h.x1) * eased;
    const flightY = h.y1 + (h.y2 - h.y1) * eased;
    $("helicopter").setAttribute("transform", `translate(${flightX} ${flightY}) rotate(${Math.atan2(h.y2 - h.y1, h.x2 - h.x1) * 180 / Math.PI})`);
    if (p >= .35 && !h.fired && h.attack) {
      h.fired = true;
      const shooter = { x: flightX, y: flightY, alive: true };
      const targets = state.actors.filter((a) => a.alive && Math.hypot(a.x - shooter.x, a.y - shooter.y) < 185);
      const target = targets.length ? pick(targets) : null;
      if (target) {
        const a = actorPosition(target);
        const line = svgEl("line", { class: "tracer heli-shot", x1: shooter.x, y1: shooter.y, x2: shooter.x, y2: shooter.y, opacity: 1 });
        const head = svgEl("circle", { class: "projectile-head heli-shot", cx: shooter.x, cy: shooter.y, r: 2.6 });
        layers.tracers.append(line, head);
        state.tracers.push({ line, head, x1: shooter.x, y1: shooter.y, x2: a.x, y2: a.y, start: state.time, duration: .62, target, hit: rng() < .36, applied: false });
        addActionLabel(shooter.x, shooter.y, "БОРТ · ОГОНЬ", "is-alert", 2.3);
        log("С вертолёта прошла короткая очередь по наземной цели.", "is-alert");
      }
    }
    if (p >= .35 && !h.fired && !h.attack) h.fired = true;
    if (h.crash && p >= .73 && !h.crashAt) {
      h.crashAt = state.time;
      h.crashX = h.x1 + (h.x2 - h.x1) * p;
      h.crashY = h.y1 + (h.y2 - h.y1) * p;
      h.finished = true;
      h.node = $("helicopter"); h.node.classList.add("is-crashed");
      h.node.setAttribute("transform", `translate(${h.crashX} ${h.crashY}) rotate(38)`);
      for (let i = 0; i < 4; i++) h.node.insertBefore(svgEl("circle", { class: "heli-smoke", cx: between(-10, 10), cy: between(-8, 8), r: between(5, 10), opacity: .78 }), h.node.firstChild);
      addActionLabel(h.crashX, h.crashY, "БОРТ УПАЛ", "is-alert", 3.4);
      addLoot(h.crashX, h.crashY, "wreck");
      log("Гелікоптер потерял управление и упал за лесополосой.", "is-alert");
      announce("Зафиксировано падение борта.", true);
    } else if (p >= 1) {
      h.finished = true;
      h.node = $("helicopter"); h.node.setAttribute("visibility", "hidden");
      log("Гелікоптер покинул сектор; обстановка снова затихла.");
    }
  }

  function updateVehicles(dt = 0) {
    const c = state.convoy;
    if (!c || c.finished) return;
    const pause = c.ambushStarted && !c.releasedAt;
    const cruiseSpeed = 1 / c.duration;
    const targetSpeed = pause ? 0 : cruiseSpeed;
    const acceleration = c.acceleration * (targetSpeed < c.speed ? 1.35 : 1);
    c.speed = approach(c.speed, targetSpeed, acceleration * dt);
    c.progress = clamp(c.progress + c.speed * dt, 0, 1);
    if (c.ambush && c.progress >= c.ambushAt && !c.ambushStarted) startAmbush(c);
    const travelP = c.progress;
    c.nodes.forEach((node, index) => {
      const offset = index * 30 / routeLength;
      const q = travelP - offset;
      if (q < 0 || q > 1) { node.setAttribute("visibility", "hidden"); return; }
      const pt = convoyPoint(q);
      node.setAttribute("visibility", "visible");
      node.setAttribute("transform", `translate(${pt.x} ${pt.y}) rotate(${pt.angle})`);
      node.classList.toggle("is-moving", c.speed > .004);
      if (c.ambushStarted && !c.releasedAt) node.classList.add("is-stopped");
      else node.classList.remove("is-stopped");
    });
    if (travelP >= 1 && (!c.ambushStarted || c.releasedAt)) {
      c.finished = true; route.classList.remove("is-active");
      c.nodes.forEach((n) => n.setAttribute("visibility", "hidden"));
      if (state.currentEvent?.type === "convoy" || state.currentEvent?.type === "ambush") log("Колонна покинула сектор.");
    }
  }

  function tickTracers() {
    const keep = [];
    for (const shot of state.tracers) {
      const p = clamp((state.time - shot.start) / shot.duration, 0, 1);
      const q = .16 + .84 * p;
      const x = shot.x1 + (shot.x2 - shot.x1) * q;
      const y = shot.y1 + (shot.y2 - shot.y1) * q;
      shot.line.setAttribute("x1", shot.x1); shot.line.setAttribute("y1", shot.y1);
      shot.line.setAttribute("x2", x); shot.line.setAttribute("y2", y);
      shot.head.setAttribute("cx", x); shot.head.setAttribute("cy", y);
      shot.line.setAttribute("opacity", String(1 - p * .18));
      if (p >= 1) {
        if (shot.hit && !shot.applied && shot.target?.alive) {
          shot.applied = true;
          killActor(shot.target, "отримав влучання");
        }
        shot.line.remove(); shot.head.remove();
      } else keep.push(shot);
    }
    state.tracers = keep;
  }

  function tickActors(dt = 0) {
    for (const actor of state.actors) {
      if (!actor.alive) continue;
      tickActorMotion(actor, dt);
      const p = actorPosition(actor);
      actor.x = p.x; actor.y = p.y;
      actor.node.setAttribute("transform", `translate(${p.x.toFixed(2)} ${p.y.toFixed(2)})`);
      actor.node.setAttribute("opacity", actor.sheltered ? ".64" : "1");
      const actorSpeed = Math.hypot(actor.vx, actor.vy);
      actor.node.classList.toggle("is-moving", actorSpeed > 1.2);
      actor.node.style.setProperty("--motion-heading", `${actor.heading.toFixed(2)}deg`);
      actor.node.style.setProperty("--motion-phase", `${(state.time * Math.max(actorSpeed, 1) * .12 + actor.phase).toFixed(3)}rad`);
      const motionDone = actor.motionComplete || (actor.motionMode !== "goal" && actor.motionMode !== "route" && state.time >= actor.moveStart + actor.moveDuration);
      if (actor.target === "shelter" && motionDone) {
        actor.target = null;
        actor.sheltered = true;
        actor.seekingShelter = false;
        if (!actor.node.classList.contains("is-sheltered")) actor.node.classList.add("is-sheltered");
      }
      if (["patrol", "migration", "cache", "retreat", "takeover"].includes(actor.target) && motionDone) {
        const completedTask = actor.target;
        actor.target = null;
        if (actor.role === "patrol-lead") {
          addActionLabel(p.x, p.y, "ПАТРУЛЬ · СЕКТОР ПЕРЕВІРЕНО", "", 2.8, actor);
          log(`${factionLabel[actor.faction]} завершили перехід і перевіряють новий сектор.`);
        } else if (actor.role === "migration-lead") {
          addActionLabel(p.x, p.y, "ЗГРАЯ ДІСТАЛАСЯ РАЙОНУ", "is-alert", 2.8, actor);
          log("Мутанти дісталися міської околиці та розосередилися по укриттях.", "is-alert");
        } else if (completedTask === "cache" && !actor.cacheArrivalShown) {
          actor.cacheArrivalShown = true;
          addActionLabel(p.x, p.y, "К ГРУЗУ", "is-loot", 2.4, actor);
        }
      }
    }
    const pp = playerPosition();
    const dx = pp.x - state.player.x; const dy = pp.y - state.player.y;
    if (Math.hypot(dx, dy) > .025) state.player.heading = Math.atan2(dy, dx) * 180 / Math.PI + 90;
    state.player.x = pp.x; state.player.y = pp.y;
    playerNode.setAttribute("transform", `translate(${pp.x.toFixed(2)} ${pp.y.toFixed(2)})`);
    playerNode.querySelector(".player-arrow").setAttribute("transform", `rotate(${(state.player.heading || 0).toFixed(2)})`);
    if (state.player.moveDuration && state.time >= state.player.moveStart + state.player.moveDuration && !state.player.dead) {
      if (state.player.seekingShelter) {
        state.player.sheltered = true;
        state.player.seekingShelter = false;
        $("playerState").textContent = "PLAYER · В УКРИТТІ";
      } else if (state.joined) $("playerState").textContent = "PLAYER · У ПОДІЇ";
    }
    for (const entry of state.actionLabels) {
      const remaining = entry.expires - state.time;
      entry.node.setAttribute("opacity", String(clamp(remaining / .55, 0, 1)));
    }
    state.actionLabels = state.actionLabels.filter((entry) => {
      if (state.time < entry.expires) return true;
      entry.node.remove(); return false;
    });
  }

  function tickCache() {
    const cache = state.cache;
    if (!cache || cache.resolved || state.time < cache.resolveAt) return;
    cache.resolved = true;
    const [winnerFaction, winners] = cache.groups.reduce((best, current) => {
      const activeCount = current[1].filter((actor) => actor.alive).length;
      const bestCount = best[1].filter((actor) => actor.alive).length;
      return activeCount > bestCount ? current : best;
    });
    const winner = winners.find((actor) => actor.alive);
    if (winner) {
      moveActor(winner, cache.x + between(-5, 5), cache.y + between(-4, 4), 1.8);
      addActionLabel(cache.x, cache.y, pick(["ЯЩИК ВІДКРИТО", "ПРИПАСИ ЗАБРАЛИ", "ЗНАХІДКА · NPC"]), "is-loot", 3, winner);
      log(`${factionLabel[winnerFaction]} добрались до груза первыми и забрали часть припасов.`, "is-player");
      if (state.joined && state.currentEvent?.type === "supply-cache") $("lootActions").hidden = false;
    } else {
      addActionLabel(cache.x, cache.y, "ВАНТАЖ ЗАЛИШИВСЯ", "is-alert", 2.8);
      log("Обидві групи відступили; ящик поки залишається в секторі.");
    }
  }

  function updateSchedule() {
    const handlers = {
      convoy: () => startConvoy(false),
      emission: () => startEmission(false),
      firefight: startFirefight,
      "mutant-wave": startMutantWave,
      "bar-assault": startBarAssault,
      helicopter: startHelicopter,
      "anomaly-surge": startAnomalySurge,
      "supply-cache": startSupplyCache,
      patrol: startPatrol
    };
    for (const event of state.eventQueue) {
      if (event.started || state.time < event.at) continue;
      if (state.combat && ["firefight", "bar-assault"].includes(event.type)) continue;
      event.started = true;
      handlers[event.type]?.();
    }
  }

  function buildEventQueue() {
    const queue = [];
    const durations = { convoy: 26, firefight: 18, "mutant-wave": 23, "bar-assault": 25, helicopter: 21, "anomaly-surge": 17, "supply-cache": 19, patrol: 18, emission: 48 };
    const pool = ["firefight", "mutant-wave", "helicopter", "anomaly-surge", "supply-cache", "patrol"];
    let at = between(12, 19);
    queue.push({ at, type: "convoy" });
    at += durations.convoy + between(5, 9);
    let previous = "convoy";
    const remainingSlots = 8 + Math.floor(rng() * 2);
    for (let slot = 0; slot < remainingSlots && at < 278; slot++) {
      let type;
      if (slot === 2) type = "bar-assault";
      else if (slot === 4 || (slot === 7 && rng() < .42)) type = "emission";
      else {
        const choices = pool.filter((candidate) => candidate !== previous);
        type = pick(choices);
      }
      queue.push({ at, type });
      previous = type;
      at += (durations[type] || 18) + between(4, 9);
    }
    if (!queue.some((event) => event.type === "bar-assault")) {
      const replaceIndex = Math.min(4, queue.length - 1);
      if (replaceIndex > 0) queue[replaceIndex].type = "bar-assault";
    }
    if (!queue.some((event) => event.type === "emission")) {
      const at = Math.min(146, SIM_DURATION - 50);
      queue.push({ at, type: "emission" });
    }
    return queue.filter((event) => event.at < SIM_DURATION - 12).sort((a, b) => a.at - b.at);
  }

  function refreshFactions() {
    const counts = Object.fromEntries(factionNames.map((name) => [name, state.actors.filter((a) => a.alive && a.faction === name).length]));
    document.querySelectorAll(".faction-list li").forEach((li, i) => { const n = li.querySelector("b"); if (n) n.textContent = String(counts[factionNames[i]] || 0).padStart(2, "0"); });
  }

  function updateClock() {
    $("scenarioClock").textContent = formatTime(state.time);
    timeline.value = String(Math.floor(state.time));
    $("timelineValue").textContent = `${formatTime(state.time)} / 05:00`;
    if (state.time >= SIM_DURATION) {
      state.time = SIM_DURATION; state.playing = false;
      $("phaseLabel").textContent = "СЦЕНАРІЙ ЗАВЕРШЕНО";
      $("screenMessage").textContent = "ОНОВІТЬ СЦЕНАРІЙ ДЛЯ ПОВТОРЕННЯ";
      $("playLabel").textContent = "Продовжити";
    }
  }

  function render(simDt = 0) {
    tickActors(simDt); updateVehicles(simDt); tickCombat(); tickHelicopter(); tickTracers(); updateAnomalies(); updateEmission(); wanderActors();
    updateClock(); refreshFactions();
    if (state.toastUntil && state.time >= state.toastUntil) { toast.classList.remove("is-visible", "is-danger"); state.toastUntil = 0; }
    const phase = capture.dataset.phase;
    if (phase === "warning") { $("phaseLabel").textContent = "ВИКИД · ПОПЕРЕДЖЕННЯ"; $("screenMessage").textContent = "РАДІОПЕРЕШКОДИ · ФРОНТ НАБЛИЖАЄТЬСЯ"; }
    else if (phase === "emission") { $("phaseLabel").textContent = "ВИКИД · ФРОНТ НА КАРТІ"; $("screenMessage").textContent = "КПК · ШУМ І СТАТИКА"; }
    else if (phase === "recovery") { $("phaseLabel").textContent = "ПІСЛЯ ВИКИДУ"; $("screenMessage").textContent = "КПК ВІДНОВЛЮЄ СИГНАЛ"; }
    else if (state.time < SIM_DURATION) { $("phaseLabel").textContent = state.currentEvent ? "СОБЫТИЕ · НАБЛЮДЕНИЕ" : "ЗОНА СПОКІЙНА"; }
    tickCache();
  }

  function step(dt) {
    if (state.time >= SIM_DURATION) return;
    state.time = Math.min(SIM_DURATION, state.time + dt * state.speed);
    updateSchedule();
    render(dt * state.speed);
  }

  function frame(now) {
    state.raf = 0;
    if (!state.playing || !state.inView || document.hidden) return;
    const dt = state.lastFrame ? Math.min(.08, (now - state.lastFrame) / 1000) : .016;
    state.lastFrame = now;
    step(dt);
    state.raf = requestAnimationFrame(frame);
  }

  function runLoop() {
    if (state.raf) cancelAnimationFrame(state.raf);
    state.raf = 0; state.lastFrame = 0;
    if (state.playing && state.inView && !document.hidden) state.raf = requestAnimationFrame(frame);
  }

  function clearScenarioDom() {
    empty(layers.actors); empty(layers.vehicles); empty(layers.tracers); empty(layers.deaths); empty(layers.loot);
    map.querySelectorAll(".anomaly-mark-surge").forEach((node) => node.remove());
    for (const item of state.actionLabels) item.node.remove();
    state.actionLabels = []; state.tracers = []; state.deaths = []; state.loot = [];
    route.classList.remove("is-active");
    eventZone.setAttribute("visibility", "hidden");
    emissionLayer.setAttribute("visibility", "hidden");
    const h = $("helicopter"); h.setAttribute("visibility", "hidden"); h.classList.remove("is-crashed"); h.setAttribute("transform", "translate(0 0)");
    h.querySelectorAll(".heli-smoke").forEach((n) => n.remove());
  }

  function resetScenario(seed = (Math.random() * 0xffffffff) >>> 0) {
    clearScenarioDom();
    state.seed = seed >>> 0; state.rng = state.seed || 1;
    state.time = 0; state.speed = 1; state.playing = true; state.combat = null; state.convoy = null; state.helicopter = null; state.emission = null; state.currentEvent = null; state.joined = false;
    state.anomalies = []; state.cache = null;
    state.toastUntil = 0; toast.textContent = ""; toast.classList.remove("is-visible", "is-danger"); anomalyPreview.hidden = true;
    state.player = { x: 338, y: 474, fromX: 338, fromY: 474, toX: 338, toY: 474, moveStart: 0, moveDuration: 0, heading: 0, sheltered: false, seekingShelter: false, dead: false };
    playerNode.classList.remove("player-is-dead"); playerNode.setAttribute("transform", "translate(338 474)");
    playerNode.querySelector(".player-arrow").setAttribute("transform", "rotate(0)");
    capture.dataset.phase = "calm";
    $("scenarioSeed").textContent = `SEED / ${state.seed.toString(16).toUpperCase().padStart(8, "0")}`;
    $("phaseLabel").textContent = "ЗОНА СПОКІЙНА"; $("screenMessage").textContent = "ПОЛЬОВИЙ СИГНАЛ СТАБІЛЬНИЙ";
    $("playerState").textContent = "PLAYER · СПОСТЕРІГАЄ"; $("eventCategory").textContent = "СТЕЖТЕ ЗА СИТУАЦІЄЮ";
    document.querySelector(".npc-chip").textContent = "NPC";
    $("eventTitle").textContent = "Сектор живе власним життям";
    $("eventDescription").textContent = "Поки PLAYER спостерігає або займається своїми справами, NPC патрулюють, зустрічаються, вступають у бій і змінюють маршрути. Це демонстраційна A-Life-подібна симуляція, не підключена до реального сервера.";
    $("lootActions").hidden = true; $("seekShelter").hidden = true;
    $("speedToggle").textContent = "Швидкість 1×";
    $("phaseLabel").setAttribute("aria-live", "polite");
    empty(journal); log("Новий сценарій КПК запущено. Склад і події визначено випадковим seed.");
    state.eventQueue = buildEventQueue();
    for (let i = 0; i < 28; i++) {
      const faction = factionNames[i % factionNames.length];
      const x = between(75, 940); const y = between(65, 520);
      createActor(faction, x, y);
    }
    baseAnomalyNode.classList.remove("is-dormant");
    state.anomalies.push({ node: baseAnomalyNode, x: 295, y: 352, nextChange: between(14, 24), visible: true });
    let secondary = document.getElementById("secondaryAnomaly");
    if (!secondary) {
      secondary = addAnomaly(between(590, 810), between(105, 440), between(22, 34)).node;
      secondary.id = "secondaryAnomaly";
    } else {
      const sx = between(590, 810); const sy = between(105, 440); const sr = between(22, 34);
      secondary.setAttribute("transform", `translate(${sx} ${sy})`);
      secondary.querySelector(".anomaly-ring").setAttribute("r", sr);
      secondary.querySelector(".anomaly-ring-inner").setAttribute("r", sr * .63);
      secondary.classList.remove("is-dormant");
    }
    const secondaryMatrix = secondary.transform.baseVal.consolidate()?.matrix;
    state.anomalies.push({ node: secondary, x: secondaryMatrix?.e ?? 700, y: secondaryMatrix?.f ?? 270, nextChange: between(15, 28), visible: true });
    timeline.value = "0"; $("timelineValue").textContent = "00:00 / 05:00";
    $("playLabel").textContent = "Пауза";
    render(); runLoop();
  }

  function passEvent() {
    if (!state.currentEvent) { announce("Поки немає чого обходити. Спостерігайте за картою."); return; }
    state.joined = false;
    document.querySelector(".npc-chip").textContent = "NPC";
    const point = state.currentEvent;
    setPlayerTarget(clamp(point.x + between(74, 108), 30, 966), clamp(point.y + between(45, 80), 30, 530), 5.3, "PLAYER ПРОХОДИТ МИМО");
    $("playerState").textContent = "PLAYER · ОБХОДИТЬ ПОДІЮ";
    $("lootActions").hidden = true;
    log("PLAYER пройшов повз подію, не вступаючи в контакт.", "is-player");
  }

  function joinEvent() {
    if (!state.currentEvent) { announce("Оберіть подію на карті."); return; }
    state.joined = true;
    const e = state.currentEvent;
    setPlayerTarget(clamp(e.x + between(-18, 18), 25, 970), clamp(e.y + between(-16, 16), 25, 535), 4.5, "PLAYER ВТРУЧАЄТЬСЯ");
    $("playerState").textContent = "PLAYER · У ПОДІЇ";
    document.querySelector(".npc-chip").textContent = "NPC + PLAYER";
    log("PLAYER наблизився до події. Участь і здобич тут лише демонстраційні.", "is-player");
    if (["firefight", "ambush"].includes(e.type) && !state.combat) $("lootActions").hidden = state.loot.length === 0;
    if (e.type === "convoy" && state.convoy?.ambush && !state.convoy.ambushStarted) {
      addActionLabel(e.x, e.y, "PLAYER · СПОСТЕРІГАЄ ЗАСАДУ", "", 2.7);
    } else if (e.type === "anomaly") {
      announce("PLAYER перевіряє сектор із безпечної відстані.");
      addActionLabel(e.x, e.y, "СКАНУВАННЯ", "", 2.7);
    }
  }

  function chooseLoot(button) {
    if (!state.joined) { announce("Щоб обшукати об'єкт, спочатку втрутіться в подію."); return; }
    const kind = button.dataset.loot;
    const available = state.loot.filter((item) => !item.taken);
    const target = available.length ? available[0] : null;
    if (target) { target.taken = true; target.node.setAttribute("opacity", ".25"); }
    const reward = pick(["медикаменты и патроны", "снаряжение и детали", "припасы для перехода", "запчасти и документы"]);
    addActionLabel(state.player.x, state.player.y, "ОБШУК", "is-loot", 2.7);
    announce(`PLAYER обыскал ${kind}: ${reward}.`, false, 3.6);
    log(`PLAYER обыскал ${kind}; условная находка: ${reward}.`, "is-player");
  }

  function seekPlayerShelter() {
    if (!state.emission || state.time > state.emission.start) {
      announce("Фронт уже близько. Укриття може бути недосяжним.", true);
    }
    const p = playerPosition(); const shelter = closestShelter(p.x, p.y);
    setPlayerTarget(shelter.x, shelter.y, Math.max(3, Math.hypot(shelter.x - p.x, shelter.y - p.y) / 21), "PLAYER БІЖИТЬ ДО УКРИТТЯ");
    state.player.seekingShelter = true;
    $("playerState").textContent = "PLAYER · БЕЖИТ В УКРИТТЯ";
    log("PLAYER вирушив до найближчого укриття до приходу фронту.", "is-player");
  }

  $("togglePlayback").addEventListener("click", () => {
    if (state.time >= SIM_DURATION) { resetScenario(state.seed); return; }
    state.playing = !state.playing;
    $("playLabel").textContent = state.playing ? "Пауза" : "Продовжити";
    runLoop();
  });
  $("newScenario").addEventListener("click", () => resetScenario((Math.random() * 0xffffffff) >>> 0));
  $("speedToggle").addEventListener("click", (event) => {
    state.speed = state.speed === 1 ? 2 : 1;
    event.currentTarget.textContent = `Швидкість ${state.speed}×`;
  });
  $("jumpConvoy").addEventListener("click", () => { if (!state.convoy || state.convoy.finished) startConvoy(true); else announce("Конвой уже на карте."); });
  $("jumpBarAssault").addEventListener("click", () => {
    if (state.combat) { announce("Спочатку завершиться поточна сутичка."); return; }
    startBarAssault();
  });
  $("jumpEmission").addEventListener("click", () => startEmission(true));
  $("passEvent").addEventListener("click", passEvent);
  $("joinEvent").addEventListener("click", joinEvent);
  $("seekShelter").addEventListener("click", seekPlayerShelter);
  document.querySelectorAll("[data-loot]").forEach((button) => button.addEventListener("click", () => chooseLoot(button)));

  timeline.addEventListener("input", () => {
    state.playing = false;
    $("playLabel").textContent = "Продовжити";
    runLoop();
    $("timelineValue").textContent = `${formatTime(Number(timeline.value))} / 05:00`;
  });
  timeline.addEventListener("change", () => {
    const target = Number(timeline.value);
    const seed = state.seed;
    resetScenario(seed);
    state.playing = false; $("playLabel").textContent = "Продовжити";
    runLoop();
    while (state.time < target) step(Math.min(.25, target - state.time));
    state.time = target; render();
    timeline.value = String(target);
    runLoop();
  });

  const observer = new IntersectionObserver((entries) => {
    state.inView = Boolean(entries[0]?.isIntersecting);
    runLoop();
  }, { threshold: .08 });
  bindAnomaly(baseAnomalyNode);
  observer.observe(capture);
  document.addEventListener("visibilitychange", runLoop);
  reducedMotion.addEventListener?.("change", runLoop);
  window.addEventListener("pagehide", () => { if (state.raf) cancelAnimationFrame(state.raf); observer.disconnect(); }, { once: true });

  resetScenario();
})();
