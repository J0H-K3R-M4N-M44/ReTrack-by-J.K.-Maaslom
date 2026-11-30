(() => {
    const maps = Array.from(document.querySelectorAll('.public-location-map[data-api-key]'));
    const configured = maps.filter((element) => element.dataset.apiKey);
    if (!configured.length) return;

    window.initRepairTrackPublicLocationMaps = () => {
        if (!window.google?.maps) {
            configured.forEach((element) => {
                const fallback = element.querySelector('.public-location-fallback');
                if (fallback) fallback.textContent = 'Google Maps could not be loaded. Use the directions link below.';
            });
            return;
        }

        configured.forEach((element) => {
            const position = {
                lat: Number(element.dataset.mapLatitude),
                lng: Number(element.dataset.mapLongitude),
            };
            if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) return;
            const map = new google.maps.Map(element, {
                center: position,
                zoom: 15,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
                clickableIcons: false,
            });
            new google.maps.Marker({
                map,
                position,
                title: element.dataset.mapName || 'Recorded service branch',
            });
            element.querySelector('.public-location-fallback')?.remove();
        });
    };

    const script = document.createElement('script');
    script.src = 'https://maps.googleapis.com/maps/api/js?key=' +
        encodeURIComponent(configured[0].dataset.apiKey) +
        '&callback=initRepairTrackPublicLocationMaps&loading=async&v=weekly';
    script.async = true;
    script.defer = true;
    script.onerror = () => configured.forEach((element) => {
        const fallback = element.querySelector('.public-location-fallback');
        if (fallback) fallback.textContent = 'Google Maps could not be loaded. Use the directions link below.';
    });
    document.head.append(script);
})();
