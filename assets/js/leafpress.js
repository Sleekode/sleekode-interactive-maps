window.addEventListener('load', async () => {

	const mapElement = document.getElementById('sleekode-map');

	if (!mapElement) return;

	if (mapElement._sleekode_id) {
		mapElement._sleekode_id = null;
		mapElement.innerHTML = '';
	}

	const settings = JSON.parse(
		mapElement.dataset.settings || '{}'
	);

	const enableCluster = settings.cluster !== ''
		? settings.cluster === 'true'
		: sleekodeData.enableCluster;

	const defaultLat = settings.lat || 35.681236;
	const defaultLng = settings.lng || 139.767125;
	const defaultZoom = settings.zoom || 5;

	const map = L.map('sleekode-map').setView(
		[defaultLat, defaultLng],
		defaultZoom
	);

	const clusterGroup = enableCluster
		? L.markerClusterGroup({
		spiderfyOnMaxZoom: true,
		showCoverageOnHover: false,
		zoomToBoundsOnClick: true,
		animate: true,
		animateAddingMarkers: true,
	})
	: L.layerGroup();

	/**
	 * Base maps
	 */
	const tileLayers = {

		osm: L.tileLayer(
			'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
			{
				attribution: '&copy; OpenStreetMap contributors'
			}
		),

		gsi: L.tileLayer(
			'https://cyberjapandata.gsi.go.jp/xyz/std/{z}/{x}/{y}.png',
			{
				attribution: '国土地理院'
			}
		),

		satellite: L.tileLayer(
			'https://cyberjapandata.gsi.go.jp/xyz/seamlessphoto/{z}/{x}/{y}.jpg',
			{
				attribution: '国土地理院 航空写真'
			}
		)

	};
	const selectedTiles = settings.tiles || 'osm';
	(tileLayers[selectedTiles] || tileLayers.osm).addTo(map);

	/**
	 * Layer control
	 */
	const baseMaps = {
		'OpenStreetMap': tileLayers.osm,
		'Satellite': tileLayers.satellite,
		'GSI': tileLayers.gsi
	};

	try {

		const response = await fetch(sleekodeData.restUrl);

		const markers = await response.json();

		const bounds = [];

		const leafletMarkers = [];

		const categoryMap = {};

		/**
		 * Marker create
		 */
		markers.forEach(marker => {

			if (
				settings.category &&
				!(
					marker.categories &&
					marker.categories.some(
						cat => cat.slug === settings.category
					)
				)
			) {
				return;
			}

			if (!marker.lat || !marker.lng) return;

			const lat = parseFloat(marker.lat);
			const lng = parseFloat(marker.lng);

			bounds.push([lat, lng]);

			const category = marker.categories?.[0] || null;

			const color = category?.color || '#333';

			const slug = category?.slug || 'default';

			const name = category?.name || 'Other';

			if (!categoryMap[slug]) {

				categoryMap[slug] = {
					name,
					color
				};
			}

			const icon = L.divIcon({
				className: 'sleekode-marker',
				html: `
					<div style="
						background:${color};
						width:18px;
						height:18px;
						border-radius:50%;
						border:3px solid #fff;
						box-shadow:0 0 6px rgba(0,0,0,.3);
					"></div>
				`,
				iconSize: [18, 18],
				iconAnchor: [9, 9]
			});

			const leafletMarker = L.marker([lat, lng], {
				icon: icon
			})
			.bindPopup(`

				<div class="sleekode-popup">

					${
						marker.image
						? `
							<div class="sleekode-popup-image">
								<img src="${marker.image}" alt="">
							</div>
						`
						: ''
					}

					<div class="sleekode-popup-content">

						<div class="sleekode-popup-category">
							${category?.name || 'Other'}
						</div>

						<h3 class="sleekode-popup-title">
							${marker.title}
						</h3>

						<div class="sleekode-popup-description">
							${marker.description || ''}
						</div>

						${
							marker.link
							? `
								<a
									href="${marker.link}"
									class="sleekode-popup-button"
									target="_blank"
									rel="noopener"
								>
									Visit Website
								</a>
							`
							: ''
						}

					</div>

				</div>

			`);

			clusterGroup.addLayer(leafletMarker);

			leafletMarkers.push({
				instance: leafletMarker,
				category: slug
			});

		});

		/**
		 * Add cluster layer
		 */
		map.addLayer(clusterGroup);

		/**
		 * fitBounds
		 */
		if (bounds.length) {
			map.fitBounds(bounds);
		}

		/**
		 * Leaflet filter control
		 */
		const filterControl = L.control({
			position: 'topright'
		});

		filterControl.onAdd = function() {

			const div = L.DomUtil.create(
				'div',
				'sleekode-filter-wrap'
			);

			let html = `
				<button
					type="button"
					class="sleekode-filter-toggle"
				>
					📂 Categories
				</button>

				<div class="sleekode-filter-body">
			`;

			Object.entries(categoryMap).forEach(([slug, data]) => {

				html += `
					<label class="sleekode-filter-item">

						<input
							type="checkbox"
							value="${slug}"
							checked
						>

						<div
							class="sleekode-filter-color"
							style="background:${data.color}"
						></div>

						<span>${data.name}</span>

					</label>
				`;

			});

			html += '</div>';

			div.innerHTML = html;

			const button = div.querySelector(
				'.sleekode-filter-toggle'
			);

			const body = div.querySelector(
				'.sleekode-filter-body'
			);

			button.addEventListener('click', () => {

				body.classList.toggle('is-open');

			});

			L.DomEvent.disableClickPropagation(div);
			L.DomEvent.disableScrollPropagation(div);

			return div;

		};

		filterControl.addTo(map);

		const filterElement = document.querySelector(
			'.sleekode-filter-wrap'
		);

		console.log(
			document.querySelectorAll(
				'.leaflet-control-layers'
			).length
		);

		const locationControl = L.control({
			position: 'topright'
		});

		locationControl.onAdd = function() {

			const div = L.DomUtil.create(
				'div',
				'sleekode-location-control'
			);

			div.innerHTML = `
				<button type="button">
					📍 Current Location
				</button>
			`;

			div.querySelector('button').addEventListener('click', () => {

				if (!navigator.geolocation) {
					alert('Geolocation is not supported.');
					return;
				}

				navigator.geolocation.getCurrentPosition(

					position => {

						const lat = position.coords.latitude;
						const lng = position.coords.longitude;

						map.flyTo([lat, lng], 15);

						L.marker([lat, lng], {
							icon: L.divIcon({
								className: 'sleekode-current-location',
								html: `
									<div class="sleekode-current-dot"></div>
								`,
								iconSize: [20, 20],
								iconAnchor: [10, 10]
							})
						})
						.addTo(map)
						.bindPopup('Current Location')
						.openPopup();

					},

					error => {

						console.error(error);

						alert('Location access denied.');

					}

				);

			});

			return div;

		};

		locationControl.addTo(map);

		L.DomEvent.disableClickPropagation(filterElement);

		L.DomEvent.disableScrollPropagation(filterElement);

		/**
		 * Filter event
		 */
		filterElement.addEventListener('change', () => {

			const checked = [
				...filterElement.querySelectorAll('input:checked')
			].map(input => input.value);

			leafletMarkers.forEach(marker => {

				if (checked.includes(marker.category)) {

					clusterGroup.addLayer(marker.instance);

				} else {

					clusterGroup.removeLayer(marker.instance);

				}

			});

		});

		setTimeout(() => {

			const layerControl = L.control.layers(
				baseMaps,
				null,
				{
					position: 'topright'
				}
			);

			layerControl.addTo(map);

			map.invalidateSize();

		}, 500);

	} catch(error) {

		console.error('sleekode Error:', error);

	}

});