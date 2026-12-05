// The time zone map below filament-i18n's TimezonePicker (a searchable select): an Alpine component
// Filament loads on demand (x-load), so it also works when the picker appears after a Livewire update.
// It follows the select's state through $wire and sets it on a click. Leaflet is bundled (npm,
// `npm run build`), so the page fetches nothing from outside: no CDN, no map tiles. The regions are
// drawn in an equirectangular projection; the select is the accessible control, the map is hidden
// from screen readers.

import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

const BOUNDS = [[-60, -180], [85, 180]]
const ASPECT = (BOUNDS[1][0] - BOUNDS[0][0]) / 360

const CITIES = [
    ['America/Los_Angeles', 34.05, -118.24],
    ['America/New_York', 40.71, -74.01],
    ['America/Sao_Paulo', -23.55, -46.63],
    ['Europe/London', 51.51, -0.13],
    ['Europe/Berlin', 52.52, 13.4],
    ['Africa/Cairo', 30.04, 31.24],
    ['Europe/Moscow', 55.76, 37.62],
    ['Asia/Dubai', 25.2, 55.27],
    ['Asia/Kolkata', 22.57, 88.36],
    ['Asia/Shanghai', 31.23, 121.47],
    ['Asia/Tokyo', 35.68, 139.69],
    ['Australia/Sydney', -33.87, 151.21],
]

const COLOURS = {
    light: {
        sea: '#dbeafe',
        land: '#ffffff',
        border: '#3b82f6',
        hoverLand: '#bfdbfe',
        hoverSea: '#60a5fa',
        hoverBorder: '#2563eb',
        selected: '#34d399',
        selectedBorder: '#10b981',
        city: '#1e293b',
        cityHalo: '#ffffff',
        strip: '#64748b',
    },
    dark: {
        sea: '#0f172a',
        land: '#334155',
        border: '#60a5fa',
        hoverLand: '#1e3a8a',
        hoverSea: '#1d4ed8',
        hoverBorder: '#93c5fd',
        selected: '#059669',
        selectedBorder: '#34d399',
        city: '#f8fafc',
        cityHalo: '#0f172a',
        strip: '#94a3b8',
    },
}

// The map's zero-offset sea regions; the select offers them as "UTC".
const UTC_ALIASES = ['Etc/UTC', 'Etc/GMT']

export function cityName(timezone) {
    return timezone.split('/').pop().replaceAll('_', ' ')
}

export function utcOffset(timezone, date = new Date()) {
    try {
        const name = new Intl.DateTimeFormat('en', { timeZone: timezone, timeZoneName: 'shortOffset' })
            .formatToParts(date)
            .find((part) => part.type === 'timeZoneName')?.value ?? ''
        const offset = name.replace('GMT', '').replace('-', '−')

        return offset === '' || offset === '+0' ? 'UTC±0' : `UTC${offset}`
    } catch (error) {
        return ''
    }
}

