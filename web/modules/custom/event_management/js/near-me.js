(function (Drupal) {
  Drupal.behaviors.eventNearMe = {
    attach: function (context) {
      const button = context.querySelector("#use-my-location");
      if (!button || button.dataset.bound) {
        return;
      }
      button.dataset.bound = "true";

      button.addEventListener("click", function () {
        if (!navigator.geolocation) {
          alert("Geolocation is not supported by your browser.");
          return;
        }

        button.textContent = "Locating...";

        navigator.geolocation.getCurrentPosition(
          function (position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            const radius = document.querySelector("#radius-select").value;
            const url = new URL(window.location.href);
            url.searchParams.set("lat", lat);
            url.searchParams.set("lng", lng);
            url.searchParams.set("radius", radius);
            window.location.href = url.toString();
          },
          function () {
            alert(
              "Unable to retrieve your location. Please check your browser permissions.",
            );
            button.textContent = "Use My Location";
          },
        );
      });
    },
  };
})(Drupal);
