// The time zone map of filament-i18n's TimezonePicker, an Alpine component Filament loads on demand
// (x-load), so it also works when the picker appears after a Livewire update. Leaflet is loaded
// the same way, once per page.

const LEAFLET_CSS = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'
const LEAFLET_CSS_INTEGRITY = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY='
const LEAFLET_JS = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
const LEAFLET_JS_INTEGRITY = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo='

let leafletLoading = null

function loadLeaflet() {
    if (typeof window.L !== 'undefined') {
        return Promise.resolve()
    }

    leafletLoading ??= new Promise((resolve, reject) => {
        const stylesheet = document.createElement('link')
        stylesheet.rel = 'stylesheet'
        stylesheet.href = LEAFLET_CSS
        stylesheet.integrity = LEAFLET_CSS_INTEGRITY
        stylesheet.crossOrigin = 'anonymous'
        document.head.appendChild(stylesheet)

        const script = document.createElement('script')
        script.src = LEAFLET_JS
        script.integrity = LEAFLET_JS_INTEGRITY
        script.crossOrigin = 'anonymous'
        script.onload = () => resolve()
        script.onerror = () => {
            leafletLoading = null
            reject(new Error('Leaflet failed to load'))
        }
        document.head.appendChild(script)
    })

    return leafletLoading
}