export default function timezoneSelector(statePath, regionsUrl, attribution, hour12 = false, offered = []) {
    return {
        selectedTimezone: '',
        statePath,
        currentTime: '',
        utcOffset: '',
        map: null,
        regions: null,
        selectedLayer: null,
        decorations: null,
        resizeObserver: null,
        themeObserver: null,
        timer: null,

        init() {
            this.selectedTimezone = this.$wire.get(this.statePath) || ''
            this.$wire.$watch(this.statePath, (timezone) => {
                this.selectedTimezone = timezone || ''
            })

            this.updateTime()
            this.timer = setInterval(() => this.updateTime(), 1000)

            this.$watch('selectedTimezone', (timezone) => {
                this.updateTime()
                this.highlight(timezone)
            })

            this.$nextTick(() => this.createMap())
        },

        destroy() {
            clearInterval(this.timer)
            this.resizeObserver?.disconnect()
            this.themeObserver?.disconnect()
            this.map?.remove()
            this.map = null
        },

        selectTimezone(timezone) {
            timezone = UTC_ALIASES.includes(timezone) ? 'UTC' : timezone

            // A region whose zone the server does not know (newer than its time zone data) is not offered.
            if (timezone !== '' && !this.isOffered(timezone)) return

            this.selectedTimezone = timezone
            // Deferred: the select follows on the client; the value is sent with the form.
            this.$wire.set(this.statePath, timezone, false)
        },

        isOffered(timezone) {
            return offered.length === 0 || offered.includes(timezone)
        },

        isSelected(timezone) {
            return timezone === this.selectedTimezone || (this.selectedTimezone === 'UTC' && UTC_ALIASES.includes(timezone))
        },

        updateTime() {
            if (!this.selectedTimezone) {
                this.currentTime = ''
                this.utcOffset = ''

                return
            }

            try {
                this.currentTime = new Date().toLocaleTimeString(document.documentElement.lang || undefined, {
                    timeZone: this.selectedTimezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12,
                })
            } catch (error) {
                this.currentTime = ''
            }

            this.utcOffset = utcOffset(this.selectedTimezone)
        },

        colours() {
            return document.documentElement.classList.contains('dark') ? COLOURS.dark : COLOURS.light
        },

        async createMap() {
            const container = this.$refs.map
            if (!container || this.map) return

            this.map = L.map(container, {
                crs: L.CRS.EPSG4326,
                zoomControl: false,
                attributionControl: true,
                dragging: false,
                touchZoom: false,
                doubleClickZoom: false,
                scrollWheelZoom: false,
                boxZoom: false,
                keyboard: false,
                zoomSnap: 0,
            })
            this.map.attributionControl.setPrefix(false)
            if (attribution) this.map.attributionControl.addAttribution(attribution)

            // The container may be hidden at first (small screens, a collapsed section): fit once it has a size.
            this.resizeObserver = new ResizeObserver(() => this.fit())
            this.resizeObserver.observe(container)
            this.themeObserver = new MutationObserver(() => this.applyTheme())
            this.themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

            try {
                const response = await fetch(regionsUrl)
                if (!response.ok) throw new Error(`HTTP ${response.status}`)
                this.addRegions(await response.json())
            } catch (error) {
                this.$refs.mapError?.classList.remove('hidden')
            }

            this.fit()
            this.applyTheme()
        },

        fit() {
            const container = this.$refs.map
            if (!this.map || !container || container.clientWidth === 0) return

            container.style.height = `${Math.round(container.clientWidth * ASPECT)}px`
            this.map.invalidateSize()
            this.map.setMinZoom(0)
            this.map.setMaxZoom(18)
            this.map.fitBounds(BOUNDS, { animate: false })
            this.map.setMinZoom(this.map.getZoom())
            this.map.setMaxZoom(this.map.getZoom())
            this.drawDecorations()
        },

        addRegions(data) {
            this.regions = L.geoJSON(data, {
                style: (feature) => this.regionStyle(feature.properties.tzid),
                onEachFeature: (feature, layer) => {
                    const timezone = feature.properties.tzid

                    if (this.isSelected(timezone)) this.selectedLayer = layer

                    layer.bindTooltip(() => this.tooltipFor(timezone), { sticky: true, direction: 'auto', offset: [0, 0], className: 'timezone-tooltip' })
                    layer.on('click', () => this.selectTimezone(timezone))
                    layer.on('mouseover', () => {
                        if (layer !== this.selectedLayer) layer.setStyle(this.regionStyle(timezone, 'hover'))
                    })
                    layer.on('mouseout', () => {
                        if (layer !== this.selectedLayer) layer.setStyle(this.regionStyle(timezone))
                    })
                },
            }).addTo(this.map)
        },

        highlight(timezone) {
            if (!this.regions) return

            this.selectedLayer = null
            this.regions.eachLayer((layer) => {
                if (this.isSelected(layer.feature.properties.tzid)) this.selectedLayer = layer
                layer.setStyle(this.regionStyle(layer.feature.properties.tzid))
            })
            this.selectedLayer?.bringToFront()
        },

        regionStyle(timezone, state = null) {
            const colours = this.colours()
            const sea = timezone.startsWith('Etc/')
            state ??= this.isSelected(timezone) ? 'selected' : 'normal'

            if (state === 'selected') {
                return { color: colours.selectedBorder, weight: 2, opacity: 0.9, fillColor: colours.selected, fillOpacity: 0.6 }
            }

            if (state === 'hover') {
                return sea
                    ? { color: colours.hoverBorder, weight: 1, opacity: 0.5, fillColor: colours.hoverSea, fillOpacity: 0.25 }
                    : { color: colours.hoverBorder, weight: 2, opacity: 0.8, fillColor: colours.hoverLand, fillOpacity: 1 }
            }

            return sea
                ? { color: colours.sea, weight: 0, opacity: 0, fillColor: colours.sea, fillOpacity: 0 }
                : { color: colours.border, weight: 1, opacity: 0.6, fillColor: colours.land, fillOpacity: 1 }
        },

        applyTheme() {
            if (!this.map) return

            this.$refs.map.style.background = this.colours().sea
            this.highlight(this.selectedTimezone)
            this.drawDecorations()
        },

        tooltipFor(timezone) {
            let time = ''

            try {
                time = new Intl.DateTimeFormat(document.documentElement.lang || undefined, {
                    timeZone: timezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12,
                }).format(new Date())
            } catch (error) {
                return timezone
            }

            return [timezone, utcOffset(timezone), time].filter(Boolean).join(' · ')
        },

        // City labels and the offset strip are decoration: the select names every zone for screen readers.
        drawDecorations() {
            if (!this.map) return

            const colours = this.colours()

            this.decorations?.remove()
            this.decorations = L.layerGroup().addTo(this.map)

            for (const [timezone, lat, lng] of CITIES) {
                L.circleMarker([lat, lng], {
                    radius: 2.5,
                    color: colours.city,
                    weight: 1,
                    fillColor: colours.city,
                    fillOpacity: 1,
                    interactive: false,
                }).addTo(this.decorations)

                const label = document.createElement('span')
                label.textContent = cityName(timezone)
                label.style.cssText = `position:absolute;transform:translate(-50%,-100%);margin-top:-4px;white-space:nowrap;pointer-events:none;font-size:11px;font-weight:600;color:${colours.city};text-shadow:0 0 3px ${colours.cityHalo},0 0 3px ${colours.cityHalo},0 0 3px ${colours.cityHalo};`

                L.marker([lat, lng], {
                    interactive: false,
                    keyboard: false,
                    icon: L.divIcon({ className: '', iconSize: null, html: label.outerHTML }),
                }).addTo(this.decorations)
            }

            this.drawOffsetStrip(colours)
        },

        drawOffsetStrip(colours) {
            const strip = this.$refs.offsets
            const width = this.$refs.map?.clientWidth ?? 0
            if (!strip || width === 0) return

            strip.replaceChildren()
            strip.style.color = colours.strip
            const step = width / 25 < 44 ? 3 : 1

            for (let hours = -12; hours <= 12; hours += step) {
                const span = document.createElement('span')
                span.textContent = hours === 0 ? 'UTC' : `${hours > 0 ? '+' : '−'}${Math.abs(hours)}`
                const align = hours === -12 ? '0' : hours === 12 ? '-100%' : '-50%'
                span.style.cssText = `position:absolute;left:${this.map.latLngToContainerPoint([0, hours * 15]).x}px;transform:translateX(${align});white-space:nowrap;`
                strip.appendChild(span)
            }
        },
    }
}
