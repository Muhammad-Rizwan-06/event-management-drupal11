(function (Drupal, drupalSettings) {
  Drupal.behaviors.eventMapPicker = {
    attach: function (context) {
      const mapDiv = context.querySelector("#event-map-picker");
      if (!mapDiv || mapDiv.dataset.bound) {
        return;
      }
      mapDiv.dataset.bound = "true";

      function initMap() {
        const latInput = document.querySelector(
          '[name="field_event_coordinates[0][lat]"]',
        );
        const lngInput = document.querySelector(
          '[name="field_event_coordinates[0][lng]"]',
        );

        const defaultLat =
          parseFloat(latInput.value) ||
          drupalSettings.eventManagement.defaultLat;
        const defaultLng =
          parseFloat(lngInput.value) ||
          drupalSettings.eventManagement.defaultLng;

        const map = new google.maps.Map(mapDiv, {
          center: { lat: defaultLat, lng: defaultLng },
          zoom: 10,
        });

        const marker = new google.maps.Marker({
          position: { lat: defaultLat, lng: defaultLng },
          map: map,
          draggable: true,
        });

        marker.addListener("dragend", function () {
          const pos = marker.getPosition();
          latInput.value = pos.lat();
          lngInput.value = pos.lng();
        });

        map.addListener("click", function (e) {
          marker.setPosition(e.latLng);
          latInput.value = e.latLng.lat();
          lngInput.value = e.latLng.lng();
        });
      }

      if (typeof google === "object" && typeof google.maps === "object") {
        initMap();
      } else {
        window.initEventMap = initMap;
        const script = document.createElement("script");
        script.src =
          "https://maps.googleapis.com/maps/api/js?key=" +
          drupalSettings.eventManagement.mapsApiKey +
          "&callback=initEventMap";
        document.head.appendChild(script);
      }
    },
  };
})(Drupal, drupalSettings);