export default function timezoneSelector(initialTimezone, statePath) {
    return {
        selectedTimezone: initialTimezone || '',
        map: null,
        timezoneLayer: null,
        selectedLayer: null,
        currentTime: '',
        utcOffset: '',
        timeInterval: null,
        statePath: statePath,
        
        init() {
            console.log('TimezoneSelector initialized with timezone:', this.selectedTimezone);
            
            this.setupLeafletErrorHandling();
            
            loadLeaflet()
                .then(() => this.$nextTick(() => this.initLeafletMap()))
                .catch(() => this.showMapError());
            
            this.updateTimeDisplay();
            this.timeInterval = setInterval(() => {
                this.updateTimeDisplay();
            }, 1000);
        },
        
        destroy() {
            if (this.timeInterval) {
                clearInterval(this.timeInterval);
            }
            if (this.zIndexObserver) {
                this.zIndexObserver.disconnect();
                this.zIndexObserver = null;
            }
            if (this.map) {
                this.map.remove();
                this.map = null;
            }
        },
        
        updateTimeDisplay() {
            this.currentTime = this.getCurrentTime();
            this.utcOffset = this.getUtcOffset();
        },
        
        setupLeafletErrorHandling() {
            window.addEventListener('error', (event) => {
                if (event.message && event.message.includes('offsetWidth')) {
                    console.log('Caught Leaflet DOM error, preventing crash:', event.message);
                    event.preventDefault();
                    event.stopPropagation();
                    return false;
                }
            });
        },
        
        showMapError() {
            const mapContainer = document.getElementById('timezone-map');
            if (mapContainer) {
                mapContainer.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500"><div class="text-center"><div class="text-gray-400 mb-2">🗺️</div><div class="font-medium">Interactive Map</div><div class="text-sm text-gray-400 mt-1">Click on timezone regions below to select</div></div></div>';
            }
        },
        
        initLeafletMap() {
            if (this.map) {
                try {
                    this.map.remove();
                } catch (e) {
                    console.log('Error removing old map:', e);
                }
                this.map = null;
            }
            
            const mapContainer = document.getElementById('timezone-map');
            if (!mapContainer) {
                console.error('Map container not found');
                this.showMapError();
                return;
            }
            
            mapContainer.innerHTML = '';
            mapContainer.style.height = '400px';
            mapContainer.style.width = '100%';
            mapContainer.style.display = 'block';
            mapContainer.style.position = 'relative';
            // Ensure the class is maintained for CSS targeting
            mapContainer.classList.add('timezone-map-container');
            
            // Create unique ID to avoid conflicts
            const mapId = 'timezone-map-' + Date.now();
            mapContainer.id = mapId;
            
            this.$nextTick(() => {
                setTimeout(() => {
                    this.createMapInstance(mapContainer, mapId);
                }, 200);
            });
        },
        
        createMapInstance(mapContainer, mapId) {
            try {
                this.map = L.map(mapId, {
                    preferCanvas: true,
                    zoomControl: false,
                    attributionControl: true,
                    dragging: false,
                    touchZoom: false,
                    doubleClickZoom: false,
                    scrollWheelZoom: false,
                    boxZoom: false,
                    keyboard: false,
                    zoomSnap: 0.5,
                    zoomDelta: 1,
                    minZoom: 1.5,
                    maxZoom: 1.5
                }).setView([20, 0], 1.5);
                
                this.continueMapInitialization();
            } catch (error) {
                console.error('Error creating Leaflet map:', error);
                this.showMapError();
            }
        },
        
        async continueMapInitialization() {
            if (!this.map) return;
            
            try {
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 18,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(this.map);
            } catch (error) {
                console.error('Error adding tile layer:', error);
                this.showMapError();
                return;
            }
            
            try {
                await this.addTimezoneLayer();
            } catch (error) {
                console.error('Error adding timezone layer:', error);
            }
            
            setTimeout(() => {
                if (this.map) {
                    this.map.invalidateSize();
                    // Force z-index override after map is fully initialized
                    this.overrideLeafletZIndex();
                    
                    // Set up observer to catch dynamically created elements
                    this.setupZIndexObserver();
                }
            }, 200);
        },
        
        overrideLeafletZIndex() {
            // Override any inline z-index styles that Leaflet sets
            const mapContainer = document.getElementById(this.map.getContainer().id)?.closest('.timezone-map-container') || 
                                 document.querySelector('.timezone-map-container');
            if (mapContainer) {
                const allElements = mapContainer.querySelectorAll('*');
                allElements.forEach((el) => {
                    const zIndex = parseInt(el.style.zIndex || window.getComputedStyle(el).zIndex || '0');
                    if (zIndex > 20) {
                        el.style.setProperty('z-index', '20', 'important');
                    }
                });
                
                // Also check for Leaflet panes that might be direct children
                const leafletPanes = document.querySelectorAll('.leaflet-pane, .leaflet-container, .leaflet-control-container');
                leafletPanes.forEach((pane) => {
                    if (mapContainer.contains(pane)) {
                        const zIndex = parseInt(pane.style.zIndex || window.getComputedStyle(pane).zIndex || '0');
                        if (zIndex > 20) {
                            pane.style.setProperty('z-index', '20', 'important');
                        }
                    }
                });
            }
        },
        
        setupZIndexObserver() {
            const mapContainer = document.querySelector('.timezone-map-container');
            if (!mapContainer || !window.MutationObserver) return;
            
            const observer = new MutationObserver(() => {
                this.overrideLeafletZIndex();
            });
            
            observer.observe(mapContainer, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
            
            // Store observer for cleanup
            this.zIndexObserver = observer;
        },
        
        async addTimezoneLayer() {
            try {
                console.log('Loading timezone GeoJSON data...');
                const response = await fetch('/data/timezones-tiny.geojson');
                if (!response.ok) {
                    throw new Error(`Failed to load timezone data: ${response.status}`);
                }
                const timezoneData = await response.json();
                console.log(`Loaded ${timezoneData.features.length} timezone regions`);
                
                this.timezoneLayer = L.geoJSON(timezoneData, {
                    style: (feature) => {
                        const isSelected = this.selectedTimezone === feature.properties.tzid;
                        return {
                            color: isSelected ? '#10b981' : '#3b82f6',
                            weight: isSelected ? 2 : 1,
                            opacity: 0.6,
                            fillColor: isSelected ? '#34d399' : '#60a5fa',
                            fillOpacity: isSelected ? 0.4 : 0.15
                        };
                    },
                    onEachFeature: (feature, layer) => {
                        const tzid = feature.properties.tzid;
                        
                        if (this.selectedTimezone === tzid) {
                            this.selectedLayer = layer;
                            console.log('Initial timezone highlighted:', tzid);
                        }
                        
                        layer.bindTooltip(tzid, {
                            permanent: false,
                            direction: 'top',
                            sticky: true,
                            className: 'timezone-tooltip'
                        });
                        
                        layer.on('click', (e) => {
                            console.log('Layer clicked:', tzid);
                            L.DomEvent.stopPropagation(e);
                            
                            this.map.eachLayer((l) => {
                                if (l.getTooltip && l.getTooltip()) {
                                    l.closeTooltip();
                                }
                            });
                            
                            if (this.selectedLayer && this.selectedLayer !== layer) {
                                this.selectedLayer.setStyle({
                                    fillOpacity: 0.15,
                                    weight: 1,
                                    color: '#3b82f6',
                                    fillColor: '#60a5fa'
                                });
                            }
                            
                            layer.setStyle({
                                fillOpacity: 0.4,
                                weight: 2,
                                color: '#10b981',
                                fillColor: '#34d399'
                            });
                            
                            this.selectedLayer = layer;
                            this.selectTimezone(tzid);
                        });
                        
                        layer.on('mouseover', () => {
                            if (this.selectedLayer !== layer) {
                                layer.setStyle({
                                    fillOpacity: 0.3,
                                    weight: 2,
                                    color: '#2563eb'
                                });
                            }
                        });
                        
                        layer.on('mouseout', () => {
                            if (this.selectedLayer !== layer) {
                                layer.setStyle({
                                    fillOpacity: 0.15,
                                    weight: 1,
                                    color: '#3b82f6'
                                });
                            }
                        });
                    }
                }).addTo(this.map);
                console.log('Timezone layer added successfully');
            } catch (error) {
                console.error('Error loading timezone layer:', error);
            }
        },
        
        selectTimezone(timezone) {
            console.log('Selecting timezone:', timezone);
            this.selectedTimezone = timezone;
            this.$wire.set(this.statePath, timezone);
        },
        
        getCurrentTime() {
            if (!this.selectedTimezone) return '';
            
            try {
                const now = new Date();
                return now.toLocaleTimeString('en-US', {
                    timeZone: this.selectedTimezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
            } catch (e) {
                return '';
            }
        },
        
        getUtcOffset() {
            if (!this.selectedTimezone) return '';
            
            try {
                const now = new Date();
                const formatter = new Intl.DateTimeFormat('en-US', {
                    timeZone: this.selectedTimezone,
                    timeZoneName: 'shortOffset'
                });
                
                const parts = formatter.formatToParts(now);
                const timeZonePart = parts.find(part => part.type === 'timeZoneName');
                
                if (timeZonePart) {
                    return timeZonePart.value.replace('GMT', 'UTC');
                }
                
                const utcDate = new Date(now.toLocaleString('en-US', { timeZone: 'UTC' }));
                const tzDate = new Date(now.toLocaleString('en-US', { timeZone: this.selectedTimezone }));
                const offset = (tzDate - utcDate) / (1000 * 60 * 60);
                const sign = offset >= 0 ? '+' : '-';
                const hours = Math.floor(Math.abs(offset));
                const minutes = Math.round((Math.abs(offset) - hours) * 60);
                
                return `UTC${sign}${hours}${minutes > 0 ? ':' + String(minutes).padStart(2, '0') : ''}`;
            } catch (e) {
                return '';
            }
        }
    };
}
