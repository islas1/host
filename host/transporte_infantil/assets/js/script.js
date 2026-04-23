// Definir el objeto y asignarlo a window inmediatamente
const PickGoApp = window.PickGoApp = window.app = {
  currentScreen: "screen-login",

  currentUser: null,

  showAlert(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    let icon = 'fa-circle-info';
    if (type === 'success') icon = 'fa-circle-check';
    if (type === 'error') icon = 'fa-circle-exclamation';
    if (type === 'warning') icon = 'fa-triangle-exclamation';

    toast.innerHTML = `
        <i class="fa-solid ${icon}"></i>
        <div class="toast-message">${message}</div>
    `;

    container.appendChild(toast);

    // Auto remove
    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
  },

  showModal(title, message, confirmText = 'Aceptar') {
    return new Promise((resolve) => {
      const container = document.getElementById('modal-container');
      if (!container) return resolve(false);

      container.innerHTML = `
        <div class="modal-content">
          <h3>${title}</h3>
          <p>${message}</p>
          <div class="modal-actions">
            <button class="modal-btn modal-btn-cancel" id="modal-cancel">Cancelar</button>
            <button class="modal-btn modal-btn-confirm" id="modal-confirm">${confirmText}</button>
          </div>
        </div>
      `;

      container.classList.remove('hidden');

      const btnCancel = document.getElementById('modal-cancel');
      const btnConfirm = document.getElementById('modal-confirm');

      const close = (res) => {
        container.classList.add('hidden');
        resolve(res);
      };

      btnCancel.onclick = () => close(false);
      btnConfirm.onclick = () => close(true);
    });
  },

  init() {
    // Check if user is logged in
    const storedUser = localStorage.getItem('pickgo_user');
    if (storedUser) {
      this.currentUser = JSON.parse(storedUser);
      this.updateProfileUI();
      this.navTo("screen-home");
      } else {
          this.navTo("screen-login");
      }
      
      this.initStarRating();
  },

  navTo(screenId) {
    if (screenId === this.currentScreen) return;

    // Hide current screen
    const current = document.getElementById(this.currentScreen);
    if (current) {
      current.classList.remove("active");
      current.classList.add("fade-out");

      // Cleanup animation classes
      setTimeout(() => {
        current.classList.remove("fade-out");
      }, 300);
    }

    // Show new screen
    const next = document.getElementById(screenId);
    if (next) {
      next.classList.add("active");
    }

    this.currentScreen = screenId;
    this.updateNavState(screenId);

    // Refresh trips when navigating to trips screen
    if(screenId === "screen-trips") {
      this.loadTrips();
    }
    if(screenId === "screen-hijos") {
      this.loadHijos();
    }
    if(screenId === "screen-agendar") {
        this.loadHijosForSelect();
        this.loadQuickSavedPlaces();
    }
    if(screenId === "screen-drivers") {
      this.loadChoferes();
    }
    if(screenId === "screen-chofer-asignado") {
      this.loadChoferAsignado();
    }
    if(screenId === "screen-cliente-asignado") {
      this.loadClienteAsignado();
    }
    if(screenId === "screen-home") {
      this.loadNextTrip();
    }
    if(screenId === "screen-map") {
      this.initMap();
    }
    if(screenId === "screen-payment-methods") {
      this.loadPaymentMethods();
    }
    if(screenId === "screen-saved-places") {
      this.loadSavedPlaces();
    }
    if(screenId === "screen-chat") {
      this.openAutomaticChat();
    }
  },

  updateNavState(screenId) {
    // Clear chat interval if leaving chat screen
    if (screenId !== "screen-chat" && this.chatInterval) {
        clearInterval(this.chatInterval);
        this.chatInterval = null;
    }

    const bottomNav = document.getElementById("bottom-nav");

    // Hide nav on login, register, or register-chofer screen
    if (screenId === "screen-login" || screenId === "screen-register" || screenId === "screen-register-chofer") {
      bottomNav.style.display = "none";
    } else {
      bottomNav.style.display = "flex";
    }

    // Update active class on nav buttons
    const navItems = document.querySelectorAll(".nav-item");
    navItems.forEach((item) => {
      item.classList.remove("active");
      if (
        item.dataset.target === screenId ||
        (screenId === "screen-map" && item.dataset.target === "screen-trips") ||
        (screenId === "screen-agendar" && item.dataset.target === "screen-trips") ||
        (screenId === "screen-hijos" && item.dataset.target === "screen-profile") ||
        (screenId === "screen-add-hijo" && item.dataset.target === "screen-profile") ||
        (screenId === "screen-chofer-asignado" && item.dataset.target === "screen-profile") ||
        (screenId === "screen-chat" && item.dataset.target === "screen-profile") ||
        (screenId === "screen-payment-methods" && item.dataset.target === "screen-profile") ||
        (screenId === "screen-driver-detail" &&
          item.dataset.target === "screen-drivers")
      ) {
        // Keep the parent tab active if navigating to a sub-screen
        item.classList.add("active");
      }
    });

    // Chat edge case mapping
    if (screenId === "screen-chat") {
      navItems.forEach((i) => i.classList.remove("active"));
      document.getElementById("nav-chat").classList.add("active");
    }

    // Role-based visibility
    if (this.currentUser) {
        if (this.currentUser.ID_rol == 2) {
            // Es chofer
            document.getElementById("nav-choferes").style.display = "none";
        } else {
            // Es usuario normal
            document.getElementById("nav-choferes").style.display = "flex";
        }
    }
  },

  async login(e) {
    e.preventDefault();
    
    const emailInput = document.getElementById("login-email").value;
    const passwordInput = document.getElementById("login-password").value;

    if(!emailInput || !passwordInput) {
      this.showAlert("Por favor ingresa tu correo y contraseña", "warning");
      return;
    }

    const btn = e.target;
    const originalText = btn.innerText;
    btn.innerText = "Verificando...";
    btn.style.opacity = "0.8";

    try {
      const response = await fetch('api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ correo: emailInput, password: passwordInput })
      });

      const data = await response.json();

      if (data.success) {
        this.currentUser = data.user;
        localStorage.setItem('pickgo_user', JSON.stringify(data.user));
        this.updateProfileUI();
        this.navTo("screen-home");
      } else {
        this.showAlert(data.message, "error");
      }
    } catch (error) {
      console.error('Error during login:', error);
      this.showAlert('Error al intentar iniciar sesión. Verifica tu conexión.', 'error');
    } finally {
      btn.innerText = originalText;
      btn.style.opacity = "1";
    }
  },

  async register(e) {
    e.preventDefault();
    
    const nombre = document.getElementById("reg-nombre").value;
    const apellido = document.getElementById("reg-apellido").value;
    const correo = document.getElementById("reg-correo").value;
    const telefono = document.getElementById("reg-telefono").value;
    const password = document.getElementById("reg-password").value;

    if(!nombre || !apellido || !correo || !password) {
      this.showAlert("Por favor, llena los campos obligatorios", "warning");
      return;
    }

    const btn = e.target;
    const originalText = btn.innerText;
    btn.innerText = "Registrando...";
    btn.style.opacity = "0.8";

    try {
      const response = await fetch('api/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nombre, apellido, correo, telefono, password })
      });

      const data = await response.json();

      if (data.success) {
        this.showAlert('Registro exitoso. Ahora puedes iniciar sesión.', 'success');
        this.navTo("screen-login");
        
        // Auto-fill email
        document.getElementById("login-email").value = correo;
        document.getElementById("login-password").value = "";
      } else {
        this.showAlert(data.message, "error");
      }
    } catch (error) {
      console.error('Error during registration:', error);
      this.showAlert('Error al intentar registrar. Verifica tu conexión.', 'error');
    } finally {
      btn.innerText = originalText;
      btn.style.opacity = "1";
    }
  },

  async agendarViaje(e) {
    e.preventDefault();
    if (!this.currentUser) return;

    const origen = document.getElementById("viaje-origen").value;
    const destino = document.getElementById("viaje-destino").value;
    const fechaHtml = document.getElementById("viaje-fecha").value;
    const id_ninio = document.getElementById("viaje-ninio").value;

    if (!origen || !destino || !fechaHtml) {
      this.showAlert("Por favor completa todos los campos.", "warning");
      return;
    }

    // Convert datetime-local to MySQL DATETIME format
    const dateObj = new Date(fechaHtml);
    const fecha_inicio = dateObj.toISOString().slice(0, 19).replace('T', ' ');

    const btn = e.target;
    const originalText = btn.innerText;
    btn.innerText = "Guardando...";
    btn.style.opacity = "0.8";

    try {
      const response = await fetch('api/agendar_viaje.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_usuario: this.currentUser.ID_usuario,
          id_ninio: id_ninio,
          origen: document.getElementById("viaje-origen").value,
          origen_coords: `${document.getElementById("viaje-origen").getAttribute("data-lat") || ''}, ${document.getElementById("viaje-origen").getAttribute("data-lng") || ''}`,
          destino: document.getElementById("viaje-destino").value,
          destino_coords: `${document.getElementById("viaje-destino").getAttribute("data-lat") || ''}, ${document.getElementById("viaje-destino").getAttribute("data-lng") || ''}`,
          fecha_inicio: fecha_inicio
        })
      });

      const data = await response.json();

      if (data.success) {
        this.showAlert("Viaje agendado correctamente.", "success");
        document.getElementById("agendar-form").reset();
        this.navTo("screen-trips");
      } else {
        this.showAlert(data.message, "error");
      }
    } catch (error) {
      console.error('Error scheduling trip:', error);
      this.showAlert('Error al agendar el viaje.', 'error');
    } finally {
      btn.innerText = originalText;
      btn.style.opacity = "1";
    }
  },

  async loadTrips() {
    if (!this.currentUser) return;
    const container = document.getElementById("trips-list-container");
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando viajes...</p>';

    try {
      let url;
      if (this.currentUser.ID_rol == 2) {
          // Es chofer: usa su ID_chofer real (guardado al hacer login)
          const idChofer = this.currentUser.ID_chofer || this.currentUser.ID_usuario;
          url = `api/obtener_viajes.php?id_chofer=${idChofer}`;
      } else {
          // Es cliente: usa su ID_usuario
          url = `api/obtener_viajes.php?id_usuario=${this.currentUser.ID_usuario}`;
      }
      const response = await fetch(url);

      const data = await response.json();

      if (data.success) {
        if(data.viajes.length === 0) {
          container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">No tienes viajes programados.</p>';
          return;
        }

        container.innerHTML = '';
        data.viajes.forEach(viaje => {
          // Format date and time
          const dateObj = new Date(viaje.Fecha_inicio);
          const dateOpts = { weekday: 'long', day: 'numeric', month: 'short' };
          const timeOpts = { hour: 'numeric', minute: '2-digit', hour12: true };
          
          let dateStr = dateObj.toLocaleDateString('es-ES', dateOpts);
          dateStr = dateStr.charAt(0).toUpperCase() + dateStr.slice(1); // Capitalize
          const timeStr = dateObj.toLocaleTimeString('en-US', timeOpts);

          // Status Badge mapping
          let badgeClass = "badge-gray";
          if (viaje.Estado === "Pendiente") badgeClass = "badge-red";
          if (viaje.Estado === "Confirmado") badgeClass = "badge-green";
          if (viaje.Estado === "En curso") badgeClass = "badge-blue";
          if (viaje.Estado === "Finalizado") badgeClass = "badge-green";

          let actionButtons = '';
          if (this.currentUser.ID_rol == 2) {
            if (viaje.Estado === "Pendiente") {
                actionButtons = `<button class="btn-warning-sm" onclick="app.iniciarViaje(${viaje.ID_viaje})">Iniciar Viaje</button>`;
            } else if (viaje.Estado === "En curso") {
                actionButtons = `<button class="btn-success-sm" onclick="app.finalizarViaje(${viaje.ID_viaje})">Finalizar Viaje</button>`;
            }
          }

          const card = document.createElement("div");
          card.className = "card list-item";
          card.innerHTML = `
            <div class="item-header">
              <h4>${dateStr}</h4>
              <span class="time">${timeStr}</span>
            </div>
            <div class="item-body">
              <p class="route">
                ${this.formatStatusLocation(viaje.Origen)} <i class="fa-solid fa-arrow-right"></i> ${this.formatStatusLocation(viaje.Destino)}
              </p>
              <div class="item-footer">
                <span class="badge ${badgeClass}">${viaje.Estado}</span>
              </div>
              ${actionButtons}
            </div>
          `;
          container.appendChild(card);
        });

      } else {
        container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (error) {
      console.error('Error loading trips:', error);
      container.innerHTML = '<p style="text-align:center; color:red;">Error al cargar los viajes.</p>';
    }
  },

  async iniciarViaje(idViaje) {
    console.log("Iniciando viaje con ID:", idViaje);
    const confirmed = await this.showModal("Confirmar Inicio", "¿Deseas iniciar este viaje?", "Iniciar");
    if (!confirmed) return;
    try {
        const response = await fetch('api/actualizar_estado_viaje.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_viaje: idViaje, estado: 'En curso' })
        });
        const data = await response.json();
        if (data.success) {
            this.showAlert("Viaje iniciado", "success");
            this.loadTrips();
        } else {
            this.showAlert(data.message, "error");
        }
    } catch (e) {
        console.error(e);
        this.showAlert("Error al iniciar viaje", "error");
    }
  },

  async finalizarViaje(idViaje) {
    const confirmed = await this.showModal("Finalizar Viaje", "¿Deseas finalizar este viaje? El estado pasará a 'Finalizado'.", "Finalizar");
    if (!confirmed) return;
    try {
        const response = await fetch('api/actualizar_estado_viaje.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_viaje: idViaje, estado: 'Finalizado' })
        });
        const data = await response.json();
        if (data.success) {
            this.showAlert("Viaje finalizado correctamente", "success");
            this.loadTrips();
        } else {
            this.showAlert(data.message, "error");
        }
    } catch (e) {
        console.error(e);
        this.showAlert("Error al finalizar viaje", "error");
    }
  },

  async loadNextTrip() {
    if (!this.currentUser) return;
    
    const container = document.getElementById("home-trip-container");
    if (!container) return;

    try {
      let url = `obtener_proximo_viaje.php?id_usuario=${this.currentUser.ID_usuario}`;
      if (this.currentUser.ID_rol == 2) {
          url = `obtener_proximo_viaje.php?id_chofer=${this.currentUser.ID_usuario}`;
      }
      
      const response = await fetch(`api/obtener_proximo_viaje.php?id_usuario=${this.currentUser.ID_usuario}`);
      const data = await response.json();

      if (data.success && data.viaje) {
        const v = data.viaje;
        const dateObj = new Date(v.Fecha_inicio);
        const timeStr = dateObj.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
        
        container.innerHTML = `
          <div class="card trip-card main-trip">
            <div class="trip-info">
              <h3>En camino a: <strong id="home-trip-dest">${v.Destino}</strong></h3>
              <p class="time-route" id="home-trip-meta">
                <strong id="home-trip-time">${timeStr}</strong> &#8212; ${v.Origen} <i class="fa-solid fa-arrow-right"></i> ${v.Destino}
              </p>
            </div>
            <button class="btn-success" onclick="app.navTo('screen-map')">
              Ver Seguimiento
            </button>
          </div>
        `;
      } else {
        container.innerHTML = `
          <div class="card trip-card" style="text-align:center; padding: 2rem;">
            <p style="color:var(--text-gray); margin-bottom:1rem;">No tienes viajes próximos programados.</p>
            <button class="btn-primary-sm" onclick="app.navTo('screen-agendar')">Agendar uno ahora</button>
          </div>
        `;
      }
    } catch (error) {
      console.error('Error loading next trip:', error);
      container.innerHTML = '<p style="text-align:center; color:red;">Error al cargar próximo viaje.</p>';
    }
  },

  // Leaflet Integration (100% Gratis)
  map: null,
  userMarker: null,
  driverMarker: null,
  routingControl: null,
  watchId: null,
  partnerInterval: null,
  shouldCenter: true,
  partnerMarker: null,
  partnerData: null,
  savedPlacesMarkers: [],

  initMap() {
    if (typeof L === 'undefined') {
        console.error("Leaflet SDK no está cargado.");
        this.showAlert("Error: Leaflet no se pudo cargar. Revisa tu conexión a internet.", "error");
        return;
    }

    const mapElement = document.getElementById('map');
    if (!mapElement) return;

    this.shouldCenter = true;

    // Si ya existe el mapa, solo refrescar y seguir rastreando
    if (this.map) {
        this.map.invalidateSize();
        this.startTracking();
        this.startPartnerPolling();
        return;
    }

    // Inicializar mapa
    this.map = L.map('map').setView([20.6597, -103.3916], 15);

    // Mosaicos de OpenStreetMap (Gratis)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(this.map);

    this.startTracking();
    this.startPartnerPolling();
    this.loadMapPartnerInfo();
    this.setupMapClick();
    this.loadSavedPlacesMarkers();
  },

  async loadSavedPlacesMarkers() {
    if (!this.map || !this.currentUser) return;

    // Limpiar marcadores previos de lugares guardados
    if (this.placeMarkers && this.placeMarkers.length > 0) {
        this.placeMarkers.forEach(m => this.map.removeLayer(m));
    }
    this.placeMarkers = [];

    try {
        const response = await fetch(`api/obtener_direcciones.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();
        if (data.success && data.direcciones.length > 0) {
            data.direcciones.forEach(lugar => {
                const marker = L.circleMarker([lugar.Latitud, lugar.Longitud], {
                    radius: 8,
                    fillColor: '#FF4F87',
                    color: '#fff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.95
                }).addTo(this.map).bindPopup(`<strong>${lugar.Nombre}</strong>`);
                this.placeMarkers.push(marker);
            });
        }
    } catch(e) { console.error('Error loading place markers:', e); }
  },

  startTracking() {
    if (!navigator.geolocation) {
      this.showAlert("Tu navegador no soporta geolocalización.", "warning");
      return;
    }

    if (this.watchId) {
      navigator.geolocation.clearWatch(this.watchId);
    }

    this.watchId = navigator.geolocation.watchPosition(
      (position) => {
        const { latitude, longitude } = position.coords;
        console.log("Nueva posición detectada:", latitude, longitude);
        this.updateLeafletMapUI(latitude, longitude);
        this.syncLocationToDB(latitude, longitude);
      },
      (error) => {
        console.error("Error de geolocalización:", error);
        this.showAlert("No se pudo obtener tu ubicación. Activa el GPS.", "warning");
      },
      { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
    );
  },

  async syncLocationToDB(lat, lng, estado = 'activo') {
    if (!this.currentUser) return;
    try {
        await fetch('api/actualizar_ubicacion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id_usuario: this.currentUser.ID_usuario,
                latitud: lat,
                longitud: lng,
                estado: estado
            })
        });
    } catch (e) {
        console.error("Error al sincronizar ubicación:", e);
    }
  },

  startPartnerPolling() {
    if (this.partnerInterval) clearInterval(this.partnerInterval);
    
    // Polling cada 6 segundos
    this.partnerInterval = setInterval(() => {
        if (this.currentScreen === 'screen-map') {
            this.fetchPartnerLocation();
        } else {
            clearInterval(this.partnerInterval);
            this.partnerInterval = null;
        }
    }, 6000);
  },

  async fetchPartnerLocation() {
    if (!this.currentUser) return;
    try {
        const response = await fetch(`api/obtener_ubicacion_partner.php?id_usuario=${this.currentUser.ID_usuario}&id_rol=${this.currentUser.ID_rol}`);
        const data = await response.json();
        
        const statusEl = document.getElementById("map-partner-status");
        
        if (data.success && data.conectado) {
            // Usuario está logueado y activo
            if (statusEl) {
                statusEl.innerText = "Conectado ahora";
                statusEl.style.color = "var(--success)";
            }
            
            if (data.tiene_gps) {
                this.updatePartnerMarker(data.latitud, data.longitud, data.nombre);
            } else {
                // Está conectado pero aún no envía coordenadas
                if (statusEl) statusEl.innerText = "Conectado (Buscando GPS...)";
                if (this.partnerMarker) {
                    this.map.removeLayer(this.partnerMarker);
                    this.partnerMarker = null;
                }
            }
        } else {
            // No está conectado o no hay partner
            if (statusEl) {
                statusEl.innerText = "Desconectado";
                statusEl.style.color = "var(--text-muted)";
            }
            if (this.partnerMarker) {
                this.map.removeLayer(this.partnerMarker);
                this.partnerMarker = null;
            }
        }
    } catch (e) {
        console.error("Error al obtener ubicación del compañero:", e);
    }
  },

  updatePartnerMarker(lat, lng, nombre) {
    if (!this.map) return;
    const pos = [lat, lng];
    const label = this.currentUser.ID_rol == 1 ? `Chofer: ${nombre}` : `Cliente: ${nombre}`;

    if (!this.partnerMarker) {
        const carIcon = L.icon({
            iconUrl: 'https://cdn-icons-png.flaticon.com/512/3202/3202926.png',
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });
        this.partnerMarker = L.marker(pos, { icon: carIcon }).addTo(this.map).bindPopup(label);
    } else {
        this.partnerMarker.setLatLng(pos);
    }
  },

  async loadMapPartnerInfo() {
    if (!this.currentUser) return;
    
    // Si estamos en modo selección de mapa, no cargar partner
    if (this.mapPickMode) return;

    try {
        let url = '';
        if (this.currentUser.ID_rol == 1) {
            url = `obtener_chofer_asignado.php?id_usuario=${this.currentUser.ID_usuario}`;
        } else {
            url = `obtener_cliente_asignado.php?id_chofer=${this.currentUser.ID_usuario}`;
        }

        const response = await fetch(`api/obtener_chofer_asignado.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();

        const nameEl = document.getElementById("map-partner-name");
        const descEl = document.getElementById("map-partner-desc");
        const avatarEl = document.getElementById("map-partner-avatar");

        if (data.success && ((data.asignados && data.asignados.length > 0) || (data.clientes && data.clientes.length > 0))) {
            const partner = data.asignados ? data.asignados[0] : data.clientes[0];
            this.partnerData = partner;

            if (nameEl) nameEl.innerText = `${partner.Nombre} ${partner.Apellido}`;
            if (avatarEl) avatarEl.src = `https://ui-avatars.com/api/?name=${partner.Nombre}+${partner.Apellido}&background=random`;
            
            if (descEl) {
                if (this.currentUser.ID_rol == 1) {
                    descEl.innerText = `${partner.Marca} ${partner.Modelo} • ${partner.Placas}`;
                } else {
                    descEl.innerText = `Cliente asignado • ${partner.Telefono || 'Sin tel'}`;
                }
            }
        } else {
            if (nameEl) nameEl.innerText = "Sin asignar";
            if (descEl) descEl.innerText = "No tienes un compañero asignado todavía.";
        }

    } catch (e) {
        console.error("Error al cargar info del compañero para el mapa:", e);
    }
  },

  updateLeafletMapUI(userLat, userLng) {
    if (!this.map) return;

    const userPos = [userLat, userLng];

    // 1. Marcador Usuario
    if (!this.userMarker) {
      this.userMarker = L.circleMarker(userPos, {
        radius: 8,
        fillColor: "#3772ff",
        color: "#fff",
        weight: 2,
        opacity: 1,
        fillOpacity: 1
      }).addTo(this.map).bindPopup("Tú");
    } else {
      this.userMarker.setLatLng(userPos);
    }

    if (this.shouldCenter) {
      this.map.setView(userPos, 15);
      this.shouldCenter = false;
    }
  },

  updateRoute(origin, destination) {
    if (!L.Routing) return;

    // Si ya existe la ruta, la removemos para actualizarla
    if (this.routingControl) {
        this.map.removeControl(this.routingControl);
    }

    this.routingControl = L.Routing.control({
        waypoints: [
            L.latLng(origin[0], origin[1]),
            L.latLng(destination[0], destination[1])
        ],
        lineOptions: {
            styles: [{ color: '#3772ff', weight: 6 }]
        },
        createMarker: function() { return null; }, // No crear marcadores adicionales
        addWaypoints: false,
        draggableWaypoints: false,
        fitSelectedRoutes: false,
        show: false // No mostrar el panel de instrucciones
    }).addTo(this.map);
  },

  async loadHijos() {
    if (!this.currentUser) return;
    const container = document.getElementById("hijos-list-container");
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando...</p>';

    try {
      const response = await fetch(`api/obtener_ninios.php?id_usuario=${this.currentUser.ID_usuario}`);
      const data = await response.json();

      if (data.success) {
        if(data.ninios.length === 0) {
          container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">No tienes hijos registrados.</p>';
          return;
        }

        container.innerHTML = '';
        data.ninios.forEach(ninio => {
          const card = document.createElement("div");
          card.className = "card profile-menu-item";
          card.style.border = "none";
          card.style.marginBottom = "0.5rem";
          card.innerHTML = `
            <img src="https://ui-avatars.com/api/?name=${ninio.Nombre}+${ninio.Apellido}&background=E5E7EB" class="avatar-sm" style="margin-right: 1rem; border-radius: 50%;" />
            <span style="flex:1;">${ninio.Nombre} ${ninio.Apellido}</span>
          `;
          container.appendChild(card);
        });
      } else {
        container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (error) {
      console.error('Error loading hijos:', error);
      container.innerHTML = '<p style="text-align:center; color:red;">Error de conexión.</p>';
    }
  },

  async loadHijosForSelect() {
    if (!this.currentUser) return;
    const select = document.getElementById("viaje-ninio");
    select.innerHTML = '<option value="" disabled selected>Cargando hijos...</option>';

    try {
      const response = await fetch(`api/obtener_ninios.php?id_usuario=${this.currentUser.ID_usuario}`);
      const data = await response.json();

      if (data.success) {
        if (data.ninios.length === 0) {
           select.innerHTML = '<option value="" disabled selected>No tienes hijos registrados</option>';
           return;
        }
        select.innerHTML = '<option value="" disabled selected>Selecciona un hijo/a</option>';
        data.ninios.forEach(ninio => {
          const option = document.createElement("option");
          option.value = ninio.ID_ninio;
          option.textContent = `${ninio.Nombre} ${ninio.Apellido}`;
          select.appendChild(option);
        });
      }
    } catch (error) {
      console.error('Error loading hijos for dropdown:', error);
      select.innerHTML = '<option value="" disabled selected>Error al cargar</option>';
    }
  },

  async registrarHijo(e) {
    e.preventDefault();
    if (!this.currentUser) return;

    const nombre = document.getElementById("hijo-nombre").value;
    const apellido = document.getElementById("hijo-apellido").value;

    if (!nombre || !apellido) {
      this.showAlert("Por favor completa nombre y apellido.", "warning");
      return;
    }

    const btn = e.target;
    const originalText = btn.innerText;
    btn.innerText = "Guardando...";
    btn.style.opacity = "0.8";

    try {
      const response = await fetch('api/registrar_ninio.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_usuario: this.currentUser.ID_usuario,
          nombre: nombre,
          apellido: apellido
        })
      });

      const data = await response.json();

      if (data.success) {
        this.showAlert("Hijo registrado correctamente.", "success");
        document.getElementById("add-hijo-form").reset();
        this.navTo("screen-hijos");
      } else {
        this.showAlert(data.message, "error");
      }
    } catch (error) {
      console.error('Error adding child:', error);
      alert('Error al registrar el hijo.');
    } finally {
      btn.innerText = originalText;
      btn.style.opacity = "1";
    }
  },

  async registerChofer(e) {
    e.preventDefault();

    const data = {
      nombre: document.getElementById("ch-nombre").value,
      apellido: document.getElementById("ch-apellido").value,
      correo: document.getElementById("ch-correo").value,
      telefono: document.getElementById("ch-telefono").value,
      password: document.getElementById("ch-password").value,
      ine: document.getElementById("ch-ine").value,
      curp: document.getElementById("ch-curp").value,
      rfc: document.getElementById("ch-rfc").value,
      domicilio: document.getElementById("ch-domicilio").value,
      licencia: document.getElementById("ch-licencia").value,
      marca: document.getElementById("ch-marca").value,
      modelo: document.getElementById("ch-modelo").value,
      anio: document.getElementById("ch-anio").value,
      color: document.getElementById("ch-color").value,
      placas: document.getElementById("ch-placas").value
    };

    // Validacion rápida simple
    if (!data.nombre || !data.correo || !data.ine || !data.placas || !data.password) {
      this.showAlert("Por favor completa los campos principales.", "warning");
      return;
    }

    const btn = e.target;
    const originalText = btn.innerText;
    btn.innerText = "Registrando...";
    btn.style.opacity = "0.8";

    try {
      const response = await fetch('api/registrar_chofer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const res = await response.json();

      if (res.success) {
        this.showAlert("Chofer registrado correctamente. ¡Ahora puedes iniciar sesión!", "success");
        document.getElementById("register-chofer-form").reset();
        this.navTo("screen-login");
      } else {
        alert(res.message);
      }
    } catch (error) {
      console.error("Error al registrar chofer:", error);
      this.showAlert("Error de conexión al registrar chofer", "error");
    } finally {
      btn.innerText = originalText;
      btn.style.opacity = "1";
    }
  },

  async loadChoferes() {
    const container = document.getElementById("choferes-list-container");
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando choferes...</p>';

    try {
      const response = await fetch(`api/obtener_choferes.php`);
      const data = await response.json();

      if (data.success) {
        if (data.choferes.length === 0) {
          container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">No hay choferes disponibles.</p>';
          return;
        }

        container.innerHTML = '';
        data.choferes.forEach(chofer => {
          // You could generate dynamic ratings here, hardcoding 4.9 for UI continuity
          const initials = `${chofer.Nombre}+${chofer.Apellido}`;
          const card = document.createElement("div");
          card.className = "card driver-card";
          card.onclick = () => PickGoApp.viewDriverProfile(chofer); 
          
          card.innerHTML = `
            <img
              src="https://ui-avatars.com/api/?name=${initials}&background=E5E7EB"
              class="avatar-lg"
              alt="Avatar"
            />
            <div class="driver-data">
              <div class="driver-name-row">
                <h4>${chofer.Nombre} ${chofer.Apellido}</h4>
                <span class="rating"><i class="fa-solid fa-star"></i> ${chofer.Promedio_Calificacion > 0 ? chofer.Promedio_Calificacion : "Nuevo"}</span>
              </div>
              <p>Vehículo: ${chofer.Marca} ${chofer.Modelo}</p>
              <p class="driver-exp">Placas: <span style="font-weight: 500;">${chofer.Placas}</span></p>
            </div>
          `;
          container.appendChild(card);
        });
      } else {
         container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (error) {
      console.error('Error loading choferes:', error);
      container.innerHTML = '<p style="text-align:center; color:red;">Ocurrió un error al cargar choferes.</p>';
    }
  },

  viewDriverProfile(chofer) {
    document.getElementById('detail-driver-name').innerText = `${chofer.Nombre} ${chofer.Apellido}`;
    document.getElementById('detail-driver-phone').innerText = chofer.Telefono || 'Sin teléfono';
    document.getElementById('detail-driver-vehicle').innerText = `${chofer.Marca} ${chofer.Modelo} ${chofer.Anio}`;
    document.getElementById('detail-driver-color').innerText = `(${chofer.Color})`;
    document.getElementById('detail-driver-plates').innerText = chofer.Placas;
    document.getElementById('detail-driver-avatar').src = `https://ui-avatars.com/api/?name=${chofer.Nombre}+${chofer.Apellido}&background=E5E7EB`;
    
    // Configurar estrellas dinámicas para el perfil
    const ratingHtml = chofer.Promedio_Calificacion > 0 
      ? `<i class="fa-solid fa-star"></i> ${chofer.Promedio_Calificacion}`
      : `<i class="fa-solid fa-star"></i> Nuevo`;
    // Asumiendo que quisieramos mostrarlo en el perfil también,
    // en lugar del hardcoded 4 estrellas y media, lo podemos inyectar:
    const profileStrs = document.querySelector("#screen-driver-detail .stars");
    if(profileStrs) {
      if(chofer.Promedio_Calificacion > 0) {
        let starsHtml = '';
        let numInt = Math.floor(chofer.Promedio_Calificacion);
        for(let i=0; i<numInt; i++) starsHtml += '<i class="fa-solid fa-star"></i>';
        if(chofer.Promedio_Calificacion % 1 >= 0.5) starsHtml += '<i class="fa-solid fa-star-half-stroke"></i>';
        profileStrs.innerHTML = starsHtml + ` <span style="font-size: 0.9rem; color: #555;">(${chofer.Promedio_Calificacion})</span>`;
      } else {
        profileStrs.innerHTML = '<span style="font-size: 0.9rem; color: #555;">Sin calificaciones aún</span>';
      }
    }

    document.getElementById('btn-contratar-chofer').onclick = () => this.contratarChofer(chofer.ID_chofer);

    this.loadDriverReviews(chofer.ID_chofer);
    this.navTo('screen-driver-detail');
  },

  async loadDriverReviews(idChofer) {
    const container = document.getElementById("comments-container");
    container.innerHTML = '<p style="text-align:center; padding: 1rem;">Cargando reseñas...</p>';

    try {
      const response = await fetch(`api/obtener_resenas_chofer.php?id_chofer=${idChofer}`);
      const data = await response.json();

      if (data.success) {
        if (data.resenas.length === 0) {
          container.innerHTML = '<p style="text-align:center; color: var(--text-muted);">Este chofer aún no tiene reseñas.</p>';
          return;
        }

        container.innerHTML = data.resenas.map(r => {
          // Generar estrellas visuales
          let starsHtml = '';
          for(let i=1; i<=5; i++) {
            if(i <= parseInt(r.Puntuacion)) starsHtml += '<i class="fa-solid fa-star"></i>';
            else starsHtml += '<i class="fa-regular fa-star"></i>';
          }

          const comentarioTexto = r.Comentario && r.Comentario.trim() !== '' ? r.Comentario : '<em>Sin comentario adicional</em>';

          return `
            <div class="comment">
              <img src="https://ui-avatars.com/api/?name=Usuario+Anonimo" class="avatar-sm" />
              <div class="comment-text" style="width: 100%;">
                <div class="comment-head">
                  <strong>Usuario Anónimo</strong>
                  <span class="stars-sm" style="color: #fbbf24;">${starsHtml}</span>
                </div>
                <p style="margin-top: 5px; color: var(--text-dark);">${comentarioTexto}</p>
              </div>
            </div>
          `;
        }).join('');
      } else {
        container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (e) {
      console.error(e);
      container.innerHTML = '<p style="text-align:center; color:red;">Error al cargar reseñas.</p>';
    }
  },

  async contratarChofer(id_chofer) {
    if (!this.currentUser) return;
    try {
      const response = await fetch('api/contratar_chofer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ID_usuario: this.currentUser.ID_usuario, ID_chofer: id_chofer })
      });
      const data = await response.json();
      if (data.success) {
        this.showAlert("Chofer contratado exitosamente.", "success");
        this.navTo("screen-chofer-asignado");
      } else {
        this.showAlert(data.message, "error");
      }
    } catch(e) { console.error(e); this.showAlert("Error al conectar.", "error"); }
  },

  async loadChoferAsignado() {
    if (!this.currentUser) return;
    const container = document.getElementById("chofer-asignado-content");
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando...</p>';

    try {
      const response = await fetch(`api/obtener_chofer_asignado.php?id_usuario=${this.currentUser.ID_usuario}`);
      const data = await response.json();

      if (data.success) {
        if (data.asignados.length === 0) {
           container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">No tienes un chofer contratado actualmente. Ve a "Choferes" para buscar uno.</p>';
           return;
        }
        
        const chofer = data.asignados[0];
        // Note: chofer.ID_usuario refers to the driver's User ID (to send messages to)
        container.innerHTML = `
          <div class="card driver-profile-card">
            <img src="https://ui-avatars.com/api/?name=${chofer.Nombre}+${chofer.Apellido}&background=E5E7EB" class="avatar-xl" />
            <div class="profile-info">
              <h3>${chofer.Nombre} ${chofer.Apellido}</h3>
              <p><i class="fa-solid fa-phone text-green"></i> ${chofer.Telefono || 'Sin teléfono'}</p>
            </div>
            <hr class="divider" />
            <div class="profile-meta">
              <p><i class="fa-solid fa-car text-green"></i> ${chofer.Marca} ${chofer.Modelo} ${chofer.Anio} <span class="badge-gray">(${chofer.Color})</span></p>
              <p><span class="plates-large">${chofer.Placas}</span></p>
            </div>
            <hr class="divider" />
            <div style="display: flex; gap: 10px; margin-top: 15px;">
              <button class="btn-success" style="flex: 1;" onclick='app.abrirChat(${chofer.ID_chofer}, "${chofer.Nombre}", "${chofer.Apellido}")'>Abrir Chat</button>
              <button class="btn-primary" style="flex: 1; background-color: var(--danger);" onclick="app.abrirModalDespedir(${chofer.ID_chofer})">Despedir Chofer</button>
            </div>
          </div>
        `;
      } else {
        container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (e) { console.error(e); container.innerHTML = 'Error de conexión.'; }
  },

  async loadClienteAsignado() {
    if (!this.currentUser || this.currentUser.ID_rol != 2) return;
    const container = document.getElementById("cliente-asignado-content");
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando...</p>';

    try {
      const response = await fetch(`api/obtener_cliente_asignado.php?id_chofer=${this.currentUser.ID_usuario}`);
      const data = await response.json();

      if (data.success) {
        if (data.clientes.length === 0) {
           container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">Ningún usuario te ha contratado aún.</p>';
           return;
        }
        
        const cliente = data.clientes[0];
        container.innerHTML = `
          <div class="card driver-profile-card">
            <img src="https://ui-avatars.com/api/?name=${cliente.Nombre}+${cliente.Apellido}&background=0D8ABC&color=fff" class="avatar-xl" />
            <div class="profile-info">
              <h3>${cliente.Nombre} ${cliente.Apellido}</h3>
              <p><i class="fa-solid fa-phone text-green"></i> ${cliente.Telefono || 'Sin teléfono'}</p>
              <p><i class="fa-solid fa-envelope text-blue"></i> ${cliente.Correo}</p>
            </div>
            <hr class="divider" />
            <button class="btn-primary" onclick='app.abrirChat(${cliente.ID_usuario}, "${cliente.Nombre}", "${cliente.Apellido}")'>Chatear con cliente</button>
          </div>
        `;
      } else {
        container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
      }
    } catch (e) { console.error(e); container.innerHTML = 'Error de conexión.'; }
  },

  // --- LOGICA DE DESPIDO Y CALIFICACION ---
  abrirModalDespedir(idChofer) {
    this.choferADespedir = idChofer;
    this.calificacionActual = 5; // Por defecto 5 estrellas
    document.getElementById("comentario-despido").value = "";
    document.getElementById("modal-calificar-chofer").style.display = "block";
    document.getElementById("modal-container").classList.remove("hidden");
    
    // Resetear visual de estrellas
    const stars = document.querySelectorAll("#estrellas-calificacion .star-btn");
    stars.forEach(s => {
      s.classList.remove("fa-regular");
      s.classList.add("fa-solid");
      s.style.color = "#fbbf24"; // Color dorado
    });
  },

  cerrarModalDespedir(e) {
    if(e) e.preventDefault();
    this.choferADespedir = null;
    document.getElementById("modal-calificar-chofer").style.display = "none";
    document.getElementById("modal-container").classList.add("hidden");
  },

  async enviarDespidoYCalificacion(e) {
    if(e) e.preventDefault();
    if (!this.currentUser || !this.choferADespedir) return;

    const comentario = document.getElementById("comentario-despido").value;
    const btn = document.getElementById("btn-confirmar-despido");
    const originalText = btn.innerText;

    btn.innerText = "Procesando...";
    btn.disabled = true;

    try {
      const response = await fetch('api/despedir_y_calificar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_cliente: this.currentUser.ID_usuario,
          id_chofer: this.choferADespedir,
          puntuacion: this.calificacionActual,
          comentario: comentario
        })
      });

      const data = await response.json();

      if (data.success) {
        this.cerrarModalDespedir();
        this.showAlert("Chofer despedido y calificación enviada.", "success");
        this.navTo("screen-drivers"); // Redirigir a lista de choferes para forzar recarga
      } else {
        this.showAlert(data.message, "error");
      }
    } catch (error) {
      console.error("Error al despedir y calificar:", error);
      this.showAlert("Error de conexión.", "error");
    } finally {
      btn.innerText = originalText;
      btn.disabled = false;
    }
  },

  initStarRating() {
    const stars = document.querySelectorAll("#estrellas-calificacion .star-btn");
    stars.forEach(star => {
      star.addEventListener("click", (e) => {
        const value = parseInt(e.target.getAttribute("data-val"));
        this.calificacionActual = value;
        stars.forEach(s => {
          const sVal = parseInt(s.getAttribute("data-val"));
          if (sVal <= value) {
            s.classList.remove("fa-regular");
            s.classList.add("fa-solid");
            s.style.color = "#fbbf24"; 
          } else {
            s.classList.remove("fa-solid");
            s.classList.add("fa-regular");
            s.style.color = "#d1d5db";
          }
        });
      });
    });
  },
  // ----------------------------------------

  abrirChat(id_usuario, nombre, apellido) {
    this.currentChatUser = { ID_usuario: id_usuario, Nombre: nombre, Apellido: apellido };
    document.getElementById('chat-user-name').innerText = `${nombre} ${apellido}`;
    document.getElementById('chat-user-avatar').src = `https://ui-avatars.com/api/?name=${nombre}+${apellido}&background=random`;
    
    this.navTo("screen-chat");
    this.loadMessages();
    
    if(this.chatInterval) clearInterval(this.chatInterval);
    this.chatInterval = setInterval(() => this.loadMessages(), 3000);
  },

  async loadMessages() {
    if (!this.currentUser || !this.currentChatUser) return;
    try {
      const resp = await fetch(`api/obtener_mensajes.php?id_emisor=${this.currentUser.ID_usuario}&id_receptor=${this.currentChatUser.ID_usuario}`);
      const data = await resp.json();
      const container = document.getElementById("chat-messages-container");
      
      if(data.success) {
        container.innerHTML = '';
        data.mensajes.forEach(msg => {
          const div = document.createElement("div");
          // Comparación robusta usando Number para evitar problemas de tipos string/int
          const isSent = Number(msg.ID_emisor) === Number(this.currentUser.ID_usuario);
          div.className = "message " + (isSent ? "sent" : "received");
          div.innerHTML = `<p style="margin:0;">${msg.Mensaje}</p><span style="font-size:10px; opacity:0.7; display:block; text-align:right; margin-top:4px;">${msg.Hora}</span>`;
          container.appendChild(div);
        });
        container.scrollTop = container.scrollHeight;
      }
    } catch(e) { console.error(e); }
  },

  async sendMessage() {
    if (!this.currentUser || !this.currentChatUser) return;
    const input = document.getElementById("chat-input");
    const msg = input.value.trim();
    if(!msg) return;

    input.value = '';
    try {
      const resp = await fetch('api/enviar_mensaje.php', {
        method: 'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({
          id_emisor: this.currentUser.ID_usuario,
          id_receptor: this.currentChatUser.ID_usuario,
          mensaje: msg
        })
      });
      const data = await resp.json();
      if (!data.success) {
          console.error("Error al enviar:", data.message);
      }
      this.loadMessages();
    } catch(e) { 
      console.error("Error de red:", e); 
    }
  },

  handleChat(e) {
    if(e.key === 'Enter') this.sendMessage();
  },

  // Logic for Payment Methods
  togglePaymentFields() {
    const tipoSelect = document.getElementById("payment-tipo");
    const cardFields = document.getElementById("card-only-fields");
    if (!tipoSelect || !cardFields) return;
    
    if (tipoSelect.value === "tarjeta") {
        cardFields.style.display = "block";
    } else {
        cardFields.style.display = "none";
    }
  },

  async loadPaymentMethods() {
    if (!this.currentUser) return;
    const container = document.getElementById("cards-list-container");
    container.innerHTML = '<p style="text-align:center; padding: 1rem;">Cargando...</p>';

    try {
        const response = await fetch(`api/obtener_metodos_pago.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();

        if (data.success) {
            if (data.metodos.length === 0) {
                container.innerHTML = '<p style="text-align:center; padding: 1rem; color:var(--text-muted);">No tienes métodos de pago registrados.</p>';
                return;
            }

            container.innerHTML = '';
            data.metodos.forEach((mp) => {
                const div = document.createElement("div");
                div.className = "payment-card";
                
                let icon = mp.Tipo === "tarjeta" ? "fa-credit-card" : "fa-money-bill-1";
                let title = mp.Tipo === "tarjeta" ? `**** **** ${mp.Num_tarjeta.replace(/\s/g, '').slice(-4)}` : "Efectivo";
                let subtitle = mp.Tipo === "tarjeta" ? `Expira: ${mp.Fecha_vencimiento || 'N/A'}` : "Pago en persona";

                div.innerHTML = `
                    <i class="fa-solid ${icon}"></i>
                    <div class="card-details">
                        <h4>${title}</h4>
                        <p>${subtitle}</p>
                    </div>
                    <button class="icon-btn" onclick="PickGoApp.removeCard(${mp.ID_Mpago})" style="color:var(--danger); background:none; border:none;">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                `;
                container.appendChild(div);
            });
        } else {
            container.innerHTML = `<p style="text-align:center; color:red;">${data.message}</p>`;
        }
    } catch (e) {
        console.error(e);
        container.innerHTML = '<p style="text-align:center; color:red;">Error al cargar métodos de pago.</p>';
    }
  },

  async addCard(e) {
    if (e && typeof e.preventDefault === 'function') e.preventDefault();
    console.log("Iniciando addCard...");
    
    if (!this.currentUser) {
        this.showAlert("Debes iniciar sesión para agregar un método de pago.", "warning");
        return;
    }

    const tipoSelect = document.getElementById("payment-tipo");
    const tipo = tipoSelect ? tipoSelect.value : "tarjeta";
    
    const numInput = document.getElementById("card-number");
    const expInput = document.getElementById("card-expiry");
    const cvvInput = document.getElementById("card-cvv");

    const number = numInput ? numInput.value.trim().replace(/\s+/g, '') : '';
    const expiry = expInput ? expInput.value.trim() : '';
    const cvv = cvvInput ? cvvInput.value.trim() : '';

    console.log("Datos:", { tipo, number, expiry, cvv });

    if (tipo === "tarjeta" && (!number || !expiry || !cvv)) {
        this.showAlert("Por favor completa todos los datos de la tarjeta.", "warning");
        return;
    }

    // Buscar el botón para dar feedback
    let btn = e && e.target && e.target.tagName !== 'FORM' ? e.target : null;
    if (!btn) {
        const form = document.getElementById("payment-form");
        if (form) btn = form.querySelector('button');
    }

    const originalText = btn ? btn.innerText : "Guardar Método de Pago";
    if (btn) {
        btn.innerText = "Guardando...";
        btn.disabled = true;
    }

    try {
        const payload = {
            id_usuario: this.currentUser.ID_usuario,
            num_tarjeta: tipo === "tarjeta" ? number : null,
            fecha_vencimiento: tipo === "tarjeta" ? expiry : null,
            cvv: tipo === "tarjeta" ? cvv : null,
            tipo: tipo,
            estado: 'Activo'
        };

        const response = await fetch('api/registrar_pago.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();
        console.log("Respuesta del servidor:", data);

        if (data.success) {
            this.showAlert(data.message, "error");
            const form = document.getElementById("payment-form");
            if (form) form.reset();
            this.togglePaymentFields();
            this.loadPaymentMethods();
        } else {
            alert("Error: " + data.message);
        }
    } catch (e) {
        console.error("Error al guardar:", e);
        this.showAlert("Error de conexión al guardar método de pago.", "error");
    } finally {
        if (btn) {
            btn.innerText = originalText;
            btn.disabled = false;
        }
    }
  },

  async removeCard(idMpago) {
    if (!confirm("¿Deseas eliminar este método de pago?")) return;
    try {
        const response = await fetch('api/eliminar_metodo_pago.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_mpago: idMpago })
        });
        const data = await response.json();
        if (data.success) {
            this.showAlert("Método de pago eliminado.", "success");
            this.loadPaymentMethods();
        } else {
            this.showAlert(data.message, "error");
        }
    } catch (e) {
        console.error(e);
        this.showAlert("Error al eliminar método de pago.", "error");
    }
  },

  // LUGARES GUARDADOS
  async loadSavedPlaces() {
    if (!this.currentUser) return;
    const container = document.getElementById("saved-places-list");
    if (!container) return;
    container.innerHTML = '<p style="text-align:center; padding: 2rem;">Cargando...</p>';

    try {
        const response = await fetch(`api/obtener_direcciones.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();

        if (data.success) {
            if (data.direcciones.length === 0) {
                container.innerHTML = '<p style="text-align:center; padding: 2rem; color:var(--text-gray);">No tienes lugares guardados.</p>';
                return;
            }
            container.innerHTML = data.direcciones.map(l => `
                <div class="card place-card" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; margin-bottom: 0.8rem; border-radius: 12px;">
                    <div style="display:flex; align-items:center; gap: 12px;">
                        <i class="fa-solid fa-location-dot" style="color: var(--pink); font-size: 1.2rem;"></i>
                        <div>
                            <h4 style="margin:0; font-weight:600;">${l.Nombre}</h4>
                            <p style="margin:0; font-size:0.8rem; color:var(--text-muted);">${l.Direccion_Texto || (parseFloat(l.Latitud).toFixed(4) + ', ' + parseFloat(l.Longitud).toFixed(4))}</p>
                        </div>
                    </div>
                    <button class="icon-btn" onclick="app.deletePlace(${l.ID_direccion}, event)" style="color: var(--danger); background:none; border:none;">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            `).join('');
        }
    } catch (e) { console.error(e); }
  },

  async deletePlace(id, event) {
    if (event) event.stopPropagation();
    const confirmed = await this.showModal("¿Eliminar este lugar?");
    if (!confirmed) return;

    try {
        const response = await fetch('api/eliminar_direccion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_direccion: id })
        });
        const data = await response.json();
        if (data.success) {
            this.showAlert("Lugar eliminado", "success");
            this.loadSavedPlaces();
            // Refrescar mapa si existe
            if (this.map) this.loadSavedPlacesMarkers();
        }
    } catch (e) { console.error(e); }
  },

  async showAddPlaceModal() {
    const nombre = await this.promptCustom("¿Qué nombre le pondrás al lugar? (Ej. Casa, Escuela)");
    if (!nombre) return;

    this.showAlert("Toca el lugar en el mapa para guardarlo", "info");
    this.mapPickMode = {
        purpose: 'save_place',
        name: nombre
    };
    this.navTo('screen-map');
  },

  setupMapClick() {
    if (!this.map) return;
    this.map.on('click', async (e) => {
        if (!this.mapPickMode) return;

        const { lat, lng } = e.latlng;
        
        if (this.mapPickMode.purpose === 'save_place') {
            await this.savePlace(this.mapPickMode.name, lat, lng);
            this.mapPickMode = null;
            this.navTo('screen-saved-places');
        } else if (this.mapPickMode.purpose === 'pick_trip_location') {
            const targetId = this.mapPickMode.targetInput;
            const input = document.getElementById(targetId);
            if (input) {
                this.navTo('screen-agendar'); // Regresar rápido para el prompt
                const nombre = await this.promptCustom("¿Cómo llamarás a este lugar? (Opcional)");
                input.value = nombre || "Ubicación en mapa";
                input.setAttribute("data-lat", lat);
                input.setAttribute("data-lng", lng);
            }
            this.mapPickMode = null;
        }
    });
  },

  async savePlace(nombre, lat, lng) {
    try {
        const response = await fetch('api/guardar_direccion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id_usuario: this.currentUser.ID_usuario,
                nombre: nombre,
                latitud: lat,
                longitud: lng,
                direccion_texto: `${lat.toFixed(6)}, ${lng.toFixed(6)}`
            })
        });
        const data = await response.json();
        if (data.success) {
            this.showAlert("Lugar guardado", "success");
        }
    } catch (e) { console.error(e); }
  },

  formatStatusLocation(loc) {
      if (!loc) return "No especificado";
      // Regex para detectar coordenadas 21.123, -89.123
      const coordRegex = /^-?\d+\.\d+,\s*-?\d+\.\d+$/;
      if (coordRegex.test(loc.trim())) {
          return `<span style="font-size:0.85rem; color:var(--text-muted);"><i class="fa-solid fa-map-pin"></i> Ubicación en mapa</span>`;
      }
      return loc;
  },

  promptCustom(message) {
      return new Promise((resolve) => {
          const content = `
              <div style="padding: 1.5rem;">
                  <h3 style="margin-bottom:1rem; color:var(--text-dark);">${message}</h3>
                  <input type="text" id="prompt-input" style="width:100%; padding:0.8rem; border:1px solid #e2e8f0; border-radius:8px; font-size:1rem; outline:none; margin-bottom:1.5rem;" placeholder="Ej. Mi Casa" autofocus />
                  <div style="display:flex; gap:12px;">
                      <button class="btn-primary" id="prompt-ok" style="flex:1">Aceptar</button>
                      <button class="btn-gray" id="prompt-cancel" style="flex:1">Cancelar</button>
                  </div>
              </div>
          `;
          const modal = document.getElementById("modal-container");
          if (!modal) return resolve(null);
          modal.innerHTML = content;
          modal.classList.remove("hidden");

          const input = document.getElementById("prompt-input");
          input.focus();

          document.getElementById("prompt-ok").onclick = () => {
              const val = input.value;
              modal.classList.add("hidden");
              resolve(val);
          };
          document.getElementById("prompt-cancel").onclick = () => {
              modal.classList.add("hidden");
              resolve(null);
          };
      });
  },

  async pickFromMap(targetInput) {
      if (!this.currentUser) return;
      
      // Intentar obtener lugares guardados para ofrecer selección rápida
      try {
          const response = await fetch(`api/obtener_direcciones.php?id_usuario=${this.currentUser.ID_usuario}`);
          const data = await response.json();
          
          if (data.success && data.direcciones.length > 0) {
              // Mostrar modal de elección
              const content = `
                  <div style="padding: 1.5rem;">
                      <h3 style="margin-bottom:1rem; color:var(--text-dark);">Seleccionar ubicación</h3>
                      <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:1.5rem;">
                          ${data.direcciones.map(l => `
                              <button class="card place-card" style="text-align:left; padding:12px; border:1px solid #e2e8f0; border-radius:10px; cursor:pointer; width:100%; display:flex; align-items:center; gap:10px;" onclick="app.selectPlaceForTrip('${targetInput}', '${l.Nombre}', '${l.Latitud}', '${l.Longitud}')">
                                  <i class="fa-solid fa-location-dot" style="color:var(--primary);"></i>
                                  <div>
                                      <strong style="display:block;">${l.Nombre}</strong>
                                      <small style="color:var(--text-muted);">${l.Direccion_Texto || 'Ubicación guardada'}</small>
                                  </div>
                              </button>
                          `).join('')}
                      </div>
                      <button class="btn-primary" style="width:100%;" onclick="app.startMapPickMode('${targetInput}')">
                          <i class="fa-solid fa-map-pin"></i> Seleccionar en el mapa
                      </button>
                      <button class="btn-gray" style="width:100%; margin-top:10px;" onclick="document.getElementById('modal-container').classList.add('hidden')">
                          Cancelar
                      </button>
                  </div>
              `;
              const modal = document.getElementById("modal-container");
              modal.innerHTML = content;
              modal.classList.remove("hidden");
          } else {
              // Si no hay lugares, ir directo al mapa
              this.startMapPickMode(targetInput);
          }
      } catch (e) {
          this.startMapPickMode(targetInput);
      }
  },

  selectPlaceForTrip(targetId, nombre, lat, lng) {
      const input = document.getElementById(targetId);
      if (input) {
          input.value = nombre; 
          input.setAttribute("data-lat", lat);
          input.setAttribute("data-lng", lng);
      }
      document.getElementById("modal-container").classList.add("hidden");
  },

  startMapPickMode(targetInput) {
      document.getElementById("modal-container").classList.add("hidden");
      this.showAlert("Toca el lugar en el mapa", "info");
      this.mapPickMode = {
          purpose: 'pick_trip_location',
          targetInput: targetInput
      };
      this.navTo('screen-map');
  },

  async loadSavedPlacesMarkers() {
    if (!this.map || !this.currentUser) return;
    
    // Limpiar marcadores previos
    this.savedPlacesMarkers.forEach(m => this.map.removeLayer(m));
    this.savedPlacesMarkers = [];

    try {
        const response = await fetch(`api/obtener_direcciones.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();

        if (data.success && data.direcciones) {
            data.direcciones.forEach(l => {
                const marker = L.marker([l.Latitud, l.Longitud], {
                    icon: L.divIcon({
                        className: 'custom-div-icon',
                        html: `<div style="background-color: var(--primary); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                                <i class="fa-solid fa-location-dot" style="color: white; font-size: 14px;"></i>
                               </div>`,
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    })
                }).addTo(this.map);

                marker.bindPopup(`<strong style="color:var(--primary);">${l.Nombre}</strong><br><span style="font-size:0.8rem; color:var(--text-muted);">Lugar Guardado</span>`);
                this.savedPlacesMarkers.push(marker);
            });
        }
    } catch (e) {
        console.error("Error al cargar marcadores de lugares guardados:", e);
    }
  },

  logout() {
    if (this.currentUser) {
        this.syncLocationToDB(null, null, 'inactivo');
    }
    this.currentUser = null;
    localStorage.removeItem('pickgo_user');
    
    // Clear forms
    document.getElementById("login-email").value = "";
    document.getElementById("login-password").value = "";
    document.getElementById("register-form").reset();
    
    this.navTo("screen-login");
  },

  updateProfileUI() {
    if(!this.currentUser) return;
    
    // Update Home Greeting
    const greetingContainer = document.querySelector(".user-greeting span");
    if (greetingContainer) {
      greetingContainer.innerText = `Hola, ${this.currentUser.Nombre}`;
    }

    // Update Initials in Home Avatar
    const homeAvatar = document.querySelector(".user-greeting .avatar");
    if (homeAvatar) {
      homeAvatar.src = `https://ui-avatars.com/api/?name=${this.currentUser.Nombre}+${this.currentUser.Apellido}&background=0D8ABC&color=fff`;
    }

    // Update Profile Screen
    const profileName = document.querySelector(".profile-user-info h3");
    const profileEmail = document.querySelector(".profile-user-info p");
    const profileAvatar = document.querySelector(".profile-user-card .avatar-xl");

    if (profileName) profileName.innerText = `${this.currentUser.Nombre} ${this.currentUser.Apellido}`;
    if (profileEmail) profileEmail.innerText = this.currentUser.Correo;
    if (profileAvatar) profileAvatar.src = `https://ui-avatars.com/api/?name=${this.currentUser.Nombre}+${this.currentUser.Apellido}&background=0D8ABC&color=fff`;

    // Visibilidad del menú por rol
    const itemHijos = document.getElementById("profile-hijos");
    const itemChofer = document.getElementById("profile-chofer-asignado");
    const itemCliente = document.getElementById("profile-cliente-asignado");

    if (this.currentUser.ID_rol == 2) {
        if(itemHijos) itemHijos.style.display = "none";
        if(itemChofer) itemChofer.style.display = "none";
        if(itemCliente) itemCliente.style.display = "flex";
    } else {
        if(itemHijos) itemHijos.style.display = "flex";
        if(itemChofer) itemChofer.style.display = "flex";
        if(itemCliente) itemCliente.style.display = "none";
    }
  },

  scrollToBottom() {
    const chatMessages = document.getElementById("chat-messages-container");
    if (chatMessages) {
        // Un pequeño timeout asegura que el DOM se haya renderizado
        setTimeout(() => {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }, 50);
    }
  },

  async loadQuickSavedPlaces() {
    const container = document.getElementById("quick-saved-places");
    if (!container) return;
    container.innerHTML = "";

    try {
        const response = await fetch(`api/obtener_direcciones.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await response.json();
        if (data.success && data.direcciones.length > 0) {
            container.innerHTML = `<label style="width:100%; font-size:0.8rem; color:var(--text-muted); margin-bottom:4px;">Usar lugar guardado:</label>` + 
                data.direcciones.map(l => `
                    <div class="pill-place" onclick="app.fillTripAddress('${l.Nombre}', '${l.Latitud}', '${l.Longitud}')">
                        <i class="fa-solid fa-location-dot"></i> ${l.Nombre}
                    </div>
                `).join('');
        }
    } catch (e) { console.error(e); }
  },

  async openAutomaticChat() {
    if (this.chatInterval) return;
    console.log("Iniciando chat automático para rol:", this.currentUser.ID_rol);

    try {
        let partnerId = null;
        let partnerName = "";
        let partnerLastName = "";

        if (this.currentUser.ID_rol == 2) {
            const response = await fetch(`api/obtener_cliente_asignado.php?id_chofer=${this.currentUser.ID_usuario}`);
            const data = await response.json();
            if (data.success && data.clientes && data.clientes.length > 0) {
                const cliente = data.clientes[0];
                partnerId = cliente.ID_usuario;
                partnerName = cliente.Nombre;
                partnerLastName = cliente.Apellido;
            }
        } else {
            const response = await fetch(`api/obtener_chofer_asignado.php?id_usuario=${this.currentUser.ID_usuario}`);
            const data = await response.json();
            if (data.success && data.asignados && data.asignados.length > 0) {
                const chofer = data.asignados[0];
                partnerId = chofer.ID_chofer;
                partnerName = chofer.Nombre;
                partnerLastName = chofer.Apellido;
            }
        }

        if (partnerId) {
            console.log("Partner encontrado:", partnerId, partnerName);
            this.abrirChat(partnerId, partnerName, partnerLastName);
        } else {
            console.log("No se encontró partner asignado para chat automático.");
            document.getElementById("chat-user-name").innerText = "Sin chat activo";
            document.getElementById("chat-messages-container").innerHTML = '<p style="text-align:center; padding:2rem; color:var(--text-muted);">No tienes un conductor o cliente asignado todavía.</p>';
        }
    } catch (e) {
        console.error("Error al cargar chat automático:", e);
    }
  },

  toggleDarkMode() {
    const isDark = document.body.classList.toggle('dark-mode');
    localStorage.setItem('pickgo_darkmode', isDark);
    this.showAlert(isDark ? "Modo Oscuro activado" : "Modo Claro activado", "info");
  },

  async openEditProfile() {
    if (!this.currentUser) return;
    this.navTo('screen-edit-profile');

    // Llenar datos básicos
    document.getElementById("edit-nombre").value = this.currentUser.Nombre;
    document.getElementById("edit-apellido").value = this.currentUser.Apellido;
    document.getElementById("edit-telefono").value = this.currentUser.Telefono;

    // Cargar hijos
    const hijosContainer = document.getElementById("edit-hijos-list");
    hijosContainer.innerHTML = "<small>Cargando hijos...</small>";
    try {
        const res = await fetch(`api/obtener_ninios.php?id_usuario=${this.currentUser.ID_usuario}`);
        const data = await res.json();
        if (data.success && data.ninios.length > 0) {
            hijosContainer.innerHTML = data.ninios.map(h => `
                <div style="font-size:0.9rem; padding:4px 0; border-bottom:1px solid var(--border);">
                    <i class="fa-solid fa-child" style="color:var(--primary);"></i> ${h.Nombre} ${h.Apellido}
                </div>
            `).join('');
        } else {
            hijosContainer.innerHTML = "<small>No tienes hijos registrados.</small>";
        }
    } catch (e) { hijosContainer.innerHTML = "<small>Error al cargar hijos.</small>"; }

    // Cargar chofer asignado (si es cliente)
    const choferSection = document.getElementById("edit-chofer-info");
    if (this.currentUser.ID_rol == 1) {
        choferSection.style.display = "block";
        const content = document.getElementById("edit-chofer-detail");
        content.innerHTML = "<small>Buscando chofer...</small>";
        try {
            const res = await fetch(`api/obtener_chofer_asignado.php?id_usuario=${this.currentUser.ID_usuario}`);
            const data = await res.json();
            if (data.success && data.asignados && data.asignados.length > 0) {
                const c = data.asignados[0];
                content.innerHTML = `
                    <div class="card" style="margin-top:10px; padding:10px;">
                        <strong>${c.Nombre} ${c.Apellido}</strong><br>
                        <small>${c.Marca} ${c.Modelo} (${c.Color})</small><br>
                        <small>Placas: ${c.Placas}</small>
                    </div>
                `;
            } else {
                content.innerHTML = "<small>Sin chofer asignado.</small>";
            }
        } catch (e) { content.innerHTML = "<small>Error al cargar chofer.</small>"; }
    } else {
        choferSection.style.display = "none";
    }

    // Estado del dark mode sync
    document.getElementById("dark-mode-toggle").checked = document.body.classList.contains('dark-mode');
  },

  fillTripAddress(nombre, lat, lng) {
      const origen = document.getElementById("viaje-origen");
      const destino = document.getElementById("viaje-destino");
      const target = !origen.value ? origen : destino;
      
      target.value = nombre;
      if (lat && lng) {
          target.setAttribute("data-lat", lat);
          target.setAttribute("data-lng", lng);
      }
  },

  async guardarPerfil() {
    if (!this.currentUser) return;

    const nombre   = document.getElementById("edit-nombre").value.trim();
    const apellido = document.getElementById("edit-apellido").value.trim();
    const telefono = document.getElementById("edit-telefono").value.trim();

    if (!nombre || !apellido) {
        this.showAlert("El nombre y apellido son obligatorios.", "warning");
        return;
    }

    const btn = document.getElementById("btn-guardar-perfil");
    const originalText = btn ? btn.innerText : "Guardar Cambios";
    if (btn) { btn.innerText = "Guardando..."; btn.disabled = true; }

    try {
        const response = await fetch("api/actualizar_perfil.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                id_usuario: this.currentUser.ID_usuario,
                nombre,
                apellido,
                telefono
            })
        });
        const data = await response.json();

        if (data.success) {
            // Actualizar sesión local
            this.currentUser.Nombre   = data.usuario.Nombre;
            this.currentUser.Apellido = data.usuario.Apellido;
            this.currentUser.Telefono = data.usuario.Telefono;
            localStorage.setItem("pickgo_user", JSON.stringify(this.currentUser));

            // Refrescar nombre en el header de perfil
            this.updateProfileUI();
            this.showAlert("Perfil actualizado correctamente.", "success");
        } else {
            this.showAlert(data.message || "Error al guardar.", "error");
        }
    } catch (e) {
        console.error(e);
        this.showAlert("Error de conexión.", "error");
    } finally {
        if (btn) { btn.innerText = originalText; btn.disabled = false; }
    }
  },
};

// Exportar globalmente INMEDIATAMENTE para que los onclick funcionen
window.app = PickGoApp;
window.PickGoApp = PickGoApp;

// Start app
document.addEventListener("DOMContentLoaded", () => {
  PickGoApp.init();
});
